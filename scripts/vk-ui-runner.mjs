#!/usr/bin/env node

import { spawn, execFile } from 'node:child_process';
import process from 'node:process';

const host = process.env.VK_UI_HOST || '127.0.0.1';
const port = process.env.VK_UI_PORT || '8011';
const targetUrl = `http://${host}:${port}/local-vk-publisher`;

const child = spawn('php', ['artisan', 'serve', `--host=${host}`, `--port=${port}`], {
    stdio: ['inherit', 'pipe', 'pipe'],
    env: process.env,
});

let opened = false;

child.stdout.on('data', (chunk) => {
    const text = chunk.toString();
    process.stdout.write(text);

    if (!opened && text.includes('Server running on')) {
        opened = true;
        console.log(`\nОткрываю локальную панель: ${targetUrl}\n`);
        openBrowser(targetUrl);
    }
});

child.stderr.on('data', (chunk) => {
    process.stderr.write(chunk.toString());
});

child.on('exit', (code, signal) => {
    if (signal) {
        process.exit(0);
    }
    process.exit(code ?? 0);
});

process.on('SIGINT', () => {
    child.kill('SIGINT');
});

process.on('SIGTERM', () => {
    child.kill('SIGTERM');
});

function openBrowser(url) {
    const opener = process.platform === 'darwin'
        ? ['open', [url]]
        : process.platform === 'win32'
            ? ['cmd', ['/c', 'start', '', url]]
            : ['xdg-open', [url]];

    execFile(opener[0], opener[1], () => {});
}
