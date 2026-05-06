import fs from 'node:fs';

import { sleep } from './telegram.mjs';

export function isServerPublishFlow() {
    return String(process.env.WOODSTREAM_PUBLISH_FLOW ?? '').trim().toLowerCase() === 'server';
}

export function getSeleniumBaseUrl() {
    return String(process.env.WOODSTREAM_SELENIUM_URL || 'http://127.0.0.1:4444').replace(/\/+$/u, '');
}

export async function executeSeleniumJsFile(scriptPath, target, options = {}) {
    const script = fs.readFileSync(scriptPath, 'utf8');
    return executeSeleniumJs(script, target, options);
}

export async function executeSeleniumJs(script, target, {
    openUrl = null,
    additionalFragments = [],
    baseUrl = getSeleniumBaseUrl(),
} = {}) {
    const sessionId = await getActiveSessionId(baseUrl);
    if (!sessionId) {
        throw new Error(`Не нашёл активную Selenium/Chrome сессию на ${baseUrl}. Сначала подними wood_browser.`);
    }

    await ensureTab(sessionId, target, {
        openUrl,
        additionalFragments,
        baseUrl,
    });

    const result = await webdriverCall('POST', `/session/${sessionId}/execute/sync`, {
        script: 'return eval(arguments[0]);',
        args: [script],
    }, { baseUrl, timeoutMs: 120_000 });

    return normalizeExecuteResult(result);
}

export async function getActiveSessionId(baseUrl = getSeleniumBaseUrl()) {
    const status = await webdriverCall('GET', '/status', null, { baseUrl, timeoutMs: 15_000 });
    const nodes = status?.value?.nodes ?? [];

    for (const node of nodes) {
        for (const slot of node.slots ?? []) {
            const sessionId = slot?.session?.sessionId;
            if (sessionId) {
                return sessionId;
            }
        }
    }

    return null;
}

export async function ensureTab(sessionId, targetFragment, {
    openUrl = null,
    additionalFragments = [],
    baseUrl = getSeleniumBaseUrl(),
} = {}) {
    const candidateFragments = [targetFragment, ...additionalFragments]
        .map((value) => String(value ?? '').trim())
        .filter(Boolean);

    let match = await findWindowByUrlFragments(sessionId, candidateFragments, baseUrl);

    if (!match && openUrl) {
        const handles = await getWindowHandles(sessionId, baseUrl);
        if (!handles.length) {
            throw new Error('У активной Selenium-сессии нет ни одной вкладки.');
        }

        await switchToWindow(sessionId, handles[0], baseUrl);
        await webdriverCall('POST', `/session/${sessionId}/execute/sync`, {
            script: `window.open(${JSON.stringify(openUrl)}, '_blank'); return true;`,
            args: [],
        }, { baseUrl, timeoutMs: 30_000 });

        await sleep(3500);
        match = await findWindowByUrlFragments(sessionId, candidateFragments, baseUrl);
    }

    if (!match) {
        throw new Error(`Не нашёл вкладку Selenium/Chrome по фрагментам URL: ${candidateFragments.join(', ')}`);
    }

    await switchToWindow(sessionId, match.handle, baseUrl);

    if (openUrl && targetFragment && !String(match.url || '').includes(targetFragment)) {
        await webdriverCall('POST', `/session/${sessionId}/url`, {
            url: openUrl,
        }, { baseUrl, timeoutMs: 60_000 });
        await sleep(3500);
    }

    return match.handle;
}

export async function findWindowByUrlFragments(sessionId, fragments, baseUrl = getSeleniumBaseUrl()) {
    const handles = await getWindowHandles(sessionId, baseUrl);

    for (const handle of handles) {
        await switchToWindow(sessionId, handle, baseUrl);
        const url = await getCurrentUrl(sessionId, baseUrl);

        if (fragments.some((fragment) => String(url || '').includes(fragment))) {
            return { handle, url };
        }
    }

    return null;
}

export async function getWindowHandles(sessionId, baseUrl = getSeleniumBaseUrl()) {
    const response = await webdriverCall('GET', `/session/${sessionId}/window/handles`, null, {
        baseUrl,
        timeoutMs: 20_000,
    });

    return response?.value ?? [];
}

export async function switchToWindow(sessionId, handle, baseUrl = getSeleniumBaseUrl()) {
    await webdriverCall('POST', `/session/${sessionId}/window`, {
        handle,
    }, { baseUrl, timeoutMs: 20_000 });
}

export async function getCurrentUrl(sessionId, baseUrl = getSeleniumBaseUrl()) {
    const response = await webdriverCall('GET', `/session/${sessionId}/url`, null, {
        baseUrl,
        timeoutMs: 20_000,
    });

    return response?.value ?? '';
}

export async function webdriverCall(method, path, body = null, {
    baseUrl = getSeleniumBaseUrl(),
    timeoutMs = 30_000,
} = {}) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);

    try {
        const response = await fetch(`${baseUrl}${path}`, {
            method,
            headers: body ? { 'Content-Type': 'application/json' } : undefined,
            body: body ? JSON.stringify(body) : undefined,
            signal: controller.signal,
        });

        const raw = await response.text();
        let decoded = null;

        try {
            decoded = raw ? JSON.parse(raw) : {};
        } catch (_) {
            decoded = { value: raw };
        }

        if (!response.ok) {
            const errorText = decoded?.value?.message
                || decoded?.message
                || raw
                || `HTTP ${response.status}`;
            throw new Error(errorText);
        }

        return decoded;
    } finally {
        clearTimeout(timer);
    }
}

function normalizeExecuteResult(response) {
    const value = response?.value;
    if (typeof value === 'string') {
        return value;
    }

    return JSON.stringify(value ?? null);
}
