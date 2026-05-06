#!/usr/bin/env node
import { createWriteStream } from 'node:fs';
import { mkdir, writeFile } from 'node:fs/promises';
import { basename, extname, join } from 'node:path';
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';

const DEFAULT_SAMPLE_URLS = [
  'https://woodstream.online/images/uploads/69f601ad8843b_1777729965_product.jpg',
  'https://woodstream.online/images/uploads/69f1f8382258e_1777465400_product.jpg',
  'https://woodstream.online/images/uploads/69e09231ad376_1776325169_product.jpg',
  'https://woodstream.online/images/uploads/69df9c4dc1256_1776262221_product.jpg',
  'https://woodstream.online/images/uploads/69df9bf3505b9_1776262131_product.jpg',
];

const PICWISH_ENDPOINT = 'https://techhk.aoscdn.com/api/tasks/visual/external/watermark-remove';
const YESAI_ENDPOINT = 'https://api.yesai.su/v2/qwen/generations';

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function argValue(name, fallback = null) {
  const prefix = `--${name}=`;
  const hit = process.argv.find((arg) => arg.startsWith(prefix));
  return hit ? hit.slice(prefix.length) : fallback;
}

function providerName() {
  const value = process.argv[2];
  if (!value || value.startsWith('--')) {
    return null;
  }
  return value;
}

function readUrls() {
  const urls = process.argv
    .slice(3)
    .filter((arg) => !arg.startsWith('--') && /^https?:\/\//i.test(arg));

  return urls.length > 0 ? urls : DEFAULT_SAMPLE_URLS;
}

function mustGetEnv(name) {
  const value = process.env[name];
  if (!value) {
    throw new Error(`Missing ${name}. Export it before running this script.`);
  }
  return value;
}

async function readJson(response) {
  const text = await response.text();
  try {
    return JSON.parse(text);
  } catch {
    throw new Error(`Non-JSON response (${response.status}): ${text.slice(0, 500)}`);
  }
}

async function downloadFile(url, destination) {
  const response = await fetch(url);
  if (!response.ok || !response.body) {
    throw new Error(`Failed to download ${url}: HTTP ${response.status}`);
  }
  await pipeline(Readable.fromWeb(response.body), createWriteStream(destination));
}

function extensionFromUrl(url) {
  const ext = extname(new URL(url).pathname);
  return ext || '.jpg';
}

function extractYesAiTaskId(json) {
  return json?.results?.generation_data?.id
    ?? json?.results?.generations_data?.data?.[0]?.id
    ?? json?.results?.id
    ?? json?.id
    ?? json?.data?.id
    ?? json?.task_id;
}

function extractYesAiResultUrl(json) {
  const rows = json?.results?.generations_data?.data;
  if (Array.isArray(rows)) {
    const completed = rows.find((row) => row.status === 2 && row.result_url);
    if (completed) {
      return completed.result_url;
    }
  }

  return json?.results?.generation_data?.result_url
    ?? json?.results?.result_url
    ?? json?.result_url
    ?? null;
}

async function runPicWish(imageUrl) {
  const apiKey = mustGetEnv('PICWISH_API_KEY');
  const form = new FormData();
  form.set('sync', '0');
  form.set('url', imageUrl);

  const createResponse = await fetch(PICWISH_ENDPOINT, {
    method: 'POST',
    headers: { 'X-API-KEY': apiKey },
    body: form,
  });
  const createJson = await readJson(createResponse);

  const taskId = createJson?.data?.task_id;
  if (!taskId) {
    throw new Error(`PicWish did not return task_id: ${JSON.stringify(createJson)}`);
  }

  for (let attempt = 1; attempt <= 30; attempt += 1) {
    if (attempt > 1) {
      await sleep(1000);
    }

    const pollResponse = await fetch(`${PICWISH_ENDPOINT}/${taskId}`, {
      headers: { 'X-API-KEY': apiKey },
    });
    const pollJson = await readJson(pollResponse);
    const state = pollJson?.data?.state;
    if (state === 1 && pollJson?.data?.file) {
      return {
        taskId,
        outputUrl: pollJson.data.file,
        raw: pollJson,
      };
    }
    if (typeof state === 'number' && state < 0) {
      throw new Error(`PicWish task failed: ${JSON.stringify(pollJson)}`);
    }
  }

  throw new Error(`PicWish task timed out: ${taskId}`);
}

async function runYesAi(imageUrl) {
  const token = mustGetEnv('YESAI_API_TOKEN');
  const createResponse = await fetch(YESAI_ENDPOINT, {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${token}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      type: 101,
      checkpoint_id: 2,
      sampler_id: 1,
      steps: 20,
      cfg: 2.5,
      denoise: 1,
      references_urls: [imageUrl],
    }),
  });
  const createJson = await readJson(createResponse);
  const taskId = extractYesAiTaskId(createJson);
  if (!taskId) {
    throw new Error(`YesAI did not return task id: ${JSON.stringify(createJson)}`);
  }

  await sleep(20000);
  for (let attempt = 1; attempt <= 24; attempt += 1) {
    if (attempt > 1) {
      await sleep(5000);
    }

    const pollResponse = await fetch(`${YESAI_ENDPOINT}/${taskId}/batch`, {
      method: 'GET',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
      },
    });
    const pollJson = await readJson(pollResponse);
    const outputUrl = extractYesAiResultUrl(pollJson);
    if (outputUrl) {
      return {
        taskId,
        outputUrl,
        raw: pollJson,
      };
    }
  }

  throw new Error(`YesAI task timed out: ${taskId}`);
}

async function runMonica() {
  throw new Error(
    'Monica public API docs currently expose image upscale/remove-background, not watermark removal. Use Monica UI manually unless they provide a watermark API endpoint/key.'
  );
}

async function runProvider(provider, imageUrl) {
  if (provider === 'picwish') {
    return runPicWish(imageUrl);
  }
  if (provider === 'yesai') {
    return runYesAi(imageUrl);
  }
  if (provider === 'monica') {
    return runMonica(imageUrl);
  }
  throw new Error(`Unknown provider: ${provider}. Use picwish, yesai, or monica.`);
}

function htmlEscape(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

async function main() {
  const provider = providerName();
  if (!provider) {
    console.error('Usage: node scripts/test-watermark-removal-apis.mjs <picwish|yesai|monica> [--limit=5] [image_url ...]');
    process.exit(2);
  }

  const limit = Number(argValue('limit', '5'));
  const urls = readUrls().slice(0, limit);
  const timestamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\..+/, '').replace('T', '_');
  const outDir = join(process.cwd(), 'storage', 'app', 'watermark-api-tests', `${timestamp}_${provider}`);
  await mkdir(outDir, { recursive: true });

  const results = [];
  for (const [index, imageUrl] of urls.entries()) {
    const label = String(index + 1).padStart(2, '0');
    console.log(`[${provider}] ${label}/${urls.length}: ${imageUrl}`);
    try {
      const result = await runProvider(provider, imageUrl);
      const ext = extensionFromUrl(result.outputUrl);
      const outputPath = join(outDir, `${label}_${basename(new URL(imageUrl).pathname, extname(new URL(imageUrl).pathname))}${ext}`);
      await downloadFile(result.outputUrl, outputPath);
      results.push({
        ok: true,
        inputUrl: imageUrl,
        outputUrl: result.outputUrl,
        outputPath,
        taskId: result.taskId,
      });
      console.log(`  ok -> ${outputPath}`);
    } catch (error) {
      results.push({
        ok: false,
        inputUrl: imageUrl,
        error: error.message,
      });
      console.error(`  failed: ${error.message}`);
    }
  }

  const manifestPath = join(outDir, 'manifest.json');
  await writeFile(manifestPath, JSON.stringify({ provider, created_at: new Date().toISOString(), results }, null, 2));

  const galleryPath = join(outDir, 'index.html');
  const cards = results.map((result) => {
    const after = result.ok
      ? `<img src="${htmlEscape(result.outputPath)}" alt="after">`
      : `<pre>${htmlEscape(result.error)}</pre>`;
    return `<section>
      <h2>${htmlEscape(result.taskId ?? 'failed')}</h2>
      <div class="grid">
        <div><h3>Before</h3><img src="${htmlEscape(result.inputUrl)}" alt="before"></div>
        <div><h3>After</h3>${after}</div>
      </div>
    </section>`;
  }).join('\n');

  await writeFile(galleryPath, `<!doctype html>
<meta charset="utf-8">
<title>${htmlEscape(provider)} watermark test</title>
<style>
body { font-family: system-ui, sans-serif; margin: 24px; }
section { border-top: 1px solid #ddd; padding: 20px 0; }
.grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
img { max-width: 100%; height: auto; border: 1px solid #ddd; background: #f6f6f6; }
pre { white-space: pre-wrap; color: #b00020; }
</style>
<h1>${htmlEscape(provider)} watermark test</h1>
${cards}
`);

  console.log(`Manifest: ${manifestPath}`);
  console.log(`Gallery: ${galleryPath}`);
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
