#!/usr/bin/env node

import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import process from 'node:process';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

import {
    hydrateTelegramPost,
    normalizePostText,
    slugFromUrl,
} from './lib/telegram.mjs';
import {
    executeSeleniumJsFile,
    isServerPublishFlow,
} from './lib/selenium.mjs';

const execFileAsync = promisify(execFile);
const args = parseArgs(process.argv.slice(2));

if (!args.tgUrl) {
    console.error('Передай Telegram URL: --tg-url=https://t.me/woodstream/616156');
    process.exit(1);
}

const channelUrlFragment = args.channelUrlFragment ?? 'vk.com/im/channels/-237047880';
const shouldSubmit = !args.draft;
const verifyOnly = args.verifyOnly === true;
const workDir = path.join(os.tmpdir(), 'woodstream-vk-live', slugFromUrl(args.tgUrl));

await main();

async function main() {
    fs.mkdirSync(workDir, { recursive: true });

    const post = await hydrateForChromeInjection(args.tgUrl, workDir);
    printSummary(post, shouldSubmit);

    const fillScriptPath = path.join(workDir, 'fill.js');
    const pollScriptPath = path.join(workDir, 'poll.js');
    const submitScriptPath = path.join(workDir, 'submit.js');
    const verifyScriptPath = path.join(workDir, 'verify.js');
    const verificationNeedles = createVerificationNeedles(post.text);

    fs.writeFileSync(verifyScriptPath, buildVerifyScript(verificationNeedles), 'utf8');

    if (verifyOnly) {
        const parsedVerify = await waitForExistingPublicationVerification(verifyScriptPath, channelUrlFragment);
        console.log(`Пост найден на странице VK. Совпадений найдено: ${parsedVerify.bestScore ?? 0}, проверочных фрагментов: ${parsedVerify.needlesCount ?? 0}`);
        return;
    }

    fs.writeFileSync(fillScriptPath, buildFillScript(post), 'utf8');
    fs.writeFileSync(pollScriptPath, buildPollScript(), 'utf8');
    fs.writeFileSync(submitScriptPath, buildSubmitScript(), 'utf8');

    const fillResult = await executeChromeJsFile(fillScriptPath, channelUrlFragment);
    const parsedFill = parseJsonResult(fillResult, 'fill');

    if (!parsedFill.ok) {
        throw new Error(parsedFill.error ?? 'Не удалось заполнить пост в VK.');
    }

    console.log(`Инпут найден, вставлено картинок: ${parsedFill.files}, длина текста: ${parsedFill.textLength}`);

    const pollResult = await waitForSubmitReady(pollScriptPath, channelUrlFragment);
    console.log(`Кнопка публикации готова: ${pollResult.disabled === false}`);

    if (!shouldSubmit) {
        console.log('Черновик подготовлен. Ничего не отправлял, потому что указан --draft.');
        return;
    }

    const submitResult = await executeChromeJsFile(submitScriptPath, channelUrlFragment);
    const parsedSubmit = parseJsonResult(submitResult, 'submit');
    if (!parsedSubmit.ok) {
        throw new Error(parsedSubmit.error ?? 'Не удалось нажать кнопку публикации.');
    }

    // Маркер для оркестратора (LocalVkPublisherService): submit нажат → пост в VK ушёл.
    // Если verify ниже упадёт (короткий текст, эмодзи в посте, медленный DOM
    // канала) — это уже не критично, публикация уже произошла.
    console.log('VK SUBMIT OK: кнопка публикации нажата, пост ушёл в VK.');

    try {
        const parsedVerify = await waitForPublicationVerification(verifyScriptPath, channelUrlFragment);
        console.log(`Пост опубликован успешно. Совпадений найдено: ${parsedVerify.bestScore ?? 0}, проверочных фрагментов: ${parsedVerify.needlesCount ?? 0}`);
    } catch (verifyError) {
        // Soft-fail: submit прошёл — публикация состоялась. Verify может фейлить
        // на коротких/эмодзи-постах из-за матч-эвристики, но это не повод
        // считать всю публикацию провалом.
        console.warn(`VERIFY WARN: пост отправлен, но проверка через DOM не подтвердила появление поста. ${verifyError && verifyError.message ? verifyError.message : verifyError}`);
    }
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

        if (arg.startsWith('--channel-url-fragment=')) {
            parsed.channelUrlFragment = arg.slice('--channel-url-fragment='.length);
        }
    }

    return parsed;
}

/**
 * Хайдрейтит пост из Telegram через общий lib/telegram.mjs (Bot API → embed
 * fallback) и обогащает каждое фото base64-данными — они нужны для JS-инъекции
 * в Chrome (DataTransfer + new File(...)). Сам lib base64 не возвращает, чтобы
 * не тащить лишние мегабайты в потребителей, которым достаточно filePath.
 */
async function hydrateForChromeInjection(tgUrl, targetDir) {
    const post = await hydrateTelegramPost(tgUrl, targetDir);
    const enriched = post.images.map((image) => {
        const buffer = fs.readFileSync(image.filePath);
        return {
            name: image.name,
            mimeType: image.mimeType,
            base64: buffer.toString('base64'),
        };
    });
    return {
        tgUrl: post.tgUrl,
        text: post.text,
        images: enriched,
        source: post.source,
    };
}

function buildFillScript(post) {
    return `
(() => {
  const editor = document.querySelector('.ChannelComposer__input[contenteditable="true"], .ComposerInput__input[contenteditable="true"], [contenteditable="true"][data-placeholder="Новый пост"]');
  const fileInput = document.querySelector('input.ChannelComposer__fileInput[type="file"], .ChannelComposer__fileInput, input[type="file"][multiple]');
  const button = document.querySelector('.ChannelComposer__button--submit');
  if (!editor) {
    return JSON.stringify({ ok: false, error: 'EDITOR_NOT_FOUND' });
  }
  if (!fileInput) {
    return JSON.stringify({ ok: false, error: 'FILE_INPUT_NOT_FOUND' });
  }

  editor.style.border = '2px solid red';
  editor.style.boxSizing = 'border-box';
  editor.focus();

  const payload = ${JSON.stringify(post)};
  const transfer = new DataTransfer();
  for (const image of payload.images) {
    const binary = atob(image.base64);
    const bytes = Uint8Array.from(binary, (char) => char.charCodeAt(0));
    const file = new File([bytes], image.name, { type: image.mimeType });
    transfer.items.add(file);
  }

  fileInput.files = transfer.files;
  fileInput.dispatchEvent(new Event('change', { bubbles: true }));

  editor.textContent = payload.text;
  editor.dispatchEvent(new InputEvent('input', {
    bubbles: true,
    cancelable: true,
    inputType: 'insertText',
    data: payload.text,
  }));

  return JSON.stringify({
    ok: true,
    files: payload.images.length,
    textLength: payload.text.length,
    disabled: button ? button.disabled : null,
  });
})();
`.trim();
}

function buildPollScript() {
    return `
(() => {
  const editor = document.querySelector('.ChannelComposer__input[contenteditable="true"], .ComposerInput__input[contenteditable="true"], [contenteditable="true"][data-placeholder="Новый пост"]');
  const button = document.querySelector('.ChannelComposer__button--submit');
  return JSON.stringify({
    ok: true,
    disabled: button ? button.disabled : null,
    textLength: editor ? (editor.textContent || '').length : null,
  });
})();
`.trim();
}

function buildSubmitScript() {
    return `
(() => {
  const button = document.querySelector('.ChannelComposer__button--submit');
  if (!button) {
    return JSON.stringify({ ok: false, error: 'SUBMIT_NOT_FOUND' });
  }
  if (button.disabled) {
    return JSON.stringify({ ok: false, error: 'SUBMIT_DISABLED' });
  }
  button.click();
  return JSON.stringify({ ok: true });
})();
`.trim();
}

function buildVerifyScript(expectedNeedles) {
    return `
(() => {
  const normalize = (value) => String(value || '')
    .replace(/\\s+/gu, ' ')
    .trim();
  const editor = document.querySelector('.ChannelComposer__input[contenteditable="true"], .ComposerInput__input[contenteditable="true"], [contenteditable="true"][data-placeholder="Новый пост"]');
  const posts = Array.from(document.querySelectorAll('.PostText'));
  const normalizedExpected = ${JSON.stringify(expectedNeedles)}.map((needle) => normalize(needle)).filter(Boolean);
  const normalizedPosts = posts.map((post) => normalize(post.textContent));
  const scoredPosts = normalizedPosts.map((text) => {
    const matchedNeedles = normalizedExpected.filter((needle) => text.includes(needle));
    return {
      text,
      matchedNeedles,
      score: matchedNeedles.length,
    };
  });
  const bestMatch = scoredPosts.sort((left, right) => right.score - left.score)[0] || { text: '', matchedNeedles: [], score: 0 };
  const editorText = normalize(editor ? editor.textContent : '');
  const requiredMatches = normalizedExpected.length >= 2 ? 2 : (normalizedExpected.length >= 1 ? 1 : 0);
  return JSON.stringify({
    ok: true,
    textLength: editor ? (editor.textContent || '').length : null,
    editorEmpty: editorText.length === 0,
    contains: requiredMatches === 0 ? true : bestMatch.score >= requiredMatches,
    matchedText: bestMatch.text || '',
    matchedNeedles: bestMatch.matchedNeedles || [],
    bestScore: bestMatch.score || 0,
    needlesCount: normalizedExpected.length,
    requiredMatches,
    checkedPosts: normalizedPosts.length,
  });
})();
`.trim();
}

async function waitForSubmitReady(scriptPath, channelFragment) {
    const startedAt = Date.now();
    const timeoutMs = 30_000;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, channelFragment);
        const parsed = parseJsonResult(raw, 'poll');
        if (parsed.ok && parsed.disabled === false) {
            return parsed;
        }
        await sleep(700);
    }

    throw new Error('Кнопка публикации не стала активной за 30 секунд.');
}

async function waitForPublicationVerification(scriptPath, channelFragment) {
    await sleep(4500);

    const startedAt = Date.now();
    const timeoutMs = 20_000;
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, channelFragment);
        const parsed = parseJsonResult(raw, 'verify');
        lastResult = parsed;

        if (!parsed.ok) {
            throw new Error(parsed.error ?? 'Не удалось проверить результат публикации.');
        }

        if (parsed.contains) {
            return parsed;
        }

        await sleep(1000);
    }

    const details = lastResult
        ? `Постов проверено: ${lastResult.checkedPosts ?? 0}. Composer empty: ${lastResult.editorEmpty ? 'yes' : 'no'}. Совпадений: ${lastResult.bestScore ?? 0}/${lastResult.requiredMatches ?? 0}. Матч-фрагменты: ${(lastResult.matchedNeedles ?? []).join(' | ') || 'нет'}.`
        : 'Нет данных последней проверки.';

    throw new Error(`Проверка не подтвердила, что текст поста появился на странице VK. ${details}`);
}

async function waitForExistingPublicationVerification(scriptPath, channelFragment) {
    const startedAt = Date.now();
    const timeoutMs = 12_000;
    let lastResult = null;

    while (Date.now() - startedAt < timeoutMs) {
        const raw = await executeChromeJsFile(scriptPath, channelFragment);
        const parsed = parseJsonResult(raw, 'verify-only');
        lastResult = parsed;

        if (!parsed.ok) {
            throw new Error(parsed.error ?? 'Не удалось проверить существующий пост на странице VK.');
        }

        if (parsed.contains) {
            return parsed;
        }

        await sleep(1200);
    }

    const details = lastResult
        ? `Постов проверено: ${lastResult.checkedPosts ?? 0}. Совпадений: ${lastResult.bestScore ?? 0}/${lastResult.requiredMatches ?? 0}. Матч-фрагменты: ${(lastResult.matchedNeedles ?? []).join(' | ') || 'нет'}.`
        : 'Нет данных последней проверки.';

    throw new Error(`На странице VK не удалось найти уже опубликованный пост. ${details}`);
}

async function executeChromeJsFile(scriptPath, channelFragment) {
    if (isServerPublishFlow()) {
        return executeSeleniumJsFile(scriptPath, channelFragment, {
            openUrl: channelFragmentToUrl(channelFragment),
            additionalFragments: ['vk.com'],
        });
    }

    const appleScript = `
set targetFragment to ${toAppleScriptString(channelFragment)}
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
return "VK_TAB_NOT_FOUND"
`.trim();

    const { stdout } = await execFileAsync('osascript', ['-e', appleScript]);
    const result = stdout.trim();
    if (result === 'VK_TAB_NOT_FOUND') {
        await openChromeTab(channelFragmentToUrl(channelFragment));
        await sleep(3500);

        const { stdout: retryStdout } = await execFileAsync('osascript', ['-e', appleScript]);
        const retryResult = retryStdout.trim();

        if (retryResult === 'VK_TAB_NOT_FOUND') {
            throw new Error(`Не нашёл и не смог открыть вкладку VK с URL, содержащим ${channelFragment}`);
        }

        return retryResult;
    }
    return result;
}

async function openChromeTab(url) {
    if (isServerPublishFlow()) {
        throw new Error(`Серверный publish-flow не нашёл вкладку VK и не смог открыть ${url} автоматически через local AppleScript.`);
    }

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

function channelFragmentToUrl(channelFragment) {
    const value = String(channelFragment ?? '').trim();
    if (/^https?:\/\//iu.test(value)) {
        return value;
    }

    return `https://${value.replace(/^\/+/u, '')}`;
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

function printSummary(post, shouldSubmit) {
    console.log('---');
    console.log(`TG: ${post.tgUrl}`);
    console.log(`Картинок: ${post.images.length}`);
    console.log(`Текст: ${post.text ? `${post.text.slice(0, 120)}${post.text.length > 120 ? '…' : ''}` : 'пусто'}`);
    console.log(`Режим: ${shouldSubmit ? 'publish' : 'draft'}`);
    console.log('---');
}

function createVerificationNeedles(text) {
    const normalized = normalizePostText(text);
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
