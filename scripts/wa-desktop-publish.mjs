#!/usr/bin/env node

import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import process from 'node:process';
import { execFile, spawn } from 'node:child_process';
import { promisify } from 'node:util';

import {
    hydrateTelegramPost,
    parseArgs,
    sleep,
    slugFromUrl,
    stripStrikethroughCombiningMarks,
} from './lib/telegram.mjs';

const execFileAsync = promisify(execFile);
const args = parseArgs(process.argv.slice(2));

// Префикс времени к каждому console.log/error, чтобы по логу было видно
// сколько занимает каждый шаг (особенно AppleScript / Swift NSPasteboard).
const startedAt = Date.now();
const baseLog = console.log.bind(console);
const baseErr = console.error.bind(console);
const stamp = () => {
    const elapsed = ((Date.now() - startedAt) / 1000).toFixed(2).padStart(6, ' ');
    return `[t+${elapsed}s]`;
};
console.log = (...args) => baseLog(stamp(), ...args);
console.error = (...args) => baseErr(stamp(), ...args);

process.on('uncaughtException', (err) => {
    baseErr(stamp(), 'UNCAUGHT EXCEPTION:', err && err.stack ? err.stack : err);
    process.exit(1);
});
process.on('unhandledRejection', (reason) => {
    baseErr(stamp(), 'UNHANDLED REJECTION:', reason && reason.stack ? reason.stack : reason);
    process.exit(1);
});

if (!args.tgUrl) {
    console.error('Использование: npm run wa:desktop -- --tg-url=<URL> [--chat-name=<NAME>] [--draft] [--no-text] [--verify-only] [--send-key=return|cmd-return]');
    process.exit(1);
}

const shouldSubmit = !args.draft;
const skipText = args.noText === true;
const verifyOnly = args.verifyOnly === true;
const chatName = typeof args.chatName === 'string'
    ? args.chatName.trim()
    : String(process.env.WA_DESKTOP_CHAT_NAME || '').trim();
const sendKey = (args.sendKey === 'cmd-return' || args.sendKey === 'cmd_return') ? 'cmd_return' : 'return';
const workDir = path.join(os.tmpdir(), 'woodstream-wa-desktop', slugFromUrl(args.tgUrl));

await main();

async function main() {
    fs.mkdirSync(workDir, { recursive: true });

    console.log(`Скачиваю пост из Telegram: ${args.tgUrl}`);
    const post = await hydrateTelegramPost(args.tgUrl, workDir, {
        forceEmbed: args.forceEmbed === true,
    });

    // WhatsApp Desktop НЕ умеет рендерить combining-символы зачёркивания
    // (U+0335..U+0338) и показывает их как отдельные дефисы/тильды. VK эти
    // символы понимает, поэтому в lib мы их НЕ трогаем. Чистим именно здесь —
    // только для WhatsApp.
    const originalLength = post.text.length;
    post.text = stripStrikethroughCombiningMarks(post.text);
    if (post.text.length !== originalLength) {
        console.log(`WA cleanup: убрано ${originalLength - post.text.length} combining-strikethrough символов из текста.`);
    }

    console.log('---');
    console.log(`Источник: ${post.source === 'bot-api' ? 'Bot API (оригинал)' : 'embed (превью)'}`);
    console.log(`Картинок: ${post.images.length}`);
    for (const img of post.images) {
        const size = img.sizeBytes ? `${(img.sizeBytes / 1024).toFixed(0)} KB` : '?';
        const dims = (img.width && img.height) ? `${img.width}×${img.height}` : '';
        console.log(`  • ${img.name} ${dims ? `(${dims}, ${size})` : `(${size})`}`);
    }
    console.log(`Текст: ${post.text ? truncate(post.text, 200) : '(пусто)'}`);
    console.log(`Чат: ${chatName || '(использую уже открытый чат WhatsApp Desktop)'}`);
    console.log(`Режим: ${verifyOnly ? 'verify-only' : (shouldSubmit ? 'publish' : 'draft')} | Send-key: ${sendKey === 'cmd_return' ? 'Cmd+Return' : 'Return'}`);
    console.log('---');

    if (!post.images.length && !post.text) {
        console.error('Пост пуст: нет ни фото, ни текста.');
        process.exit(1);
    }

    // verify-only: ничего не делаем в WhatsApp. Просто подтверждаем, что
    // данные поста доступны (Bot API/embed работает) и текст разобрался.
    // Используется панелью local-vk-publisher для health-check.
    if (verifyOnly) {
        console.log(`VERIFY OK: длина текста=${post.text.length}, картинок=${post.images.length}.`);
        return;
    }

    // Изолированная папка с альбомом — копируем фото туда, чтобы все были рядом
    // и в clipboard ушли только они.
    const albumDir = path.join(workDir, 'album');
    fs.rmSync(albumDir, { recursive: true, force: true });
    fs.mkdirSync(albumDir, { recursive: true });

    const isolatedPaths = post.images.map((image, index) => {
        const targetPath = path.join(albumDir, `${String(index + 1).padStart(2, '0')}-${path.basename(image.filePath)}`);
        fs.copyFileSync(image.filePath, targetPath);
        return targetPath;
    });

    if (chatName) {
        console.log(`Активирую WhatsApp Desktop. chat-name="${chatName}" передан только для лога; публикация идёт в уже открытый чат.`);
    } else {
        console.log('Активирую WhatsApp Desktop. Публикация идёт в уже открытый чат.');
    }
    await activateWhatsAppDesktop();
    await waitForFrontmostApp('WhatsApp', 3000);
    await sleep(700);

    if (isolatedPaths.length) {
        console.log(`Копирую ${isolatedPaths.length} фото через Finder в системный буфер обмена...`);
        const count = await setFilesOnPasteboard(isolatedPaths);
        console.log(`Clipboard: ${count} файл(ов) скопировано через Finder.`);
        await activateWhatsAppDesktop();
        await waitForFrontmostApp('WhatsApp', 3000);
        await sleep(450);
        console.log('Фокусирую окно чата WhatsApp перед вставкой альбома...');
        await focusWhatsAppArea('chat');
        await sleep(250);

        console.log('Cmd+V в WhatsApp Desktop — вставляю весь альбом сразу...');
        await pressCmdVInWhatsApp();
        // При запуске из local-vk-publisher WhatsApp иногда открывает редактор
        // альбома медленнее, чем при ручном запуске из терминала. Если слишком
        // рано перейти к вставке текста, подпись уходит в обычный composer, а
        // не в caption-поле медиаредактора. Даём WA больше времени стабильно
        // открыть редактор альбома.
        await sleep(5200);
    }

    if (post.text && !skipText) {
        console.log('Кладу подпись в clipboard и вставляю текст...');
        await setStringOnPasteboard(post.text);
        await activateWhatsAppDesktop();
        await waitForFrontmostApp('WhatsApp', 3000);
        await sleep(250);
        console.log('Фокусирую область подписи WhatsApp перед вставкой текста...');
        await focusWhatsAppArea(isolatedPaths.length ? 'caption' : 'chat');
        await sleep(250);
        await pressCmdVInWhatsApp();
        await sleep(500);
    }

    if (!shouldSubmit) {
        console.log('Черновик готов в WA Desktop. Я ничего не нажимаю — режим --draft. Жми Send сам.');
        return;
    }

    console.log(`Отправляю пост (${sendKey === 'cmd_return' ? 'Cmd+Return' : 'Return'})...`);
    await activateWhatsAppDesktop();
    await waitForFrontmostApp('WhatsApp', 3000);
    if (sendKey === 'cmd_return') {
        await pressCmdReturnInWhatsApp();
    } else {
        await pressReturnInWhatsApp();
    }

    await sleep(400);
    console.log('Готово. Проверь WhatsApp Desktop.');
}

// ---------- WhatsApp Desktop UI scripting ----------

async function activateWhatsAppDesktop() {
    const appleScript = `
tell application "WhatsApp" to activate
delay 0.2
return "OK"
`.trim();
    await execFileAsync('osascript', ['-e', appleScript]);
}

async function waitForFrontmostApp(expectedName, timeoutMs = 3000) {
    const startedAt = Date.now();
    const script = 'tell application "System Events" to get name of first application process whose frontmost is true';

    while (Date.now() - startedAt < timeoutMs) {
        const { stdout } = await execFileAsync('osascript', ['-e', script]);
        if (String(stdout || '').trim() === expectedName) {
            return;
        }
        await sleep(120);
    }

    throw new Error(`Не удалось дождаться frontmost app "${expectedName}" за ${timeoutMs}ms.`);
}

async function pressCmdVInWhatsApp() {
    const appleScript = `
tell application "WhatsApp" to activate
delay 0.15
tell application "System Events"
  keystroke "v" using command down
end tell
return "OK"
`.trim();
    await execFileAsync('osascript', ['-e', appleScript]);
}

async function pressReturnInWhatsApp() {
    const appleScript = `
tell application "WhatsApp" to activate
delay 0.15
tell application "System Events"
  key code 36
end tell
return "OK"
`.trim();
    await execFileAsync('osascript', ['-e', appleScript]);
}

async function pressCmdReturnInWhatsApp() {
    const appleScript = `
tell application "WhatsApp" to activate
delay 0.15
tell application "System Events"
  key code 36 using command down
end tell
return "OK"
`.trim();
    await execFileAsync('osascript', ['-e', appleScript]);
}

async function focusWhatsAppArea(kind = 'chat') {
    const bounds = await getFrontWindowBounds('WhatsApp');
    if (!bounds) {
        console.log(`Не удалось получить bounds окна WhatsApp для focus kind=${kind}, продолжаю без клика.`);
        return;
    }

    const ratios = kind === 'caption'
        ? { x: 0.38, y: 0.92 }
        : { x: 0.52, y: 0.93 };

    const clickX = Math.round(bounds.x + (bounds.width * ratios.x));
    const clickY = Math.round(bounds.y + (bounds.height * ratios.y));

    await clickAt(clickX, clickY);
}

async function getFrontWindowBounds(appName) {
    const appleScript = `
tell application "System Events"
  tell process "${appName}"
    if not (exists front window) then
      return ""
    end if
    set {xPos, yPos} to position of front window
    set {winWidth, winHeight} to size of front window
    return (xPos as string) & "," & (yPos as string) & "," & (winWidth as string) & "," & (winHeight as string)
  end tell
end tell
`.trim();

    const { stdout } = await execFileAsync('osascript', ['-e', appleScript]);
    const raw = String(stdout || '').trim();
    if (!raw) {
        return null;
    }

    const [x, y, width, height] = raw.split(',').map((value) => Number(String(value).trim()));
    if (![x, y, width, height].every(Number.isFinite)) {
        return null;
    }

    return { x, y, width, height };
}

function clickAt(x, y) {
    return new Promise((resolve, reject) => {
        const swiftSource = `
import Foundation
import ApplicationServices

let point = CGPoint(x: ${Math.round(x)}, y: ${Math.round(y)})

let move = CGEvent(mouseEventSource: nil, mouseType: .mouseMoved, mouseCursorPosition: point, mouseButton: .left)
let down = CGEvent(mouseEventSource: nil, mouseType: .leftMouseDown, mouseCursorPosition: point, mouseButton: .left)
let up = CGEvent(mouseEventSource: nil, mouseType: .leftMouseUp, mouseCursorPosition: point, mouseButton: .left)

move?.post(tap: .cghidEventTap)
usleep(80_000)
down?.post(tap: .cghidEventTap)
usleep(40_000)
up?.post(tap: .cghidEventTap)
print("OK")
`.trim();

        const child = spawn('/usr/bin/swift', ['-']);
        let stdout = '';
        let stderr = '';

        child.stdout.on('data', (chunk) => { stdout += chunk.toString(); });
        child.stderr.on('data', (chunk) => { stderr += chunk.toString(); });
        child.on('error', reject);
        child.on('close', (code) => {
            if (code === 0) {
                resolve(stdout);
            } else {
                reject(new Error(`swift click exited with ${code}: ${stderr || stdout}`));
            }
        });

        child.stdin.write(swiftSource);
        child.stdin.end();
    });
}

// ---------- macOS Pasteboard helpers ----------

async function setFilesOnPasteboard(filePaths) {
    const existingFiles = filePaths.filter((p) => fs.existsSync(p));
    if (!existingFiles.length) {
        throw new Error('Нет файлов для копирования в clipboard.');
    }

    const albumDir = path.dirname(existingFiles[0]);
    const quotedAlbumDir = albumDir.replace(/\\/g, '\\\\').replace(/"/g, '\\"');

    const appleScript = `
set albumPath to POSIX file "${quotedAlbumDir}" as alias

tell application "Finder"
  activate
  open albumPath
  delay 0.6
  set target of front window to folder albumPath
  set selection to (every item of folder albumPath)
end tell

delay 0.4
tell application "System Events"
  keystroke "c" using command down
end tell

delay 0.2
tell application "Finder"
  try
    close front window
  end try
end tell

return "${existingFiles.length}"
`.trim();

    const { stdout } = await execFileAsync('osascript', ['-e', appleScript]);
    const count = Number(String(stdout || '').trim());
    if (!Number.isFinite(count) || count !== existingFiles.length) {
        throw new Error(`Finder copy failed: expected ${existingFiles.length}, got ${String(stdout || '').trim() || 'n/a'}`);
    }
    return count;
}

function setStringOnPasteboard(text) {
    return new Promise((resolve, reject) => {
        // pbcopy читает кодировку из locale окружения. При запуске из Laravel UI
        // locale может быть не-UTF-8, и тогда кириллица превращается в mojibake
        // вида "–Т–Е...". Принудительно даём UTF-8 locale и отправляем байты
        // в stdin как UTF-8 Buffer.
        const child = spawn('pbcopy', [], {
            env: {
                ...process.env,
                LANG: process.env.LANG || 'en_US.UTF-8',
                LC_CTYPE: process.env.LC_CTYPE || 'en_US.UTF-8',
                LC_ALL: process.env.LC_ALL || 'en_US.UTF-8',
            },
        });
        child.on('error', reject);
        child.on('close', (code) => {
            if (code === 0) resolve();
            else reject(new Error(`pbcopy exited with ${code}`));
        });
        child.stdin.end(Buffer.from(text, 'utf8'));
    });
}

function truncate(value, max) {
    if (value.length <= max) return value;
    return `${value.slice(0, max).trim()}…`;
}
