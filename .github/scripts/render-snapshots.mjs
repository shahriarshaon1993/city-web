// SEO-REN-02: renders public pages to HTML with the SSR bundle and uploads them to the site.
//
// Runs in GitHub Actions (.github/workflows/snapshots.yml) after `npm run build:ssr` and with the SSR
// server (`node bootstrap/ssr/app.js`) listening on SSR_URL. For every address it
//   1. asks the site for the Inertia page object (GET with X-Inertia headers and X-Snapshot-Token),
//   2. posts that page object, unchanged, to the SSR server and receives { head, body },
//   3. uploads address + page object (as the exact JSON text) + body to POST /internal/snapshots,
//      signed with HMAC-SHA256 over "{timestamp}.{request body}" (SEO-REN-05).
// The site computes the props hash itself from the page object, so nothing here has to match PHP's
// JSON encoding. It can also be run by hand against a local copy:
//   SITE_URL=http://127.0.0.1:8000 SNAPSHOT_HMAC_SECRET=… SNAPSHOT_TOKEN=… node .github/scripts/render-snapshots.mjs
//
// Environment: SITE_URL, SNAPSHOT_HMAC_SECRET, SNAPSHOT_TOKEN (required); SSR_URL (default
// http://127.0.0.1:13714); URLS (paths separated by new lines or a JSON array; empty = every address
// in the sitemaps); CONCURRENCY (default 8).

import { createHmac } from 'node:crypto';

const SITE_URL = (process.env.SITE_URL ?? '').replace(/\/+$/, '');
const SECRET = process.env.SNAPSHOT_HMAC_SECRET ?? '';
const TOKEN = process.env.SNAPSHOT_TOKEN ?? '';
const SSR_URL = (process.env.SSR_URL ?? 'http://127.0.0.1:13714').replace(
    /\/+$/,
    '',
);
const CONCURRENCY = Math.max(1, Number(process.env.CONCURRENCY ?? 8));

// The upload endpoint allows 120 requests a minute per address (SEO-REN-05): stay below it.
const UPLOAD_SPACING_MS = 550;
const REQUEST_TIMEOUT_MS = 30_000;
const USER_AGENT = 'GemconSnapshotRenderer/1.0';

if (!SITE_URL || !SECRET || !TOKEN) {
    console.error(
        'SITE_URL, SNAPSHOT_HMAC_SECRET and SNAPSHOT_TOKEN must all be set.',
    );
    process.exit(2);
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function request(url, options = {}) {
    return fetch(url, {
        redirect: 'manual',
        signal: AbortSignal.timeout(REQUEST_TIMEOUT_MS),
        ...options,
        headers: {
            'User-Agent': USER_AGENT,
            'X-Snapshot-Token': TOKEN,
            ...options.headers,
        },
    });
}

/** Paths from the URLS variable: a JSON array, or one path per line. Full URLs are reduced to path + query. */
function listFromEnvironment() {
    const raw = (process.env.URLS ?? '').trim();

    if (raw === '' || raw === 'null') {
        return [];
    }

    let items;

    try {
        const parsed = JSON.parse(raw);
        items = Array.isArray(parsed) ? parsed : [];
    } catch {
        items = raw.split(/\r?\n/);
    }

    return items.map(toPath).filter((path) => path !== null);
}

function toPath(value) {
    const text = String(value).trim();

    if (text === '') {
        return null;
    }

    try {
        const url = new URL(text, SITE_URL);

        return url.pathname + url.search;
    } catch {
        return null;
    }
}

/** Every address listed in the sitemap index and the files it names (SEO-REN-04 (b)). */
async function listFromSitemaps() {
    const locations = async (url) => {
        const response = await request(url);

        if (!response.ok) {
            throw new Error(`${url} answered ${response.status}`);
        }

        const xml = await response.text();

        return [...xml.matchAll(/<loc>\s*([^<]+?)\s*<\/loc>/g)].map(
            (match) => match[1].replaceAll('&amp;', '&'),
        );
    };

    const files = await locations(`${SITE_URL}/sitemap.xml`);
    const paths = new Set();

    for (const file of files) {
        // The index names files by their public address; read them from SITE_URL (a staging copy has another host).
        const local = new URL(file);

        for (const address of await locations(SITE_URL + local.pathname)) {
            const path = toPath(address);

            if (path !== null) {
                paths.add(path);
            }
        }
    }

    return [...paths];
}

/** The asset version the site is on now: every page object carries it, and a request with another one gets a 409. */
async function currentVersion() {
    const response = await request(`${SITE_URL}/`, {
        headers: { Accept: 'text/html' },
    });
    const html = await response.text();
    const match = html.match(
        /<script data-page="app" type="application\/json">(.*?)<\/script>/s,
    );

    if (!match) {
        throw new Error(
            `The home page (${response.status}) has no page object; is the site up?`,
        );
    }

    return JSON.parse(match[1]).version;
}

let version = '';
let nextUpload = 0;

/** One upload at a time starts every UPLOAD_SPACING_MS. */
async function waitForUploadSlot() {
    const now = Date.now();
    const start = Math.max(now, nextUpload);

    nextUpload = start + UPLOAD_SPACING_MS;

    if (start > now) {
        await sleep(start - now);
    }
}

async function fetchPage(path) {
    for (let attempt = 0; attempt < 2; attempt++) {
        const response = await request(SITE_URL + path, {
            headers: {
                Accept: 'text/html, application/xhtml+xml',
                'X-Inertia': 'true',
                'X-Inertia-Version': version,
            },
        });

        if (response.status === 409 && attempt === 0) {
            // A deploy changed the version while we were running.
            version = await currentVersion();

            continue;
        }

        if (response.status !== 200) {
            return { skipped: `status ${response.status}` };
        }

        return { text: await response.text() };
    }

    return { skipped: 'version changed twice' };
}

async function render(pageText) {
    const response = await request(`${SSR_URL}/render`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: pageText,
    });
    const text = await response.text();

    if (!response.ok) {
        let detail = text.slice(0, 300);

        try {
            const error = JSON.parse(text);
            detail = `${error.type ?? 'error'}: ${error.error ?? ''} ${error.sourceLocation ?? ''}`;
        } catch {
            // Not JSON: keep the text.
        }

        throw new Error(`render failed (${response.status}) ${detail}`);
    }

    return JSON.parse(text).body;
}

async function upload(path, pageText, body) {
    const payload = JSON.stringify({
        url: JSON.parse(pageText).url ?? path,
        page: pageText,
        body,
    });

    for (let attempt = 0; attempt < 4; attempt++) {
        await waitForUploadSlot();

        const timestamp = String(Math.floor(Date.now() / 1000));
        const signature = createHmac('sha256', SECRET)
            .update(`${timestamp}.${payload}`)
            .digest('hex');
        const response = await request(`${SITE_URL}/internal/snapshots`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Snapshot-Timestamp': timestamp,
                'X-Snapshot-Signature': signature,
            },
            body: payload,
        });

        if (response.status === 204) {
            return;
        }

        if (response.status === 429) {
            const wait = Number(response.headers.get('Retry-After') ?? 10);

            await sleep(Math.min(Math.max(wait, 1), 60) * 1000);

            continue;
        }

        if (response.status === 401) {
            throw Object.assign(
                new Error(
                    'The site refused the signature (401). Check SNAPSHOT_HMAC_SECRET.',
                ),
                { fatal: true },
            );
        }

        throw new Error(
            `upload refused (${response.status}) ${(await response.text()).slice(0, 300)}`,
        );
    }

    throw new Error('upload kept hitting the rate limit');
}

const started = Date.now();
const paths = listFromEnvironment();
const targets = paths.length > 0 ? paths : await listFromSitemaps();

if (targets.length === 0) {
    console.log('Nothing to render.');
    process.exit(0);
}

version = await currentVersion();
console.log(
    `Rendering ${targets.length} page(s) from ${SITE_URL} (asset version ${version}, concurrency ${CONCURRENCY}).`,
);

const results = { rendered: 0, skipped: [], failed: [] };
let fatal = null;
let cursor = 0;

/** One address: fetch, render, upload. A timeout or a 5xx on a busy site is tried again (twice) before it counts as failed. */
async function renderOne(path) {
    let failure = null;

    for (let attempt = 0; attempt < 3; attempt++) {
        try {
            const page = await fetchPage(path);

            if (page.skipped) {
                return { skipped: page.skipped };
            }

            const body = await render(page.text);

            await upload(path, page.text, body);

            return { rendered: true };
        } catch (error) {
            if (error.fatal) {
                throw error;
            }

            failure = error;

            await sleep(2000 * (attempt + 1));
        }
    }

    throw failure;
}

async function worker() {
    while (fatal === null) {
        const path = targets[cursor++];

        if (path === undefined) {
            return;
        }

        try {
            const result = await renderOne(path);

            if (result.skipped) {
                results.skipped.push(`${path} (${result.skipped})`);
            } else {
                results.rendered++;
            }
        } catch (error) {
            if (error.fatal) {
                fatal = error;

                return;
            }

            results.failed.push(`${path}: ${error.message}`);
        }
    }
}

await Promise.all(Array.from({ length: CONCURRENCY }, worker));

const seconds = Math.round((Date.now() - started) / 1000);

console.log(
    `Done in ${seconds}s: ${results.rendered} rendered, ${results.skipped.length} skipped, ${results.failed.length} failed.`,
);

for (const line of results.skipped) {
    console.log(`  skipped  ${line}`);
}

for (const line of results.failed) {
    console.log(`  FAILED   ${line}`);
}

if (fatal !== null) {
    console.error(fatal.message);
    process.exit(1);
}

process.exit(results.failed.length > 0 ? 1 : 0);
