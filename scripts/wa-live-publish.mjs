#!/usr/bin/env node

import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import process from 'node:process';
import { execFile, spawn } from 'node:child_process';
import { promisify } from 'node:util';
import {
    executeSeleniumJsFile,
    ensureTab,
    getActiveSessionId,
    isServerPublishFlow,
    webdriverCall,
} from './lib/selenium.mjs';
import {
    hydrateTelegramPost as hydrateTelegramPostShared,
} from './lib/telegram.mjs';

const execFileAsync = promisify(execFile);
const args = parseArgs(process.argv.slice(2));

if (!args.tgUrl) {
    console.error('Передай Telegram URL: --tg-url=https://t.me/woodstream/616156');
    process.exit(1);
}

const waUrlFragment = args.waUrlFragment ?? 'web.whatsapp.com';
const chatName = args.chatName ?? 'woodstream';
const shouldSubmit = !args.draft;
const verifyOnly = args.verifyOnly === true;
const workDir = path.join(os.tmpdir(), 'woodstream-wa-live', slugFromUrl(args.tgUrl));

await main();

async function main() {
    fs.mkdirSync(workDir, { recursive: true });

    const post = await hydrateTelegramPost(args.tgUrl, workDir);
    printSummary(post, shouldSubmit, chatName);

    // Готовим изолированную папку: только нужные картинки, без посторонних файлов.
    // Это критично, потому что в системном диалоге Cmd+A выделит ВСЁ в папке.
    const albumDir = path.join(workDir, 'album');
    fs.rmSync(albumDir, { recursive: true, force: true });
    fs.mkdirSync(albumDir, { recursive: true });

    const selectScriptPath = path.join(workDir, 'select-chat.js');
    const focusScriptPath = path.join(workDir, 'focus.js');
    const focusForPasteScriptPath = path.join(workDir, 'focus-for-paste.js');
    const albumScriptPath = path.join(workDir, 'album.js');
    const textScriptPath = path.join(workDir, 'text.js');
    const sendPollScriptPath = path.join(workDir, 'send-poll.js');
    const submitScriptPath = path.join(workDir, 'submit.js');
    const verifyScriptPath = path.join(workDir, 'verify.js');

    fs.writeFileSync(selectScriptPath, buildSelectChatScript(chatName), 'utf8');
    fs.writeFileSync(focusScriptPath, buildFocusScript(), 'utf8');
    fs.writeFileSync(focusForPasteScriptPath, buildFocusForPasteScript(), 'utf8');
    fs.writeFileSync(albumScriptPath, buildServerAlbumScript(post.images), 'utf8');
    fs.writeFileSync(textScriptPath, buildTextScript(post.text), 'utf8');
    fs.writeFileSync(sendPollScriptPath, buildSendPollScript(), 'utf8');
    fs.writeFileSync(submitScriptPath, buildSubmitScript(), 'utf8');
    fs.writeFileSync(verifyScriptPath, buildVerifyScript(createVerificationNeedles(post.text)), 'utf8');

    if (!isServerPublishFlow()) {
        await waitForChatReady(selectScriptPath, waUrlFragment);
    } else {
        console.log('Server flow: использую уже открытый чат WhatsApp, без поиска и переключения.');
    }

    if (verifyOnly) {
        const parsedVerify = await waitForExistingPublicationVerification(verifyScriptPath, waUrlFragment);
        console.log(`Сообщение найдено в WhatsApp. Совпадений найдено: ${parsedVerify.bestScore ?? 0}, проверочных фрагментов: ${parsedVerify.needlesCount ?? 0}`);
        return;
    }

    const focusResult = await waitForFocusReady(focusScriptPath, waUrlFragment, 20_000);

    if (!focusResult.ok) {
        throw new Error(focusResult.error ?? 'Не удалось сфокусировать WhatsApp composer.');
    }

    console.log(`Чат найден: ${focusResult.chatTitle || chatName}`);

    if (post.images.length) {
        console.log(`Подготавливаю альбом из ${post.images.length} фото через Cmd+V (NSPasteboard)...`);

        // Копируем картинки в изолированную папку, чтобы все файлы лежали рядом и
        // мы могли скопировать их в clipboard одним батчем.
        const isolatedPaths = post.images.map((image, index) => {
            const targetPath = path.join(albumDir, `${String(index + 1).padStart(2, '0')}-${path.basename(image.filePath)}`);
            fs.copyFileSync(image.filePath, targetPath);
            return targetPath;
        });

        // Единственный способ — Cmd+V (NSPasteboard с file URLs), как делает Finder.
        // Никаких fallback-ов через "+"/"Фото и видео" — пользователь явно отказался.
        const albumResult = await attachAlbumViaClipboardPaste(
            isolatedPaths,
            waUrlFragment,
            focusForPasteScriptPath,
            sendPollScriptPath,
            albumScriptPath,
        );

        if (!albumResult.ok) {
            throw new Error(`Не удалось вставить альбом через Cmd+V: ${albumResult.error}`);
        }

        console.log(`Альбом сформирован: ${albumResult.attachmentCount}/${post.images.length} миниатюр в редакторе.`);
    }

    const useServerJsTextInsertion = isServerPublishFlow() && post.images.length > 0;

    const textResult = useServerJsTextInsertion
        ? parseJsonResult(
            await executeChromeJsFile(textScriptPath, waUrlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/'),
            'text'
        )
        : isServerPublishFlow()
            ? await insertTextViaServerKeyboard(post.text, waUrlFragment, { preferCaption: post.images.length > 0 })
            : parseJsonResult(
                await executeChromeJsFile(textScriptPath, waUrlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/'),
                'text'
            );

    if (!textResult.ok) {
        throw new Error(textResult.error ?? 'Не удалось вставить текст.');
    }

    console.log(`Текст вставлен в поле: ${textResult.targetKind} (длина: ${textResult.textLength})`);

    const sendResult = await waitForSendReady(sendPollScriptPath, waUrlFragment, 15_000, post.images.length);
    console.log(`Кнопка отправки готова, в альбоме файлов: ${sendResult.attachmentCount}`);

    if (!shouldSubmit) {
        console.log('Черновик WhatsApp подготовлен. Ничего не отправлял, потому что указан --draft.');
        return;
    }

    const submitResult = parseJsonResult(
        await executeChromeJsFile(submitScriptPath, waUrlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/'),
        'submit'
    );

    if (!submitResult.ok) {
        throw new Error(submitResult.error ?? 'Не удалось нажать отправку в WhatsApp.');
    }

    const parsedVerify = await waitForPublicationVerification(verifyScriptPath, waUrlFragment);
    console.log(`Сообщение опубликовано в WhatsApp. Совпадений найдено: ${parsedVerify.bestScore ?? 0}, проверочных фрагментов: ${parsedVerify.needlesCount ?? 0}`);
}

function parseArgs(argv) {
    const parsed = {
        draft: false,
    };

    for (const arg of argv) {
        if (arg === '--draft') {
            parsed.draft = true;
            continue;
        }

        if (arg === '--verify-only') {
            parsed.verifyOnly = true;
            continue;
        }

        if (arg.startsWith('--tg-url=')) {
            parsed.tgUrl = arg.slice('--tg-url='.length);
            continue;
        }

        if (arg.startsWith('--wa-url-fragment=')) {
            parsed.waUrlFragment = arg.slice('--wa-url-fragment='.length);
            continue;
        }

        if (arg.startsWith('--chat-name=')) {
            parsed.chatName = arg.slice('--chat-name='.length);
        }
    }

    return parsed;
}

async function hydrateTelegramPost(tgUrl, targetDir) {
    const post = await hydrateTelegramPostShared(tgUrl, targetDir);
    const images = post.images.map((image) => {
        const buffer = fs.readFileSync(image.filePath);
        return {
            ...image,
            base64: buffer.toString('base64'),
        };
    });

    return {
        tgUrl: post.tgUrl,
        text: post.text,
        images,
        source: post.source,
    };
}

function extractTelegramImageUrls(html) {
    const urls = new Set();
    const backgroundRegex = /background-image:url\('([^']+)'\)/giu;
    const ogRegex = /<meta property="og:image" content="([^"]+)"/iu;
    const directRegex = /(https:\/\/(?:cdn\d+\.cdn-telegram\.org|cdn\d+\.telesco\.pe)\/file\/[^'"<\s)]+)/giu;

    for (const match of html.matchAll(backgroundRegex)) {
        urls.add(match[1]);
    }
    for (const match of html.matchAll(directRegex)) {
        urls.add(match[1]);
    }

    if (urls.size === 0) {
        const ogMatch = html.match(ogRegex);
        if (ogMatch?.[1]) {
            urls.add(ogMatch[1]);
        }
    }

    return [...urls];
}

function extractTelegramText(html) {
    const match = html.match(/<div class="tgme_widget_message_text[^>]*>([\s\S]*?)<\/div>/iu);
    if (!match?.[1]) {
        return '';
    }

    const withBreaks = match[1]
        .replace(/<br\s*\/?>/giu, '\n')
        .replace(/<\/p>/giu, '\n')
        .replace(/<p>/giu, '\n');

    return decodeHtmlEntities(withBreaks.replace(/<[^>]+>/gu, '')).trim();
}

function decodeHtmlEntities(value) {
    return value
        .replace(/&nbsp;/gu, ' ')
        .replace(/&amp;/gu, '&')
        .replace(/&quot;/gu, '"')
        .replace(/&#39;/gu, "'")
        .replace(/&lt;/gu, '<')
        .replace(/&gt;/gu, '>');
}

function normalizePostText(text) {
    return decodeHtmlEntities(String(text ?? ''))
        .replace(/\r\n/gu, '\n')
        .replace(/\n{3,}/gu, '\n\n')
        .trim();
}

function formatTextForWhatsapp(text) {
    return normalizePostText(text)
        .replace(/(^|[\s(\[])@([a-zA-Z0-9_]{3,})\b/gu, '$1https://t.me/$2/')
        .trim();
}

async function downloadImage(url, index, targetDir) {
    const resolvedUrl = normalizeTelegramAssetUrl(url);
    if (!resolvedUrl) {
        console.warn(`Пропускаю неподдерживаемую картинку: ${url}`);
        return null;
    }

    const response = await fetchWithRetry(resolvedUrl, {
        headers: {
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/122.0.0.0 Safari/537.36',
            Referer: 'https://t.me/',
        },
    }, { attempts: 4, perAttemptTimeoutMs: 30_000, label: `image #${index}` });

    if (!response) {
        console.warn(`Не удалось скачать картинку ${resolvedUrl} после нескольких попыток.`);
        return null;
    }

    if (!response.ok) {
        console.warn(`Не удалось скачать картинку ${resolvedUrl}: HTTP ${response.status}`);
        return null;
    }

    const contentType = response.headers.get('content-type') ?? 'image/jpeg';
    const extension = guessImageExtension(contentType, resolvedUrl);
    const filePath = path.join(targetDir, `image-${index}.${extension}`);
    const buffer = Buffer.from(await response.arrayBuffer());
    fs.writeFileSync(filePath, buffer);

    return {
        name: path.basename(filePath),
        filePath,
        mimeType: normalizeMimeType(contentType, extension),
        base64: buffer.toString('base64'),
    };
}

function normalizeTelegramAssetUrl(url) {
    const raw = String(url ?? '').trim();
    if (!raw) {
        return null;
    }
    if (raw.startsWith('//')) {
        return `https:${raw}`;
    }
    if (raw.startsWith('/')) {
        return `https://t.me${raw}`;
    }
    if (/^https?:\/\//iu.test(raw)) {
        return raw;
    }
    return null;
}

function guessImageExtension(contentType, url) {
    if (contentType.includes('png')) {
        return 'png';
    }
    if (contentType.includes('webp')) {
        return 'webp';
    }
    if (contentType.includes('gif')) {
        return 'gif';
    }

    const ext = path.extname(new URL(url).pathname).replace('.', '').toLowerCase();
    return ext || 'jpg';
}

function normalizeMimeType(contentType, extension) {
    if (contentType && contentType !== 'application/octet-stream') {
        return contentType.split(';', 1)[0].trim();
    }

    if (extension === 'png') {
        return 'image/png';
    }
    if (extension === 'webp') {
        return 'image/webp';
    }
    if (extension === 'gif') {
        return 'image/gif';
    }

    return 'image/jpeg';
}

function buildWaHelpers() {
    return `
const normalize = (value) => String(value || '').replace(/\\s+/gu, ' ').trim();
const isVisible = (node) => {
  if (!node) return false;
  const style = window.getComputedStyle(node);
  const rect = node.getBoundingClientRect();
  return style.visibility !== 'hidden' && style.display !== 'none' && rect.width > 0 && rect.height > 0;
};
const getCurrentChatTitle = () => {
  const node = document.querySelector('[data-testid="conversation-info-header-chat-title"]');
  return normalize(node ? (node.getAttribute('title') || node.textContent) : '');
};
const setNativeInputValue = (input, value) => {
  const proto = Object.getPrototypeOf(input);
  const descriptor = Object.getOwnPropertyDescriptor(proto, 'value');
  if (descriptor && descriptor.set) {
    descriptor.set.call(input, value);
  } else {
    input.value = value;
  }
  input.dispatchEvent(new Event('input', { bubbles: true }));
  input.dispatchEvent(new Event('change', { bubbles: true }));
};
const findSearchInput = () => {
  const candidates = Array.from(document.querySelectorAll('input[type="text"], input[placeholder], input[aria-label]'));
  return candidates.find((input) => {
    const marker = normalize(input.getAttribute('aria-label') || input.getAttribute('placeholder') || '');
    return /поиск|search/iu.test(marker);
  }) || null;
};
const findChatMatch = (targetName) => {
  const normalizedTarget = normalize(targetName);
  const titles = Array.from(document.querySelectorAll('#pane-side span[title], #pane-side [title]'));
  return titles.find((node) => normalize(node.getAttribute('title') || node.textContent) === normalizedTarget) || null;
};
const findTextboxes = () => {
  return Array.from(document.querySelectorAll('[contenteditable="true"][role="textbox"], [contenteditable="true"][data-lexical-editor="true"]'))
    .filter((node) => isVisible(node))
    .filter((node) => {
      const marker = normalize(node.getAttribute('aria-label') || node.getAttribute('data-placeholder') || node.getAttribute('placeholder') || '');
      return !/поиск|search/iu.test(marker);
    });
};
const scoreTextbox = (node) => {
  const marker = normalize(node.getAttribute('aria-label') || node.getAttribute('data-placeholder') || node.getAttribute('placeholder') || '');
  const testId = node.getAttribute('data-testid') || '';
  let score = 0;
  if (testId === 'media-caption-input-container') score += 10;
  if (testId === 'conversation-compose-box-input') score += 2;
  if (/подпись|caption/iu.test(marker)) score += 5;
  if (/введите сообщение|message/iu.test(marker)) score += 3;
  return score;
};
const findPreferredTextbox = () => {
  const textboxes = findTextboxes()
    .map((node) => ({ node, score: scoreTextbox(node) }))
    .sort((left, right) => right.score - left.score || 0);
  return textboxes[0]?.node || null;
};
const setEditorText = (editor, value) => {
  editor.focus();
  while (editor.firstChild) {
    editor.removeChild(editor.firstChild);
  }
  const fragments = String(value || '').split('\\n');
  fragments.forEach((fragment, index) => {
    if (index > 0) {
      editor.appendChild(document.createElement('br'));
    }
    editor.appendChild(document.createTextNode(fragment));
  });
  editor.dispatchEvent(new InputEvent('input', {
    bubbles: true,
    cancelable: true,
    inputType: 'insertText',
    data: value,
  }));
};
const findSendButton = () => {
  const buttons = Array.from(document.querySelectorAll('button, [role="button"]')).filter((node) => isVisible(node));
  return buttons.find((button) => {
    const aria = normalize(button.getAttribute('aria-label') || '');
    const testId = button.getAttribute('data-testid') || '';
    if (testId === 'wds-ic-send-filled') return true;
    if (/отправ|send/iu.test(aria)) return true;
    if (button.querySelector('[data-icon="send"], [data-icon="send-filled"], [data-testid="send"], svg title')) {
      const titles = Array.from(button.querySelectorAll('title')).map((node) => normalize(node.textContent));
      return titles.some((title) => /send|отправ/iu.test(title)) || button.querySelector('[data-icon="send"], [data-icon="send-filled"], [data-testid="send"]');
    }
    return false;
  }) || null;
};
const countThumbnails = () => {
  // Считаем ТОЛЬКО миниатюры в редакторе медиа (модальное окно альбома)
  // Признаки: role="listitem" с draggable + миниатюрой картинки внутри
  const draggable = document.querySelectorAll('[role="listitem"][draggable="true"] img, [role="listitem"][draggable="true"] [aria-label*="иниатюра"]');
  if (draggable.length > 0) return draggable.length;

  const ariaThumbs = document.querySelectorAll('[aria-label^="Миниатюра изображения"], [aria-label^="Image thumbnail"]');
  if (ariaThumbs.length > 0) return ariaThumbs.length;

  // Fallback: открытый media-editor канвас = есть хотя бы 1 файл
  const canvas = document.querySelector('[data-testid="media-editor-canvas"]');
  return canvas ? 1 : 0;
};
`;
}

function buildSelectChatScript(chatName) {
    return `
(() => {
  ${buildWaHelpers()}
  const targetName = ${JSON.stringify(chatName)};
  const currentTitle = getCurrentChatTitle();
  if (currentTitle === normalize(targetName)) {
    return JSON.stringify({ ok: true, state: 'ready', chatTitle: currentTitle });
  }

  const searchInput = findSearchInput();
  if (!searchInput) {
    return JSON.stringify({ ok: false, error: 'SEARCH_INPUT_NOT_FOUND' });
  }

  if ((searchInput.value || '') !== targetName) {
    searchInput.focus();
    setNativeInputValue(searchInput, targetName);
    return JSON.stringify({ ok: true, state: 'searching' });
  }

  const match = findChatMatch(targetName);
  if (!match) {
    return JSON.stringify({ ok: true, state: 'waiting-results' });
  }

  const clickable = match.closest('[data-testid^="list-item-"], [role="gridcell"], [tabindex]') || match;
  clickable.click();
  return JSON.stringify({ ok: true, state: 'clicked' });
})();
`.trim();
}

function buildFocusScript() {
    return `
(() => {
  ${buildWaHelpers()}
  const editor = findPreferredTextbox();
  const chatTitle = getCurrentChatTitle();
  if (!editor) {
    return JSON.stringify({ ok: false, error: 'TEXTBOX_NOT_FOUND', chatTitle });
  }

  editor.style.border = '2px solid red';
  editor.style.boxSizing = 'border-box';
  editor.focus();

  const marker = normalize(editor.getAttribute('aria-label') || editor.getAttribute('data-placeholder') || '');
  const targetKind = /подпись|caption/iu.test(marker) ? 'caption' : 'composer';

  return JSON.stringify({ ok: true, chatTitle, targetKind });
})();
`.trim();
}

function buildFocusForPasteScript() {
    // КРИТИЧНО: для альбома Cmd+V должен попасть в document-level paste-handler WhatsApp,
    // а не в локальный обработчик composer. Если фокус на contenteditable composer —
    // WA трактует paste как «вставить файлы в поле ввода» и бьёт их на ОТДЕЛЬНЫЕ сообщения.
    // Если же фокус не на input — paste бабблится до document, и WA открывает редактор альбома.
    return `
(() => {
  // Снимаем фокус с composer (текстового поля)
  const composer = document.querySelector('[data-testid="conversation-compose-box-input"]')
    || document.querySelector('[contenteditable="true"][role="textbox"]');
  if (composer) {
    try { composer.blur(); } catch (_) {}
  }
  if (document.activeElement && typeof document.activeElement.blur === 'function') {
    try { document.activeElement.blur(); } catch (_) {}
  }

  // Берём область сообщений (большая зона чата) — её фокусируем
  const target = document.querySelector('[data-testid="conversation-panel-body"]')
    || document.querySelector('[data-testid="conversation-panel-messages"]')
    || document.querySelector('[data-testid="conversation-panel-wrapper"]')
    || document.body;

  if (target) {
    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    try { target.focus({ preventScroll: true }); } catch (_) { try { target.focus(); } catch (_) {} }
    target.style.outline = '2px dashed orange';
  }

  return JSON.stringify({
    ok: true,
    targetTestId: target ? (target.getAttribute('data-testid') || target.tagName) : null,
    activeTag: document.activeElement ? document.activeElement.tagName : null,
    activeTestId: document.activeElement ? document.activeElement.getAttribute('data-testid') : null,
  });
})();
`.trim();
}

function buildServerAlbumScript(images) {
    return `
(() => {
  ${buildWaHelpers()}

  const payload = ${JSON.stringify(images.map((image) => ({
      name: image.name,
      mimeType: image.mimeType,
      base64: image.base64,
  })))};

  const clickAttachButton = () => {
    const buttons = Array.from(document.querySelectorAll('button, [role="button"]')).filter((node) => isVisible(node));
    const button = buttons.find((node) => {
      const aria = normalize(node.getAttribute('aria-label') || '');
      const title = normalize(node.getAttribute('title') || '');
      const testId = node.getAttribute('data-testid') || '';
      return /прикреп|attach|добав|plus|clip|скрепк/iu.test(aria)
        || /прикреп|attach|добав|plus|clip|скрепк/iu.test(title)
        || /attach|clip|plus/iu.test(testId)
        || Boolean(node.querySelector('[data-icon="plus"], [data-icon="clip"], [data-icon="attach-menu-plus"]'));
    }) || null;

    if (button) {
      button.click();
    }
  };

  const findMediaInput = () => {
    const inputs = Array.from(document.querySelectorAll('input[type="file"]'));
    return inputs.find((input) => {
      const accept = String(input.getAttribute('accept') || '').toLowerCase();
      return accept.includes('image')
        || accept.includes('video')
        || input.hasAttribute('multiple');
    }) || null;
  };

  let input = findMediaInput();
  if (!input) {
    clickAttachButton();
    input = findMediaInput();
  }

  if (!input) {
    return JSON.stringify({ ok: false, error: 'FILE_INPUT_NOT_FOUND' });
  }

  const transfer = new DataTransfer();
  for (const image of payload) {
    const binary = atob(image.base64);
    const bytes = Uint8Array.from(binary, (char) => char.charCodeAt(0));
    const file = new File([bytes], image.name, { type: image.mimeType });
    transfer.items.add(file);
  }

  input.files = transfer.files;
  input.dispatchEvent(new Event('change', { bubbles: true }));

  return JSON.stringify({
    ok: true,
    files: payload.length,
    attachmentCount: countThumbnails(),
    accept: input.getAttribute('accept') || '',
  });
})();
`.trim();
}

function buildTextScript(text) {
    return `
(() => {
  ${buildWaHelpers()}
  const editor = findPreferredTextbox();
  if (!editor) {
    return JSON.stringify({ ok: false, error: 'TEXTBOX_NOT_FOUND' });
  }

  const payloadText = ${JSON.stringify(text)};
  setEditorText(editor, payloadText);

  const marker = normalize(editor.getAttribute('aria-label') || editor.getAttribute('data-placeholder') || '');
  const targetKind = /подпись|caption/iu.test(marker) ? 'caption' : 'composer';

  return JSON.stringify({
    ok: true,
    targetKind,
    textLength: payloadText.length,
  });
})();
`.trim();
}

function buildSendPollScript() {
    return `
(() => {
  ${buildWaHelpers()}
  const button = findSendButton();
  const editor = findPreferredTextbox();
  const editorText = normalize(editor ? editor.textContent : '');
  const marker = normalize(editor ? (editor.getAttribute('aria-label') || editor.getAttribute('data-placeholder') || '') : '');
  const targetKind = /подпись|caption/iu.test(marker) ? 'caption' : (editor ? 'composer' : 'unknown');
  return JSON.stringify({
    ok: true,
    sendReady: Boolean(button),
    attachmentCount: countThumbnails(),
    textLength: editorText.length,
    targetKind,
    chatTitle: getCurrentChatTitle(),
  });
})();
`.trim();
}

function buildSubmitScript() {
    return `
(() => {
  ${buildWaHelpers()}
  const button = findSendButton();
  if (!button) {
    return JSON.stringify({ ok: false, error: 'SEND_NOT_FOUND' });
  }
  button.click();
  return JSON.stringify({ ok: true });
})();
`.trim();
}

function buildVerifyScript(expectedNeedles) {
    return `
(() => {
  const normalize = (value) => String(value || '').replace(/\\s+/gu, ' ').trim();
  const normalizedExpected = ${JSON.stringify(expectedNeedles)}.map((needle) => normalize(needle)).filter(Boolean);
  const sourceNodes = Array.from(document.querySelectorAll('[data-testid="conversation-panel-messages"] .copyable-text, [data-testid="conversation-panel-messages"] [data-testid^="msg-"] span, [data-testid="conversation-panel-messages"] .selectable-text'));
  const texts = sourceNodes
    .map((node) => normalize(node.textContent))
    .filter((value) => value.length >= 6);
  const uniqueTexts = [...new Set(texts)];
  const scoredTexts = uniqueTexts.map((text) => {
    const matchedNeedles = normalizedExpected.filter((needle) => text.includes(needle));
    return { text, matchedNeedles, score: matchedNeedles.length };
  });
  const bestMatch = scoredTexts.sort((left, right) => right.score - left.score)[0] || { text: '', matchedNeedles: [], score: 0 };
  const requiredMatches = normalizedExpected.length >= 2 ? 2 : (normalizedExpected.length >= 1 ? 1 : 0);
  return JSON.stringify({
    ok: true,
    contains: requiredMatches === 0 ? true : bestMatch.score >= requiredMatches,
    matchedText: bestMatch.text || '',
    matchedNeedles: bestMatch.matchedNeedles || [],
    bestScore: bestMatch.score || 0,
    needlesCount: normalizedExpected.length,
    requiredMatches,
    checkedMessages: uniqueTexts.length,
  });
})();
`.trim();
}

async function waitForChatReady(scriptPath, urlFragment) {
    const startedAt = Date.now();
    const timeoutMs = 45_000;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
        const parsed = parseJsonResult(raw, 'select-chat');
        if (!parsed.ok) {
            throw new Error(parsed.error ?? 'Не удалось выбрать чат в WhatsApp.');
        }
        if (parsed.state === 'ready') {
            return parsed;
        }
        await sleep(900);
    }

    throw new Error(`Не удалось открыть чат WhatsApp "${chatName}" за 45 секунд.`);
}

async function attachAlbumViaClipboardPaste(filePaths, urlFragment, focusForPasteScriptPath, pollScriptPath, albumScriptPath = null) {
    if (isServerPublishFlow()) {
        return attachAlbumViaServerFileInput(urlFragment, pollScriptPath, albumScriptPath, filePaths.length);
    }

    try {
        // 1. Кладём ВСЕ файлы в системный буфер обмена через NSPasteboard
        //    (формат public.file-url — точно такой же, как при Cmd+C из Finder).
        const pasteboardCount = await setFilesOnPasteboard(filePaths);
        console.log(`Clipboard: ${pasteboardCount} файл(а/ов) в формате public.file-url.`);
        await sleep(400);

        // 2. Активируем вкладку Chrome с WhatsApp
        await activateChromeTab(urlFragment, 'https://web.whatsapp.com/');
        await sleep(600);

        // 3. КРИТИЧНО: снимаем фокус с composer и ставим его на область сообщений.
        //    Если фокус останется на contenteditable composer — WA трактует Cmd+V
        //    как "вставить файлы в поле ввода" и шлёт каждый отдельным сообщением.
        //    Если фокус не на input — paste бабблится до document-level handler,
        //    который открывает редактор альбома (как делает коллега вручную).
        const focusResult = parseJsonResult(
            await executeChromeJsFile(focusForPasteScriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/'),
            'focus-for-paste'
        );
        if (!focusResult.ok) {
            return { ok: false, error: `Focus failed: ${focusResult.error}` };
        }
        console.log(`Фокус для paste: target=${focusResult.targetTestId}, active=${focusResult.activeTag}/${focusResult.activeTestId || '-'}`);
        await sleep(350);

        // 4. Cmd+V — WhatsApp видит несколько файлов в clipboard и открывает редактор альбома
        await pasteIntoFrontmostApp();
        console.log('Cmd+V отправлен в Chrome, жду появления превью альбома...');

        // 5. Ждём, пока в редакторе появятся ВСЕ миниатюры
        const ready = await waitForAttachmentsReady(pollScriptPath, urlFragment, 25_000, filePaths.length);
        return { ok: true, attachmentCount: ready.attachmentCount };
    } catch (error) {
        return { ok: false, error: error.message };
    }
}

async function attachAlbumViaServerFileInput(urlFragment, pollScriptPath, albumScriptPath, expectedCount) {
    if (!albumScriptPath) {
        return { ok: false, error: 'ALBUM_SCRIPT_NOT_PROVIDED' };
    }

    try {
        let lastError = null;

        for (let attempt = 1; attempt <= 4; attempt++) {
            const raw = await executeChromeJsFile(albumScriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
            const parsed = parseJsonResult(raw, 'server-album');

            if (parsed.ok) {
                const ready = await waitForAttachmentsReady(pollScriptPath, urlFragment, 25_000, expectedCount);
                return { ok: true, attachmentCount: ready.attachmentCount };
            }

            lastError = parsed.error ?? 'ALBUM_INJECTION_FAILED';
            await sleep(900);
        }

        return { ok: false, error: lastError ?? 'ALBUM_INJECTION_FAILED' };
    } catch (error) {
        return { ok: false, error: error.message };
    }
}

async function insertTextViaServerKeyboard(text, urlFragment, options = {}) {
    const baseUrl = process.env.WOODSTREAM_SELENIUM_URL || 'http://127.0.0.1:4444';
    const sessionId = await getActiveSessionId(baseUrl);
    const preferCaption = options.preferCaption === true;

    if (!sessionId) {
        throw new Error(`Не нашёл активную Selenium/Chrome сессию на ${baseUrl}.`);
    }

    await ensureTab(sessionId, urlFragment, {
        openUrl: 'https://web.whatsapp.com/',
        additionalFragments: ['web.whatsapp.com'],
        baseUrl,
    });

    const selectors = preferCaption
        ? ['[data-testid="media-caption-input-container"]', '[data-testid="conversation-compose-box-input"]']
        : ['[data-testid="conversation-compose-box-input"]', '[data-testid="media-caption-input-container"]'];

    let elementId = null;
    let targetKind = 'composer';

    for (const selector of selectors) {
        try {
            const found = await webdriverCall('POST', `/session/${sessionId}/element`, {
                using: 'css selector',
                value: selector,
            }, { baseUrl, timeoutMs: 30_000 });

            elementId = found?.value?.['element-6066-11e4-a52e-4f735466cecf']
                || found?.value?.ELEMENT
                || null;

            if (elementId) {
                targetKind = selector.includes('media-caption') ? 'caption' : 'composer';
                break;
            }
        } catch (_) {
            // try next selector
        }
    }

    if (!elementId) {
        throw new Error(preferCaption ? 'CAPTION_TEXTBOX_NOT_FOUND' : 'TEXTBOX_NOT_FOUND');
    }

    await webdriverCall('POST', `/session/${sessionId}/element/${elementId}/click`, {}, {
        baseUrl,
        timeoutMs: 30_000,
    });

    const actions = [
        { type: 'keyDown', value: '\uE009' }, // Ctrl
        { type: 'keyDown', value: 'a' },
        { type: 'keyUp', value: 'a' },
        { type: 'keyUp', value: '\uE009' },
        { type: 'pause', duration: 100 },
        { type: 'keyDown', value: '\uE003' }, // Backspace
        { type: 'keyUp', value: '\uE003' },
        { type: 'pause', duration: 100 },
    ];

    for (const char of String(text ?? '')) {
        if (char === '\n') {
            actions.push({ type: 'keyDown', value: '\uE008' }); // Shift
            actions.push({ type: 'keyDown', value: '\uE007' }); // Enter
            actions.push({ type: 'keyUp', value: '\uE007' });
            actions.push({ type: 'keyUp', value: '\uE008' });
            continue;
        }

        actions.push({ type: 'keyDown', value: char });
        actions.push({ type: 'keyUp', value: char });
    }

    await webdriverCall('POST', `/session/${sessionId}/actions`, {
        actions: [{ type: 'key', id: 'keyboard', actions }],
    }, { baseUrl, timeoutMs: 120_000 });

    await webdriverCall('DELETE', `/session/${sessionId}/actions`, null, {
        baseUrl,
        timeoutMs: 30_000,
    });

    return {
        ok: true,
        targetKind,
        textLength: String(text ?? '').length,
    };
}

async function setFilesOnPasteboard(filePaths) {
    const existingFiles = filePaths.filter((p) => fs.existsSync(p));
    if (!existingFiles.length) {
        throw new Error('Нет существующих файлов для копирования в буфер обмена.');
    }

    // Используем Cocoa NSPasteboard через Swift one-liner.
    // Это кладёт каждый файл в clipboard как ОТДЕЛЬНЫЙ pasteboardItem
    // в формате public.file-url — точно так же, как Finder при Cmd+C.
    // Только в этом формате Chrome прокидывает несколько файлов в
    // DataTransfer.files, а WhatsApp Web открывает редактор альбома.
    const pathsLiteral = existingFiles.map((p) => JSON.stringify(p)).join(', ');
    const swiftSource = `
import AppKit
let paths = [${pathsLiteral}]
let urls = paths.map { URL(fileURLWithPath: $0) as NSURL }
let pb = NSPasteboard.general
pb.clearContents()
let ok = pb.writeObjects(urls)
let count = pb.pasteboardItems?.count ?? 0
print("OK ok=\\(ok) count=\\(count)")
`.trim();

    const { stdout, stderr } = await runSwiftScript(swiftSource);
    if (!/OK ok=true count=(\d+)/.test(stdout)) {
        throw new Error(`NSPasteboard write failed: ${stderr || stdout}`);
    }
    const match = stdout.match(/count=(\d+)/);
    const count = match ? Number(match[1]) : 0;
    if (count !== existingFiles.length) {
        throw new Error(`NSPasteboard count mismatch: expected ${existingFiles.length}, got ${count}`);
    }
    return count;
}

function runSwiftScript(source) {
    return new Promise((resolve, reject) => {
        const child = spawn('swift', ['-']);
        let stdout = '';
        let stderr = '';
        child.stdout.on('data', (chunk) => { stdout += chunk.toString(); });
        child.stderr.on('data', (chunk) => { stderr += chunk.toString(); });
        child.on('error', reject);
        child.on('close', (code) => {
            if (code === 0) {
                resolve({ stdout, stderr });
            } else {
                reject(new Error(`swift exited with ${code}: ${stderr || stdout}`));
            }
        });
        child.stdin.write(source);
        child.stdin.end();
    });
}

async function waitForAttachmentsReady(scriptPath, urlFragment, timeoutMs, expectedCount) {
    const startedAt = Date.now();
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
        const parsed = parseJsonResult(raw, 'attachments-poll');
        lastResult = parsed;

        if (parsed.ok && parsed.attachmentCount >= expectedCount) {
            return parsed;
        }
        await sleep(600);
    }

    throw new Error(`В редакторе альбома не появилось ${expectedCount} миниатюр (последнее значение: ${lastResult?.attachmentCount ?? 0}). Возможно, фокус ушёл в другое поле или Cmd+V не сработал.`);
}

async function waitForFocusReady(scriptPath, urlFragment, timeoutMs = 20_000) {
    const startedAt = Date.now();
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const parsed = parseJsonResult(
            await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/'),
            'focus'
        );
        lastResult = parsed;

        if (parsed.ok) {
            return parsed;
        }

        if (parsed.error !== 'TEXTBOX_NOT_FOUND') {
            throw new Error(parsed.error ?? 'Не удалось сфокусировать WhatsApp composer.');
        }

        await sleep(700);
    }

    throw new Error(lastResult?.error ?? 'Не удалось дождаться текстового поля WhatsApp.');
}

async function waitForSendReady(scriptPath, urlFragment, timeoutMs = 30_000, expectedAttachments = 0) {
    const startedAt = Date.now();
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
        const parsed = parseJsonResult(raw, 'send-poll');
        lastResult = parsed;

        const isButtonReady = parsed.ok && parsed.sendReady;
        const isAttachmentsReady = expectedAttachments <= 0 || (parsed.attachmentCount >= expectedAttachments);

        if (isButtonReady && isAttachmentsReady) {
            return parsed;
        }
        await sleep(700);
    }

    throw new Error(`WhatsApp не готов к отправке (Кнопка: ${lastResult?.sendReady}, Файлов: ${lastResult?.attachmentCount}/${expectedAttachments}) за ${Math.round(timeoutMs / 1000)} секунд.`);
}

async function waitForPublicationVerification(scriptPath, urlFragment) {
    await sleep(4500);

    const startedAt = Date.now();
    const timeoutMs = 20_000;
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
        const parsed = parseJsonResult(raw, 'verify');
        lastResult = parsed;

        if (!parsed.ok) {
            throw new Error(parsed.error ?? 'Не удалось проверить сообщение в WhatsApp.');
        }

        if (parsed.contains) {
            return parsed;
        }

        await sleep(1000);
    }

    const details = lastResult
        ? `Сообщений проверено: ${lastResult.checkedMessages ?? 0}. Совпадений: ${lastResult.bestScore ?? 0}/${lastResult.requiredMatches ?? 0}. Матч-фрагменты: ${(lastResult.matchedNeedles ?? []).join(' | ') || 'нет'}.`
        : 'Нет данных последней проверки.';

    throw new Error(`Проверка не подтвердила, что сообщение появилось в WhatsApp. ${details}`);
}

async function waitForExistingPublicationVerification(scriptPath, urlFragment) {
    const startedAt = Date.now();
    const timeoutMs = 12_000;
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, urlFragment, 'WA_TAB_NOT_FOUND', 'https://web.whatsapp.com/');
        const parsed = parseJsonResult(raw, 'verify-only');
        lastResult = parsed;

        if (!parsed.ok) {
            throw new Error(parsed.error ?? 'Не удалось проверить уже опубликованное сообщение в WhatsApp.');
        }

        if (parsed.contains) {
            return parsed;
        }

        await sleep(1200);
    }

    const details = lastResult
        ? `Сообщений проверено: ${lastResult.checkedMessages ?? 0}. Совпадений: ${lastResult.bestScore ?? 0}/${lastResult.requiredMatches ?? 0}. Матч-фрагменты: ${(lastResult.matchedNeedles ?? []).join(' | ') || 'нет'}.`
        : 'Нет данных последней проверки.';

    throw new Error(`На странице WhatsApp не удалось найти уже опубликованное сообщение. ${details}`);
}

async function executeChromeJsFile(scriptPath, urlFragment, notFoundToken = 'WA_TAB_NOT_FOUND', openUrl = 'https://web.whatsapp.com/') {
    if (isServerPublishFlow()) {
        const extraFragments = [];
        try {
            extraFragments.push(new URL(openUrl).hostname);
        } catch (_) {
            // ignore malformed openUrl
        }

        return executeSeleniumJsFile(scriptPath, urlFragment, {
            openUrl,
            additionalFragments: extraFragments,
        });
    }

    const appleScript = `
set targetFragment to ${toAppleScriptString(urlFragment)}
set jsCode to read POSIX file ${toAppleScriptString(scriptPath)} as «class utf8»
tell application "Google Chrome"
    repeat with w from 1 to count of windows
        set tabCount to count of tabs of window w
        repeat with t from 1 to tabCount
            set currentUrl to URL of tab t of window w
            if currentUrl contains targetFragment then
                return execute tab t of window w javascript jsCode
            end if
        end repeat
    end repeat
end tell
return ${toAppleScriptString(notFoundToken)}
`.trim();

    const { stdout } = await execFileAsync('osascript', ['-e', appleScript]);
    const result = stdout.trim();
    if (result === notFoundToken) {
        await openChromeTab(openUrl);
        await sleep(4500);

        const { stdout: retryStdout } = await execFileAsync('osascript', ['-e', appleScript]);
        const retryResult = retryStdout.trim();

        if (retryResult === notFoundToken) {
            throw new Error(`Не нашёл и не смог открыть вкладку WhatsApp с URL, содержащим ${urlFragment}`);
        }

        return retryResult;
    }

    return result;
}

async function activateChromeTab(urlFragment, openUrl = 'https://web.whatsapp.com/') {
    const appleScript = `
set targetFragment to ${toAppleScriptString(urlFragment)}
set foundTab to false
tell application "Google Chrome"
    repeat with w from 1 to count of windows
        set tabCount to count of tabs of window w
        repeat with t from 1 to tabCount
            set currentUrl to URL of tab t of window w
            if currentUrl contains targetFragment then
                set active tab index of window w to t
                set index of window w to 1
                activate
                set foundTab to true
                exit repeat
            end if
        end repeat
        if foundTab then exit repeat
    end repeat
end tell
if foundTab then
    return "OK"
end if
return "TAB_NOT_FOUND"
`.trim();

    const { stdout } = await execFileAsync('osascript', ['-e', appleScript]);
    if (stdout.trim() === 'TAB_NOT_FOUND') {
        await openChromeTab(openUrl);
        await sleep(3500);
        const { stdout: retryStdout } = await execFileAsync('osascript', ['-e', appleScript]);
        if (retryStdout.trim() === 'TAB_NOT_FOUND') {
            throw new Error(`Не удалось активировать вкладку Chrome по фрагменту ${urlFragment}`);
        }
    }
}

async function openChromeTab(url) {
    const appleScript = `
set targetUrl to ${toAppleScriptString(url)}
tell application "Google Chrome"
    activate
    if (count of windows) is 0 then
        make new window
        delay 0.3
        set URL of active tab of front window to targetUrl
    else
        tell front window
            set newTab to make new tab with properties {URL:targetUrl}
            set active tab index to (count of tabs)
        end tell
    end if
end tell
`.trim();

    await execFileAsync('osascript', ['-e', appleScript]);
}

async function setClipboardFiles(filePaths) {
    const existingFiles = filePaths.filter((filePath) => fs.existsSync(filePath));
    if (!existingFiles.length) {
        throw new Error('Нет локальных файлов для копирования в буфер обмена.');
    }

    const aliases = existingFiles
        .map((filePath) => `((POSIX file ${toAppleScriptString(filePath)}) as alias)`)
        .join(', ');

    const appleScript = `
set clipboardItems to {${aliases}}
set the clipboard to clipboardItems
return "OK"
`.trim();

    await execFileAsync('osascript', ['-e', appleScript]);
}

async function pasteIntoFrontmostApp() {
    // Явно направляем Cmd+V в Google Chrome, чтобы paste-событие
    // дошло до WhatsApp Web, а не до случайно активированного окна.
    const appleScript = `
tell application "Google Chrome" to activate
delay 0.2
tell application "System Events"
    tell process "Google Chrome"
        keystroke "v" using command down
    end tell
end tell
return "OK"
`.trim();

    await execFileAsync('osascript', ['-e', appleScript]);
}

function parseJsonResult(raw, label) {
    try {
        return JSON.parse(raw);
    } catch (error) {
        throw new Error(`Не удалось распарсить ${label}-ответ Chrome: ${raw || error.message}`);
    }
}

function toAppleScriptString(value) {
    return `"${String(value).replace(/\\/gu, '\\\\').replace(/"/gu, '\\"')}"`;
}

function slugFromUrl(value) {
    return value
        .replace(/^https?:\/\//u, '')
        .replace(/[^a-z0-9]+/giu, '-')
        .replace(/^-+|-+$/gu, '')
        .toLowerCase();
}

function printSummary(post, shouldSubmit, targetChat) {
    console.log('---');
    console.log(`TG: ${post.tgUrl}`);
    console.log(`WA chat: ${targetChat}`);
    console.log(`Картинок: ${post.images.length}`);
    console.log(`Текст: ${post.text ? `${post.text.slice(0, 120)}${post.text.length > 120 ? '…' : ''}` : 'пусто'}`);
    console.log(`Режим: ${shouldSubmit ? 'publish' : 'draft'}`);
    console.log('---');
}

function createVerificationNeedles(text) {
    const normalized = formatTextForWhatsapp(text);
    const lines = normalized
        .split('\n')
        .map((line) => line.replace(/\s+/gu, ' ').trim())
        .filter(Boolean);

    const usefulLines = lines.filter((line) => !/^https?:\/\//iu.test(line));
    const needles = [];

    const pushNeedle = (value, maxLength = 80) => {
        const normalizedValue = String(value ?? '').replace(/\s+/gu, ' ').trim();
        if (!normalizedValue || normalizedValue.length < 6) {
            return;
        }

        const sliced = normalizedValue.slice(0, maxLength);
        if (!needles.includes(sliced)) {
            needles.push(sliced);
        }
    };

    pushNeedle(usefulLines[0] ?? '', 90);
    pushNeedle(usefulLines.find((line) => /^Арт[-–—]/iu.test(line)) ?? '', 40);
    pushNeedle(usefulLines.find((line) => /₽|руб/iu.test(line)) ?? '', 48);
    pushNeedle(usefulLines.find((line) => /см|мм|x|х/iu.test(line) && /\d/iu.test(line)) ?? '', 48);

    if (needles.length === 0 && normalized) {
        pushNeedle(normalized, 90);
    }

    return needles.slice(0, 4);
}

function sleep(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

async function fetchWithRetry(url, init = {}, { attempts = 3, perAttemptTimeoutMs = 20_000, label = 'request' } = {}) {
    let lastError = null;
    for (let attempt = 1; attempt <= attempts; attempt++) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), perAttemptTimeoutMs);
        try {
            const response = await fetch(url, { ...init, signal: controller.signal });
            clearTimeout(timer);
            // Retry на 5xx и 429 — скорее всего это временные сбои на стороне сети/CDN.
            if (response.status >= 500 || response.status === 429) {
                lastError = new Error(`HTTP ${response.status}`);
                console.warn(`[${label}] попытка ${attempt}/${attempts}: HTTP ${response.status}, повтор...`);
            } else {
                return response;
            }
        } catch (error) {
            clearTimeout(timer);
            lastError = error;
            const cause = error.cause?.message || error.message;
            console.warn(`[${label}] попытка ${attempt}/${attempts} упала: ${cause}`);
        }

        if (attempt < attempts) {
            const backoff = Math.min(1000 * 2 ** (attempt - 1), 8000);
            await sleep(backoff);
        }
    }
    if (lastError) {
        console.warn(`[${label}] все ${attempts} попыток исчерпаны: ${lastError.cause?.message || lastError.message}`);
    }
    return null;
}
