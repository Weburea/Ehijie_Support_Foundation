// A tiny driver for headless Chrome over the DevTools protocol, using only what
// Node 22+ has built in (fetch and WebSocket). No npm packages are needed.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Start Chrome and return helpers for one tab.
 *
 * @param {{ chrome?: string, width?: number, height?: number, mobile?: boolean }} options
 */
export async function launch(options = {}) {
    const chrome = options.chrome || process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    const port = 9300 + Math.floor(Math.random() * 600);
    const proc = spawn(chrome, [
        '--headless=new',
        `--remote-debugging-port=${port}`,
        '--disable-gpu',
        '--hide-scrollbars',
        '--no-first-run',
        `--user-data-dir=${mkdtempSync(join(tmpdir(), 'site-check-'))}`,
        'about:blank',
    ], { stdio: 'ignore' });

    let target;
    for (let i = 0; i < 60 && !target; i++) {
        try {
            target = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((t) => t.type === 'page');
        } catch {
            await sleep(200);
        }
    }
    if (!target) {
        proc.kill();
        throw new Error('Chrome did not start. Set CHROME_PATH to chrome.exe.');
    }

    const ws = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve) => ws.addEventListener('open', resolve));

    let id = 0;
    const pending = new Map();
    const listeners = [];
    ws.addEventListener('message', (message) => {
        const data = JSON.parse(message.data);
        if (data.id && pending.has(data.id)) {
            pending.get(data.id)(data);
            pending.delete(data.id);
        } else if (data.method) {
            listeners.forEach((listener) => listener(data.method, data.params));
        }
    });

    const send = (method, params = {}) => new Promise((resolve) => {
        const n = ++id;
        pending.set(n, resolve);
        ws.send(JSON.stringify({ id: n, method, params }));
    });

    // Errors the page throws or logs, collected until read.
    const errors = [];
    listeners.push((method, params) => {
        if (method === 'Runtime.exceptionThrown') {
            errors.push(params.exceptionDetails.exception?.description || params.exceptionDetails.text);
        } else if (method === 'Log.entryAdded' && params.entry.level === 'error' && !/favicon/.test(params.entry.url || '')) {
            errors.push(`${params.entry.text} ${params.entry.url || ''}`.trim());
        }
    });

    await send('Page.enable');
    await send('Runtime.enable');
    await send('Log.enable');
    await send('DOM.enable');

    const page = {
        send,
        errors,

        async size(width, height, mobile = false) {
            await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
        },

        /** Run JavaScript in the page and return its (JSON-able) result. */
        async run(expression) {
            const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
            if (result.result?.exceptionDetails) {
                throw new Error(`In page: ${result.result.exceptionDetails.exception?.description || result.result.exceptionDetails.text}`);
            }

            return result.result?.result?.value;
        },

        /** Open an address and wait for it to settle. */
        async goto(url, wait = 1200) {
            await send('Page.navigate', { url });
            await page.waitForLoad();
            await sleep(wait);
        },

        async waitForLoad(timeout = 15000) {
            const start = Date.now();
            await sleep(150);
            while (Date.now() - start < timeout) {
                if ((await page.run('document.readyState').catch(() => '')) === 'complete') {
                    return;
                }
                await sleep(150);
            }
        },

        /** Click something, then wait for the page that follows. */
        async clickAndWait(selector, wait = 1200) {
            const before = await page.run('location.href + "|" + performance.timeOrigin');
            await page.run(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); if (!el) throw new Error('Not found: ' + ${JSON.stringify(selector)}); el.click(); })()`);
            const start = Date.now();
            while (Date.now() - start < 15000) {
                await sleep(200);
                const now = await page.run('location.href + "|" + performance.timeOrigin').catch(() => null);
                if (now && now !== before) {
                    break;
                }
            }
            await page.waitForLoad();
            await sleep(wait);
        },

        /** Attach local files to a file input. */
        async setFiles(selector, files) {
            const { root } = (await send('DOM.getDocument', { depth: 1 })).result;
            const { nodeId } = (await send('DOM.querySelector', { nodeId: root.nodeId, selector })).result;
            if (!nodeId) {
                throw new Error('Not found: ' + selector);
            }
            await send('DOM.setFileInputFiles', { nodeId, files });
        },

        async shot(file, fullPage = false) {
            let restore = null;
            if (fullPage) {
                const metrics = await page.run('({ w: innerWidth, h: innerHeight, full: Math.min(document.documentElement.scrollHeight, 6000), mobile: matchMedia("(pointer: coarse)").matches })');
                restore = metrics;
                await page.size(metrics.w, metrics.full, metrics.mobile);
                await sleep(500);
            }
            const result = await send('Page.captureScreenshot', { format: 'jpeg', quality: 70 });
            writeFileSync(file, Buffer.from(result.result.data, 'base64'));
            if (restore) {
                await page.size(restore.w, restore.h, restore.mobile);
            }
        },

        async close() {
            ws.close();
            proc.kill();
        },
    };

    await page.size(options.width || 1440, options.height || 900, options.mobile || false);

    return page;
}
