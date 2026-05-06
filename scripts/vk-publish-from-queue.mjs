#!/usr/bin/env node

import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import process from 'node:process';
import readline from 'node:readline/promises';
import { execFile, spawn } from 'node:child_process';
import { promisify } from 'node:util';
import { fileURLToPath } from 'node:url';

import { chromium } from 'playwright-core';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');
const execFileAsync = promisify(execFile);
const env = loadDotEnv(path.join(rootDir, '.env'));
const args = parseArgs(process.argv.slice(2));

const queueFile = path.resolve(rootDir, args.queue ?? 'storage/app/tg-queue/queue.json');
const imagesDir = path.resolve(rootDir, args.imagesDir ?? 'storage/app/tg-queue/images');
const postUrl = args.postUrl ?? env.VK_AUTOMATION_POST_URL ?? '';
const profileDir = expandHome(args.profileDir ?? env.VK_AUTOMATION_PROFILE_DIR ?? '~/.woodstream/vk-playwright-profile');
const chromePath = expandHome(args.chromePath ?? env.VK_AUTOMATION_CHROME_PATH ?? detectChromePath());
const cookieHeader = args.cookieHeader ?? env.VK_AUTOMATION_COOKIE_HEADER ?? '';
const cookiesFile = expandHome(args.cookiesFile ?? env.VK_AUTOMATION_COOKIES_FILE ?? '');
const dryRun = args.dryRun;
const publish = args.publish;
const keepOpen = args.keepOpen;

await main();

async function main() {
    if (!postUrl && !dryRun) {
        console.error('Не задан URL публикации VK. Передайте --post-url=... или укажите VK_AUTOMATION_POST_URL в .env.');
        process.exit(1);
    }

    if (!dryRun && (!chromePath || !fs.existsSync(chromePath))) {
        console.error('Не найден Chrome/Chromium. Укажите путь через --chrome-path=... или VK_AUTOMATION_CHROME_PATH в .env.');
        process.exit(1);
    }

    fs.mkdirSync(imagesDir, { recursive: true });
    ensureQueueFile(queueFile);
    if (!dryRun) {
        fs.mkdirSync(profileDir, { recursive: true });
    }

    const queue = readQueue(queueFile);
    const post = pickPost(queue, args.postId);

    if (!post) {
        console.error('Подходящий pending-пост не найден в очереди.');
        process.exit(1);
    }

    const hydration = await hydratePostAssets(post, queue, { queueFile, imagesDir });
    const imagePaths = hydration.imagePaths;
    const postText = normalizePostText(post.text ?? hydration.fallbackText ?? '');

    printPostSummary(post, imagePaths, postText);

    if (dryRun) {
        return;
    }

    const rl = readline.createInterface({
        input: process.stdin,
        output: process.stdout,
    });

    let context;

    try {
        context = await chromium.launchPersistentContext(profileDir, {
            executablePath: chromePath,
            headless: false,
            viewport: null,
            args: [
                '--start-maximized',
                '--disable-blink-features=AutomationControlled',
            ],
        });

        const page = context.pages()[0] ?? await context.newPage();
        if (cookiesFile) {
            console.log(`Загружаю VK cookies из файла: ${cookiesFile}`);
            await applyCookiesFile(context, cookiesFile);
        } else if (cookieHeader.trim()) {
            console.log('Добавляю VK cookies в automation-профиль...');
            await applyCookieHeader(context, cookieHeader);
        }

        console.log(`Открываю VK: ${postUrl}`);
        await page.goto(postUrl, { waitUntil: 'domcontentloaded' });
        await page.waitForLoadState('networkidle').catch(() => {});

        if (/login/i.test(page.url())) {
            await waitForEnter(rl, 'Похоже, VK просит логин. Войди вручную в открытом окне и нажми Enter здесь.');
        }

        await waitForEnter(
            rl,
            'Подготовь страницу VK так, чтобы был виден инпут "Новый пост", затем нажми Enter.'
        );

        const composer = await ensureVkComposer(page, rl);
        await composer.click({ timeout: 5_000 });
        await page.waitForTimeout(300);

        if (imagePaths.length > 0) {
            console.log(`Вставляю ${imagePaths.length} картинку(и) через Cmd+V...`);
            try {
                await pasteImagesViaClipboard(page, composer, imagePaths);
            } catch (error) {
                console.warn(`Вставка через буфер не удалась: ${error.message}`);
                console.warn('Пробую запасной вариант через file input...');
                const fileInput = await ensureVkFileInput(page, rl);
                await fileInput.setInputFiles(imagePaths);
                await page.waitForTimeout(1500);
            }
        } else {
            console.log('У поста нет картинок, пропускаю вставку изображений.');
        }

        if (postText.trim()) {
            console.log('Переношу текст поста...');
            await pasteTextViaClipboard(page, composer, postText);
            await page.waitForTimeout(500);
        } else {
            console.log('Текст поста пустой, пропускаю перенос текста.');
        }

        if (!publish) {
            console.log('Черновик подготовлен. Для автоклика публикации запусти скрипт с флагом --publish.');
            if (keepOpen) {
                await waitForEnter(rl, 'Браузер остаётся открытым. Нажми Enter, когда можно завершить скрипт.');
            }
            return;
        }

        await waitForEnter(
            rl,
            'Проверь, что картинки догрузились и текст на месте. Нажми Enter, и я нажму кнопку публикации.'
        );

        const publishButton = await ensurePublishButton(page, rl);
        await publishButton.click();
        await page.waitForTimeout(2000);

        const confirmed = await askYesNo(rl, 'Публикация ушла успешно? [Y/n] ');
        if (confirmed) {
            markPostSent(queue, post.id);
            writeQueue(queueFile, queue);
            console.log(`Пост ${post.id} помечен как sent.`);
        } else {
            console.log('Пост оставлен в pending для повторной попытки.');
        }

        if (keepOpen) {
            await waitForEnter(rl, 'Браузер остаётся открытым. Нажми Enter, когда можно завершить скрипт.');
        }
    } finally {
        rl.close();
        if (context && !keepOpen) {
            await context.close().catch(() => {});
        }
    }
}

function loadDotEnv(filePath) {
    if (!fs.existsSync(filePath)) {
        return {};
    }

    const result = {};
    for (const rawLine of fs.readFileSync(filePath, 'utf8').split(/\r?\n/u)) {
        const line = rawLine.trim();
        if (!line || line.startsWith('#')) {
            continue;
        }

        const separatorIndex = line.indexOf('=');
        if (separatorIndex === -1) {
            continue;
        }

        const key = line.slice(0, separatorIndex).trim();
        let value = line.slice(separatorIndex + 1).trim();

        if (
            (value.startsWith('"') && value.endsWith('"')) ||
            (value.startsWith("'") && value.endsWith("'"))
        ) {
            value = value.slice(1, -1);
        }

        result[key] = value;
    }

    return result;
}

function parseArgs(argv) {
    const parsed = {
        publish: false,
        dryRun: false,
        keepOpen: false,
    };

    for (const arg of argv) {
        if (arg === '--publish') {
            parsed.publish = true;
            continue;
        }
        if (arg === '--dry-run') {
            parsed.dryRun = true;
            continue;
        }
        if (arg === '--keep-open') {
            parsed.keepOpen = true;
            continue;
        }
        if (arg.startsWith('--post-id=')) {
            parsed.postId = arg.slice('--post-id='.length);
            continue;
        }
        if (arg.startsWith('--post-url=')) {
            parsed.postUrl = arg.slice('--post-url='.length);
            continue;
        }
        if (arg.startsWith('--queue=')) {
            parsed.queue = arg.slice('--queue='.length);
            continue;
        }
        if (arg.startsWith('--images-dir=')) {
            parsed.imagesDir = arg.slice('--images-dir='.length);
            continue;
        }
        if (arg.startsWith('--profile-dir=')) {
            parsed.profileDir = arg.slice('--profile-dir='.length);
            continue;
        }
        if (arg.startsWith('--chrome-path=')) {
            parsed.chromePath = arg.slice('--chrome-path='.length);
            continue;
        }
        if (arg.startsWith('--cookie-header=')) {
            parsed.cookieHeader = arg.slice('--cookie-header='.length);
            continue;
        }
        if (arg.startsWith('--cookies-file=')) {
            parsed.cookiesFile = arg.slice('--cookies-file='.length);
        }
    }

    return parsed;
}

function expandHome(targetPath) {
    if (!targetPath) {
        return '';
    }

    if (targetPath === '~') {
        return os.homedir();
    }

    if (targetPath.startsWith('~/')) {
        return path.join(os.homedir(), targetPath.slice(2));
    }

    return targetPath;
}

function detectChromePath() {
    const candidates = [
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Google Chrome Canary.app/Contents/MacOS/Google Chrome Canary',
        '/Applications/Chromium.app/Contents/MacOS/Chromium',
        '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
    ];

    return candidates.find((candidate) => fs.existsSync(candidate)) ?? '';
}

function readQueue(filePath) {
    try {
        return JSON.parse(fs.readFileSync(filePath, 'utf8'));
    } catch (error) {
        console.error(`Не удалось прочитать очередь ${filePath}: ${error.message}`);
        process.exit(1);
    }
}

function ensureQueueFile(filePath) {
    if (fs.existsSync(filePath)) {
        return;
    }

    fs.mkdirSync(path.dirname(filePath), { recursive: true });
    fs.writeFileSync(filePath, '[]\n', 'utf8');
}

function writeQueue(filePath, queue) {
    fs.writeFileSync(filePath, `${JSON.stringify(queue, null, 2)}\n`, 'utf8');
}

function pickPost(queue, postId) {
    if (postId) {
        return queue.find((item) => String(item.id) === String(postId));
    }

    return queue.find((item) => item.status === 'pending');
}

function markPostSent(queue, postId) {
    const post = queue.find((item) => item.id === postId);
    if (!post) {
        return;
    }

    post.status = 'sent';
    post.sent_at = new Date().toISOString();
}

async function hydratePostAssets(post, queue, options) {
    const imagePaths = resolveExistingImages(post, options.imagesDir);
    let fallbackText = '';

    if (imagePaths.length > 0) {
        return { imagePaths, fallbackText };
    }

    const tgUrl = buildTelegramUrl(post);
    if (!tgUrl) {
        return { imagePaths, fallbackText };
    }

    console.log(`Локальных картинок нет, добираю их из Telegram: ${tgUrl}`);
    const embedUrl = tgUrl.includes('?') ? `${tgUrl}&embed=1&single=1` : `${tgUrl}?embed=1&single=1`;
    const response = await fetch(embedUrl, {
        headers: {
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/122.0.0.0 Safari/537.36',
        },
    });

    if (!response.ok) {
        throw new Error(`Не удалось загрузить Telegram embed (${response.status})`);
    }

    const html = await response.text();
    const imageUrls = extractTelegramImageUrls(html);
    fallbackText = extractTelegramText(html);

    if (imageUrls.length === 0) {
        return { imagePaths: [], fallbackText };
    }

    const downloaded = [];
    for (const [index, imageUrl] of imageUrls.entries()) {
        const filePath = await downloadImage(imageUrl, post.id, index, options.imagesDir);
        if (filePath) {
            downloaded.push(filePath);
        }
    }

    if (downloaded.length > 0) {
        post.images = downloaded.map((absolutePath) => path.basename(absolutePath));
        if (!post.text && fallbackText) {
            post.text = fallbackText;
        }
        writeQueue(options.queueFile, queue);
    }

    return { imagePaths: downloaded, fallbackText };
}

function resolveExistingImages(post, imagesDir) {
    return (post.images ?? [])
        .map((filename) => path.join(imagesDir, filename))
        .filter((candidate) => fs.existsSync(candidate));
}

function buildTelegramUrl(post) {
    if (post.tg_url) {
        return post.tg_url;
    }

    if (post.tg_channel && post.tg_message_id) {
        return `https://t.me/${post.tg_channel}/${post.tg_message_id}`;
    }

    return '';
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

async function downloadImage(url, postId, index, imagesDir) {
    const response = await fetch(url, {
        headers: {
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/122.0.0.0 Safari/537.36',
            Referer: 'https://t.me/',
        },
    });

    if (!response.ok) {
        console.warn(`Не удалось скачать картинку ${url}: HTTP ${response.status}`);
        return null;
    }

    const contentType = response.headers.get('content-type') ?? 'image/jpeg';
    const extension = guessImageExtension(contentType, url);
    const fileName = `${postId}_img${index}.${extension}`;
    const filePath = path.join(imagesDir, fileName);
    const buffer = Buffer.from(await response.arrayBuffer());

    fs.writeFileSync(filePath, buffer);
    return filePath;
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

function normalizePostText(text) {
    return decodeHtmlEntities(String(text ?? ''))
        .replace(/\r\n/gu, '\n')
        .replace(/\n{3,}/gu, '\n\n')
        .trim();
}

function printPostSummary(post, imagePaths, postText) {
    console.log('---');
    console.log(`Пост: ${post.id}`);
    console.log(`TG: ${post.tg_url ?? buildTelegramUrl(post) ?? 'n/a'}`);
    console.log(`Картинок: ${imagePaths.length}`);
    console.log(`Текст: ${postText ? `${postText.slice(0, 120)}${postText.length > 120 ? '…' : ''}` : 'пусто'}`);
    console.log('---');
}

async function applyCookieHeader(context, header) {
    const cookies = parseCookieHeader(header);
    if (cookies.length === 0) {
        return;
    }

    await context.addCookies(
        cookies.map((cookie) => ({
            ...cookie,
            domain: '.vk.com',
            path: '/',
            httpOnly: false,
            secure: true,
            sameSite: 'Lax',
        }))
    );
}

async function applyCookiesFile(context, filePath) {
    if (!fs.existsSync(filePath)) {
        throw new Error(`Файл cookies не найден: ${filePath}`);
    }

    const raw = fs.readFileSync(filePath, 'utf8');
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) {
        throw new Error('Файл cookies должен содержать JSON-массив.');
    }

    const cookies = parsed
        .map(normalizePlaywrightCookie)
        .filter(Boolean);

    if (cookies.length === 0) {
        throw new Error('В файле cookies нет валидных элементов для Playwright.');
    }

    await context.addCookies(cookies);
}

function parseCookieHeader(header) {
    return String(header)
        .split(';')
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part) => {
            const separatorIndex = part.indexOf('=');
            if (separatorIndex === -1) {
                return null;
            }

            const name = part.slice(0, separatorIndex).trim();
            const value = part.slice(separatorIndex + 1).trim();
            if (!name) {
                return null;
            }

            return { name, value };
        })
        .filter(Boolean);
}

function normalizePlaywrightCookie(cookie) {
    if (!cookie || typeof cookie !== 'object') {
        return null;
    }

    if (!cookie.name || typeof cookie.value === 'undefined') {
        return null;
    }

    const normalized = {
        name: String(cookie.name),
        value: String(cookie.value),
        domain: cookie.domain ? String(cookie.domain) : '.vk.com',
        path: cookie.path ? String(cookie.path) : '/',
        httpOnly: Boolean(cookie.httpOnly),
        secure: typeof cookie.secure === 'boolean' ? cookie.secure : true,
    };

    const sameSiteMap = {
        no_restriction: 'None',
        unspecified: 'Lax',
        lax: 'Lax',
        strict: 'Strict',
        none: 'None',
    };
    const sameSiteKey = String(cookie.sameSite ?? '').toLowerCase();
    normalized.sameSite = sameSiteMap[sameSiteKey] ?? 'Lax';

    if (typeof cookie.expirationDate === 'number' && Number.isFinite(cookie.expirationDate)) {
        normalized.expires = cookie.expirationDate;
    }

    if (cookie.url) {
        normalized.url = String(cookie.url);
        delete normalized.domain;
        delete normalized.path;
    }

    return normalized;
}

async function ensureVkFileInput(page, rl) {
    let input = await findFileInput(page);
    if (input) {
        return input;
    }

    await clickCandidateButtons(page, [
        /фото/iu,
        /фотограф/iu,
        /картин/iu,
        /добавить/iu,
        /медиа/iu,
        /видео/iu,
    ]);

    input = await findFileInput(page);
    if (input) {
        return input;
    }

    await waitForEnter(
        rl,
        'Не нашёл input[type=file] автоматически. Открой вручную блок добавления фото в VK и нажми Enter.'
    );

    input = await findFileInput(page);
    if (!input) {
        throw new Error('Не удалось найти file input на странице VK. Нужно уточнить селекторы под ваш интерфейс VK.');
    }

    return input;
}

async function findFileInput(page) {
    const selectors = [
        'input[type="file"][accept*="image"]',
        'input[type="file"][multiple]',
        'input[type="file"]',
    ];

    for (const selector of selectors) {
        const locator = page.locator(selector).first();
        if (await locator.count()) {
            return locator;
        }
    }

    return null;
}

async function ensureVkEditor(page, rl) {
    let editor = await findTextEditor(page);
    if (editor) {
        return editor;
    }

    await waitForEnter(
        rl,
        'Не нашёл поле ввода поста. Кликни вручную в редактор VK и нажми Enter.'
    );

    editor = await findTextEditor(page);
    if (!editor) {
        throw new Error('Не удалось найти редактор текста VK. Нужно уточнить селекторы под ваш интерфейс VK.');
    }

    return editor;
}

async function ensureVkComposer(page, rl) {
    let composer = await findVkComposer(page);
    if (composer) {
        return composer;
    }

    await waitForEnter(
        rl,
        'Не нашёл инпут "Новый пост". Открой нужный канал/композер вручную и нажми Enter.'
    );

    composer = await findVkComposer(page);
    if (!composer) {
        throw new Error('Не удалось найти инпут "Новый пост". Нужно уточнить селекторы под ваш интерфейс VK.');
    }

    return composer;
}

async function findVkComposer(page) {
    const selectors = [
        '.ChannelComposer__input[contenteditable="true"]',
        '.ComposerInput__input[contenteditable="true"]',
        '[contenteditable="true"][data-placeholder="Новый пост"]',
        '[contenteditable="true"][aria-label="Новый пост"]',
        '.ChannelComposer [contenteditable="true"]',
    ];

    for (const selector of selectors) {
        const locator = page.locator(selector).first();
        if (await locator.count()) {
            return locator;
        }
    }

    const candidates = await page.locator('[contenteditable="true"], [role="textbox"]').elementHandles();
    let best = null;
    let bestScore = -1;

    for (const handle of candidates) {
        const score = await handle.evaluate((element) => {
            const text = [
                element.getAttribute('data-placeholder') ?? '',
                element.getAttribute('aria-label') ?? '',
                element.getAttribute('placeholder') ?? '',
                element.className ?? '',
            ].join(' ');
            if (!/новый пост|composerinput|channelcomposer/iu.test(text)) {
                return -1;
            }

            const rect = element.getBoundingClientRect();
            if (rect.width < 80 || rect.height < 20) {
                return -1;
            }

            return rect.width * rect.height;
        });

        if (score > bestScore) {
            best = handle;
            bestScore = score;
        }
    }

    return best;
}

async function findTextEditor(page) {
    const candidates = await page.locator('textarea, [contenteditable="true"], [role="textbox"]').elementHandles();
    let best = null;
    let bestScore = -1;

    for (const handle of candidates) {
        const box = await handle.boundingBox();
        if (!box || box.width < 80 || box.height < 20) {
            continue;
        }

        const score = box.width * box.height;
        if (score > bestScore) {
            best = handle;
            bestScore = score;
        }
    }

    return best;
}

async function fillEditor(page, handle, text) {
    const tagName = await handle.evaluate((element) => element.tagName.toLowerCase());
    const isContentEditable = await handle.evaluate((element) => element.isContentEditable);

    await handle.click({ timeout: 5_000 });

    if (tagName === 'textarea' || tagName === 'input') {
        await handle.fill(text);
        return;
    }

    if (isContentEditable) {
        await page.keyboard.press('Meta+A');
        await page.keyboard.press('Backspace');
        await page.keyboard.insertText(text);
        return;
    }

    throw new Error('Нашёл элемент для текста, но не смог определить способ вставки.');
}

async function ensurePublishButton(page, rl) {
    let button = await findPublishButton(page);
    if (button) {
        return button;
    }

    await waitForEnter(
        rl,
        'Не нашёл кнопку публикации автоматически. Доскроль до неё или открой нужный экран VK и нажми Enter.'
    );

    button = await findPublishButton(page);
    if (!button) {
        throw new Error('Не удалось найти кнопку публикации VK. Нужно уточнить селекторы под ваш интерфейс VK.');
    }

    return button;
}

async function findPublishButton(page) {
    const channelSubmit = page.locator('.ChannelComposer__button--submit').first();
    if (await channelSubmit.count()) {
        return channelSubmit;
    }

    const regexes = [/опубликовать/iu, /publish/iu, /отправить/iu, /разместить/iu];
    for (const regex of regexes) {
        const button = page.getByRole('button', { name: regex }).first();
        if (await button.count()) {
            return button;
        }
    }

    return null;
}

async function clickCandidateButtons(page, regexes) {
    for (const regex of regexes) {
        const button = page.getByRole('button', { name: regex }).first();
        if (await button.count()) {
            await button.click().catch(() => {});
            await page.waitForTimeout(500);
        }
    }
}

async function pasteImagesViaClipboard(page, composer, imagePaths) {
    await page.bringToFront();

    for (const imagePath of imagePaths) {
        const prepared = await prepareImageForClipboard(imagePath);
        await copyImageToClipboard(prepared.filePath, prepared.clipboardType);
        await composer.click({ timeout: 5_000 });
        await page.keyboard.press('Meta+V');
        await page.waitForTimeout(1200);
    }
}

async function pasteTextViaClipboard(page, composer, text) {
    await copyTextToClipboard(text);
    await composer.click({ timeout: 5_000 });
    await page.keyboard.press('Meta+V');
}

async function prepareImageForClipboard(filePath) {
    const extension = path.extname(filePath).toLowerCase();
    if (extension === '.png') {
        return { filePath, clipboardType: '«class PNGf»' };
    }
    if (extension === '.jpg' || extension === '.jpeg') {
        return { filePath, clipboardType: 'JPEG picture' };
    }
    if (extension === '.gif') {
        return { filePath, clipboardType: 'GIF picture' };
    }
    if (extension === '.tif' || extension === '.tiff') {
        return { filePath, clipboardType: 'TIFF picture' };
    }

    const tempFilePath = path.join(os.tmpdir(), `${path.basename(filePath, extension)}-${Date.now()}.png`);
    await execFileAsync('sips', ['-s', 'format', 'png', filePath, '--out', tempFilePath]);
    return { filePath: tempFilePath, clipboardType: '«class PNGf»' };
}

async function copyImageToClipboard(filePath, clipboardType) {
    const escapedPath = filePath.replace(/\\/gu, '\\\\').replace(/"/gu, '\\"');
    await execFileAsync('osascript', [
        '-e',
        `set imageData to (read POSIX file "${escapedPath}" as ${clipboardType})`,
        '-e',
        'set the clipboard to imageData',
    ]);
}

async function copyTextToClipboard(text) {
    await new Promise((resolve, reject) => {
        const child = spawn('pbcopy');
        let settled = false;

        child.on('error', (error) => {
            if (!settled) {
                settled = true;
                reject(error);
            }
        });

        child.on('close', (code) => {
            if (settled) {
                return;
            }

            if (code === 0) {
                settled = true;
                resolve();
                return;
            }

            settled = true;
            reject(new Error(`pbcopy завершился с кодом ${code}`));
        });

        child.stdin.write(text, 'utf8');
        child.stdin.end();
    });
}

async function waitForEnter(rl, message) {
    await rl.question(`${message}\n`);
}

async function askYesNo(rl, message) {
    const answer = (await rl.question(message)).trim().toLowerCase();
    return answer === '' || answer === 'y' || answer === 'yes' || answer === 'д' || answer === 'да';
}
