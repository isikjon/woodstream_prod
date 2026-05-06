import fs from 'node:fs';
import path from 'node:path';

export function sleep(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

/**
 * Минимальный парсер .env. Достаточно для наших нужд: KEY=VALUE,
 * комментарии (# ...) и пустые строки игнорируем; кавычки снимаем.
 */
export function loadDotenv(envPath) {
    if (!fs.existsSync(envPath)) return {};
    const raw = fs.readFileSync(envPath, 'utf8');
    const result = {};
    for (const line of raw.split('\n')) {
        const trimmed = line.trim();
        if (!trimmed || trimmed.startsWith('#')) continue;
        const eq = trimmed.indexOf('=');
        if (eq < 0) continue;
        const key = trimmed.slice(0, eq).trim();
        let value = trimmed.slice(eq + 1).trim();
        if ((value.startsWith('"') && value.endsWith('"')) ||
            (value.startsWith("'") && value.endsWith("'"))) {
            value = value.slice(1, -1);
        }
        result[key] = value;
    }
    return result;
}

export function slugFromUrl(value) {
    return value
        .replace(/^https?:\/\//iu, '')
        .replace(/[^a-zA-Z0-9_-]+/gu, '-')
        .replace(/^-+|-+$/gu, '')
        .slice(0, 80) || 'tg-post';
}

export function parseArgs(argv) {
    const result = {};
    for (const arg of argv) {
        if (!arg.startsWith('--')) continue;
        const [keyRaw, ...rest] = arg.slice(2).split('=');
        const key = camelCase(keyRaw);
        const value = rest.length ? rest.join('=') : true;
        result[key] = value === 'false' ? false : value;
    }
    return result;
}

function camelCase(value) {
    return value.replace(/-([a-z])/giu, (_, ch) => ch.toUpperCase());
}

export async function fetchWithRetry(url, init = {}, { attempts = 4, perAttemptTimeoutMs = 30_000, label = 'request' } = {}) {
    let lastError = null;
    for (let attempt = 1; attempt <= attempts; attempt++) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), perAttemptTimeoutMs);
        try {
            const response = await fetch(url, { ...init, signal: controller.signal });
            clearTimeout(timer);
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

/**
 * Главный entry-point. Если в env заданы TELEGRAM_POST_BOT_TOKEN и
 * TELEGRAM_NOTIFICATION_CHAT_ID — качаем картинки через Bot API в ОРИГИНАЛЬНОМ
 * качестве (как делает php artisan whatsapp:post-tg). Иначе fallback на
 * парсинг embed-страницы (там превью, ширина обычно 800px).
 */
export async function hydrateTelegramPost(tgUrl, targetDir, options = {}) {
    const env = options.env || loadDotenv(path.resolve(process.cwd(), '.env'));
    const notifyChatId = options.notifyChatId
        || env.TELEGRAM_FETCH_CHAT_ID
        || env.TELEGRAM_NOTIFICATION_CHAT_ID;
    const apiUrl = (options.apiUrl || env.TELEGRAM_API_URL || 'https://api.telegram.org').replace(/\/+$/u, '');

    // Порядок ботов важен: post-бот — админ канала (значит forwardMessage из канала
    // у него работает гарантированно), main-бот часто не админ. Поэтому сначала
    // пробуем post-бота. Если его /start не сделан получателем — упадёт, тогда
    // пробуем основной бот.
    const tokensToTry = options.botToken
        ? [options.botToken]
        : [env.TELEGRAM_POST_BOT_TOKEN, env.TELEGRAM_BOT_TOKEN].filter(Boolean);

    if (tokensToTry.length && notifyChatId && !options.forceEmbed) {
        for (const botToken of tokensToTry) {
            try {
                const tokenTag = botToken.split(':')[0];
                console.log(`TG: качаю через Bot API (bot=${tokenTag}, оригинальное качество)...`);
                return await hydrateTelegramPostViaBot(tgUrl, targetDir, {
                    botToken,
                    notifyChatId,
                    apiUrl,
                });
            } catch (error) {
                console.warn(`TG: bot=${botToken.split(':')[0]} не сработал (${error.message}). Пробую следующий вариант...`);
            }
        }
        console.warn('TG: ни один Bot API не сработал, переключаюсь на embed-fallback с превью.');
    } else if (!options.forceEmbed) {
        console.log('TG: токен бота / notify chat не настроены в .env — использую embed-fallback (превью).');
    }

    return hydrateTelegramPostViaEmbed(tgUrl, targetDir);
}

async function hydrateTelegramPostViaEmbed(tgUrl, targetDir) {
    // ВАЖНО: НЕ добавляем `single=1` — этот параметр на Telegram-стороне отдаёт
    // только первую картинку альбома (главную), а нам нужны все 4. С `embed=1`
    // без single Telegram возвращает full-bleed с background-image для каждого
    // фото альбома.
    const cleanUrl = tgUrl.replace(/\?(?:single|embed=\d|&)+(?=&|$)/u, '').replace(/[?&]single(=1)?(?=&|$)/giu, '');
    const embedUrl = cleanUrl.includes('?') ? `${cleanUrl}&embed=1` : `${cleanUrl}?embed=1`;
    const response = await fetchWithRetry(embedUrl, {
        headers: {
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/122.0.0.0 Safari/537.36',
        },
    }, { attempts: 4, perAttemptTimeoutMs: 30_000, label: 'tg-embed' });

    if (!response || !response.ok) {
        throw new Error(`Не удалось загрузить Telegram embed (${response ? response.status : 'no response'})`);
    }

    const html = await response.text();
    const text = formatTextForWhatsapp(extractTelegramText(html));
    const imageUrls = extractTelegramImageUrls(html);
    const images = [];

    for (const [index, imageUrl] of imageUrls.entries()) {
        const downloaded = await downloadImage(imageUrl, index, targetDir);
        if (downloaded) {
            images.push(downloaded);
        }
    }

    return { tgUrl, text, images, source: 'embed' };
}

/**
 * Получает пост через Bot API:
 *   1. Парсит URL: t.me/@channel/MSGID или t.me/c/INTERNAL_ID/MSGID
 *   2. Пересылает сообщение в личку нашего юзера через forwardMessage.
 *   3. Если это альбом (media_group_id) — пересылает соседние message_id ±15
 *      и собирает все, где media_group_id совпадает.
 *   4. Для каждого сообщения с photo берёт самый большой photo-size (file_id),
 *      через getFile получает file_path, скачивает через api/file/bot.../<path>.
 *   5. Удаляет все forwarded-сообщения, чтобы не засорять чат.
 */
async function hydrateTelegramPostViaBot(tgUrl, targetDir, { botToken, notifyChatId, apiUrl }) {
    const parsed = parseTelegramUrl(tgUrl);
    if (!parsed) throw new Error(`Не понимаю формат URL: ${tgUrl}`);

    const apiBase = `${apiUrl}/bot${botToken}`;
    const fileBase = `${apiUrl}/file/bot${botToken}`;

    // 1. Узнаём числовой chat_id канала (нужен для forwardMessage)
    const chatInfo = await tgCall(apiBase, 'getChat', { chat_id: parsed.channel });
    if (!chatInfo.ok) {
        throw new Error(`getChat провалился: ${chatInfo.description || 'unknown'}. Бот в канале как админ?`);
    }
    const channelChatId = chatInfo.result.id;

    // 2. Пересылаем сообщение себе
    const fwdMain = await tgCall(apiBase, 'forwardMessage', {
        chat_id: notifyChatId,
        from_chat_id: channelChatId,
        message_id: parsed.messageId,
    });
    if (!fwdMain.ok) {
        throw new Error(`forwardMessage провалился: ${fwdMain.description || 'unknown'}`);
    }

    const messages = [fwdMain.result];
    const forwardedIds = [fwdMain.result.message_id];
    const mediaGroupId = fwdMain.result.media_group_id || null;
    // Telegram при forwardMessage НЕ всегда передаёт media_group_id (зависит
    // от прав пересылки в канале). Зато всегда передаёт forward_origin.date
    // (timestamp оригинального сообщения) — у всех элементов альбома он
    // ОДИНАКОВЫЙ. Используем его как fallback-маркер альбома.
    const originDate = fwdMain.result.forward_origin?.date
        ?? fwdMain.result.forward_date
        ?? null;
    let rawText = fwdMain.result.caption || fwdMain.result.text || '';

    // 3. Добираем соседние message_id (±15) — это могут быть остальные элементы
    // альбома. Сценарий считаем "часть альбома", если у соседа совпадает либо
    // media_group_id, либо forward_origin.date (для каналов, где group_id не
    // приходит). Останавливаемся в каждую сторону на первом несовпадении.
    if (mediaGroupId || originDate) {
        for (const direction of [-1, 1]) {
            for (let offset = 1; offset <= 15; offset++) {
                const candidate = parsed.messageId + direction * offset;
                if (candidate <= 0) break;
                const r = await tgCall(apiBase, 'forwardMessage', {
                    chat_id: notifyChatId,
                    from_chat_id: channelChatId,
                    message_id: candidate,
                }).catch(() => null);
                if (!r || !r.ok) break;
                forwardedIds.push(r.result.message_id);

                const sameGroup = mediaGroupId
                    && (r.result.media_group_id || null) === mediaGroupId;
                const sameOriginDate = !mediaGroupId
                    && originDate != null
                    && (r.result.forward_origin?.date ?? r.result.forward_date) === originDate;

                if (sameGroup || sameOriginDate) {
                    messages.push(r.result);
                    if (!rawText && (r.result.caption || r.result.text)) {
                        rawText = r.result.caption || r.result.text;
                    }
                } else {
                    break;
                }
            }
        }
    }

    // Сортируем по message_id оригинала (forward_origin.message_id), чтобы
    // фотки шли в том же порядке, что и в исходном альбоме.
    messages.sort((a, b) => {
        const ma = a.forward_origin?.message_id ?? a.forward_from_message_id ?? 0;
        const mb = b.forward_origin?.message_id ?? b.forward_from_message_id ?? 0;
        return ma - mb;
    });

    // 4. Скачиваем фото каждого сообщения в самом большом размере.
    // ВНИМАНИЕ: `msg.photo[length-1]` НЕ всегда максимум по разрешению!
    // У Telegram бывает порядок типа [90x90, 320x320, 1024x1024, 800x800],
    // где последний меньше предпоследнего. Берём по max(width × height).
    const images = [];
    for (let i = 0; i < messages.length; i++) {
        const msg = messages[i];
        if (!Array.isArray(msg.photo) || !msg.photo.length) continue;

        const biggest = msg.photo.reduce((acc, p) => {
            const accArea = (acc.width || 0) * (acc.height || 0);
            const pArea = (p.width || 0) * (p.height || 0);
            return pArea > accArea ? p : acc;
        }, msg.photo[0]);
        const fileId = biggest.file_id;

        const fileInfo = await tgCall(apiBase, 'getFile', { file_id: fileId }).catch(() => null);
        if (!fileInfo || !fileInfo.ok) continue;
        const filePath = fileInfo.result.file_path;
        if (!filePath) continue;

        const dlUrl = `${fileBase}/${filePath}`;
        const dl = await fetchWithRetry(dlUrl, {}, { attempts: 4, perAttemptTimeoutMs: 60_000, label: `tg-photo #${i}` });
        if (!dl || !dl.ok) continue;

        const ext = path.extname(filePath).toLowerCase().replace('.', '') || 'jpg';
        const target = path.join(targetDir, `image-${i}.${ext}`);
        const buffer = Buffer.from(await dl.arrayBuffer());
        fs.writeFileSync(target, buffer);

        images.push({
            name: path.basename(target),
            filePath: target,
            mimeType: ext === 'png' ? 'image/png' : (ext === 'webp' ? 'image/webp' : 'image/jpeg'),
            sizeBytes: buffer.length,
            width: biggest.width || null,
            height: biggest.height || null,
        });
    }

    // 5. Чистим все forwarded-сообщения (чтобы не было мусора в личке)
    for (const id of forwardedIds) {
        await tgCall(apiBase, 'deleteMessage', { chat_id: notifyChatId, message_id: id })
            .catch(() => null);
    }

    if (!images.length) {
        throw new Error(`Не удалось скачать ни одной фотографии через Bot API (получено ${messages.length} сообщений из альбома, без photo).`);
    }

    return {
        tgUrl,
        text: formatTextForWhatsapp(rawText),
        images,
        source: 'bot-api',
    };
}

function parseTelegramUrl(tgUrl) {
    let m;
    if ((m = tgUrl.match(/t\.me\/c\/(\d+)\/(\d+)/u))) {
        return { channel: `-100${m[1]}`, messageId: Number(m[2]) };
    }
    if ((m = tgUrl.match(/t\.me\/([^/]+)\/(\d+)/u))) {
        return { channel: `@${m[1]}`, messageId: Number(m[2]) };
    }
    return null;
}

async function tgCall(apiBase, method, params) {
    const r = await fetchWithRetry(`${apiBase}/${method}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(params),
    }, { attempts: 3, perAttemptTimeoutMs: 30_000, label: `tg.${method}` });
    if (!r) return { ok: false, description: 'no response' };
    return await r.json();
}

function extractTelegramImageUrls(html) {
    // Главные фото поста идут как background-image у tgme_widget_message_photo /
    // tgme_widget_message_photo_wrap. А аватар канала и тумбы линков — обычные
    // <img src="...">. Поэтому игнорируем <img src> чтобы не подцепить
    // 5KB-аватарку канала, и парсим только background-image.
    const urls = new Set();
    const backgroundRegex = /background-image:\s*url\('([^']+)'\)/giu;
    const ogRegex = /<meta property="og:image" content="([^"]+)"/iu;

    for (const match of html.matchAll(backgroundRegex)) {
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

    return match[1]
        .replace(/<br\s*\/?\s*>/giu, '\n')
        .replace(/<\/p>/giu, '\n')
        .replace(/<a [^>]*href="([^"]+)"[^>]*>([\s\S]*?)<\/a>/giu, (_full, href, inner) => {
            const cleanInner = stripTags(inner);
            if (cleanInner && cleanInner.toLowerCase() !== href.toLowerCase()) {
                return `${cleanInner} (${href})`;
            }
            return href;
        })
        .replace(/<[^>]+>/gu, '')
        .replace(/&nbsp;/giu, ' ')
        .replace(/&amp;/giu, '&')
        .replace(/&quot;/giu, '"')
        .replace(/&#39;/giu, "'")
        .replace(/&lt;/giu, '<')
        .replace(/&gt;/giu, '>')
        .replace(/\u00a0/gu, ' ')
        .replace(/[ \t]+\n/gu, '\n')
        .trim();
}

function stripTags(value) {
    return value.replace(/<[^>]+>/gu, '').replace(/\s+/gu, ' ').trim();
}

export function normalizePostText(text) {
    return text
        .replace(/\r\n/gu, '\n')
        .replace(/\n{3,}/gu, '\n\n')
        .trim();
}

/**
 * Удаляет combining-символы зачёркивания (U+0335..U+0338).
 *
 * Зачем: пользователи иногда оборачивают текст в strikethrough через
 * combining marks (например "Ц̶е̶н̶а̶: 100 ₽" вместо встроенного формата).
 * VK и Telegram рендерят это как зачёркнутый текст, а WhatsApp Desktop
 * показывает каждую combining-марку как отдельный дефис/тильду — текст
 * в чате превращается в "-Ц-е-н-а-: 100 ₽".
 *
 * НЕ применяй эту функцию к VK-тексту — там зачёркивание работает.
 * Применяй только перед вставкой в WhatsApp.
 */
export function stripStrikethroughCombiningMarks(text) {
    return String(text ?? '').replace(/[\u0335-\u0338]/gu, '');
}

export function formatTextForWhatsapp(text) {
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
        sizeBytes: buffer.length,
        width: null,
        height: null,
    };
}

function normalizeTelegramAssetUrl(url) {
    if (!url) return null;
    if (/^https?:/iu.test(url)) return url;
    if (url.startsWith('//')) return `https:${url}`;
    if (url.startsWith('/')) return `https://t.me${url}`;
    return null;
}

function guessImageExtension(contentType, url) {
    const lowered = (contentType || '').toLowerCase();
    if (lowered.includes('png')) return 'png';
    if (lowered.includes('webp')) return 'webp';
    if (lowered.includes('gif')) return 'gif';
    const fromUrl = url.split('.').pop().toLowerCase();
    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(fromUrl)) {
        return fromUrl === 'jpeg' ? 'jpg' : fromUrl;
    }
    return 'jpg';
}

function normalizeMimeType(contentType, extension) {
    const lowered = (contentType || '').toLowerCase();
    if (lowered.startsWith('image/')) {
        const stripped = lowered.split(';')[0].trim();
        return stripped === 'image/jpg' ? 'image/jpeg' : stripped;
    }
    if (extension === 'png') return 'image/png';
    if (extension === 'webp') return 'image/webp';
    if (extension === 'gif') return 'image/gif';
    return 'image/jpeg';
}
