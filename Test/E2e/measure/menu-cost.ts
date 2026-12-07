/**
 * What the storefront menu costs a page, three ways: the module switched off by its setting, on with submenus in the
 * page, and on with submenus loaded when first needed. It prints a table and asserts nothing.
 *
 * Run it from the Magento root with Node 22.18 or later, which runs TypeScript as it is:
 *
 *     node app/code/Hryvinskyi/MegaMenuFrontend/Test/E2e/measure/menu-cost.ts <the default store view's base address>
 *
 * It puts the sample menu of the browser tests in the default store view's header, changes the two settings and
 * gives everything back at the end, as the tests do. The time to first byte is taken with curl from this machine,
 * the rest in the Chrome installed on it, through the Playwright of the `e2e/` workspace. Every figure is the median
 * of seven runs.
 */
import { execFile } from 'node:child_process';
import fs from 'node:fs';
import module from 'node:module';
import os from 'node:os';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import zlib from 'node:zlib';
import type { BrowserContext } from '@hryvinskyi/magento2-e2e';

const RUNS = 7;
const PAGES = [['home page', ''], ['category page', 'men/tops-men/jackets-men.html']] as const;
const MENU_FILES = /\/Hryvinskyi_MegaMenuFrontend\//;

/** The part of Playwright this script launches Chrome with. */
interface Launcher {
    launch(options: { channel: string }): Promise<{
        newContext(options: { ignoreHTTPSErrors: boolean; viewport: { width: number; height: number } }): Promise<BrowserContext>;
        close(): Promise<void>;
    }>;
}

// The package's export is its `test` function, which carries the browser types as properties.
const hasLauncher = (value: unknown): value is { chromium: Launcher } => (typeof value === 'object' || typeof value === 'function') && value !== null
    && 'chromium' in value && typeof value.chromium === 'object' && value.chromium !== null
    && 'launch' in value.chromium && typeof value.chromium.launch === 'function';

const median = (values: readonly number[]): number => {
    const sorted = [...values].sort((a, b) => a - b);

    return sorted[Math.floor(sorted.length / 2)] ?? Number.NaN;
};

/** One request with curl: the seconds to the first byte, the body, and the page cache's answer. */
function curl(address: string): Promise<{ firstByte: number; body: string; cache: string }> {
    const body = path.join(os.tmpdir(), `menu-cost-${String(process.pid)}.html`);

    return new Promise((resolve, reject) => {
        execFile('curl', ['-sk', '-D', '-', '-o', body, '-w', '\n%{time_starttransfer}', address], (error, stdout) => {
            if (error !== null) {
                reject(error);

                return;
            }
            const lines = stdout.trim().split('\n');
            const cache = lines.find(line => /^x-magento-cache-debug:/i.test(line))?.split(':')[1]?.trim() ?? 'none';

            resolve({ firstByte: Number(lines.at(-1)), body: fs.readFileSync(body, 'utf8'), cache });
        });
    });
}

/** The number of links inside the header's menu as the page delivers it: this module's, or the theme's own. */
function menuLinks(html: string): number {
    const start = html.search(/<nav class="(mm[ "&]|navigation)/);
    const end = html.indexOf('</nav>', start);

    return start < 0 || end < 0 ? 0 : (html.slice(start, end).match(/<a\s/g) ?? []).length;
}

interface PageFigures {
    coldFirstByte: number;
    coldFirstByteNoBlocks: number;
    warmFirstByte: number;
    cacheAnswers: string;
    html: number;
    htmlGzipped: number;
    domNodes: number;
    menuLinks: number;
    cls: number;
    lcp: number;
    menuFiles: string;
    menuTransfer: number;
    /** How many of this module's menus the page held in the browser, over the runs. */
    menusInBrowser: string;
}

async function main(): Promise<void> {
    // The browser tests' helpers name each other without a file extension, as their test runner reads them, and the
    // type checker names them by the JavaScript file a build would write: both mean the TypeScript file beside.
    const helpers = pathToFileURL(path.join(path.dirname(process.argv[1] ?? ''), '..')).href;

    module.registerHooks({
        resolve: (specifier, context, nextResolve) => {
            if (!/^\.\.?\//.test(specifier) || !(context.parentURL ?? '').startsWith(helpers)) {
                return nextResolve(specifier, context);
            }
            const extension = path.extname(specifier);

            return nextResolve(extension === '' ? `${specifier}.ts` : specifier.replace(/\.js$/, '.ts'), context);
        },
    });
    const { SampleShop, SETTING } = await import('../sample-shop.js');
    const { runInShop } = await import('../shop-shell.js');
    const root = process.cwd();

    if (!fs.existsSync(path.join(root, 'app', 'etc'))) {
        throw new Error('Run it from the Magento root.');
    }
    const base = process.argv[2];

    if (base === undefined || !/^https?:\/\//.test(base)) {
        throw new Error('Name the default store view\'s base address, such as https://shop.test/');
    }
    const fixtures = path.join(path.dirname(process.argv[1] ?? ''), '..', 'fixtures');
    const playwright: unknown = module.createRequire(path.join(root, 'e2e', 'package.json'))('@playwright/test');

    if (!hasLauncher(playwright)) {
        throw new Error('The e2e workspace has no Playwright: run npm ci in e2e/ first.');
    }
    const shop = new SampleShop(root, fixtures);
    const ways = [
        ['module off', [[SETTING.enabled, '0']]],
        ['submenus in the page', [[SETTING.enabled, '1'], [SETTING.submenus, 'page']]],
        ['submenus when first needed', [[SETTING.enabled, '1'], [SETTING.submenus, 'needed']]],
    ] as const;
    const rows: string[][] = [];
    const browser = await playwright.chromium.launch({ channel: 'chrome' });

    await shop.open();
    try {
        for (const [way, settings] of ways) {
            for (const [name, value] of settings) {
                await shop.setSetting(name, value);
            }
            for (const [pageName, pagePath] of PAGES) {
                const address = new URL(pagePath, base).href;
                const figures = await measurePage(address, root, runInShop, browser);

                rows.push([way, pageName, ...format(figures)]);
                process.stderr.write(`measured: ${way}, ${pageName}\n`);
            }
        }
    } finally {
        await browser.close();
        await shop.close();
    }
    print(rows);
}

async function measurePage(
    address: string,
    root: string,
    runInShop: (magentoRoot: string, script: string) => Promise<string>,
    browser: Awaited<ReturnType<Launcher['launch']>>,
): Promise<PageFigures> {
    const cold: number[] = [];
    const coldNoBlocks: number[] = [];
    const warm: number[] = [];
    const answers = new Set<string>();

    // Cold with the block cache warm: only the page cache is emptied before each request.
    await curl(address);
    for (let run = 0; run < RUNS; run += 1) {
        await runInShop(root, 'bin/magento cache:clean full_page < /dev/null > /dev/null');
        const answer = await curl(address);
        cold.push(answer.firstByte);
        answers.add(`cold ${answer.cache}`);
    }
    for (let run = 0; run < RUNS; run += 1) {
        await runInShop(root, 'bin/magento cache:clean full_page block_html < /dev/null > /dev/null');
        const answer = await curl(address);
        coldNoBlocks.push(answer.firstByte);
    }
    let html = '';
    for (let run = 0; run < RUNS; run += 1) {
        const answer = await curl(address);
        warm.push(answer.firstByte);
        answers.add(`warm ${answer.cache}`);
        html = answer.body;
    }

    const lab: { cls: number[]; lcp: number[]; nodes: number[]; transfer: number[] } = { cls: [], lcp: [], nodes: [], transfer: [] };
    let files = '';
    const printed = new Set<number>();
    for (let run = 0; run < RUNS; run += 1) {
        const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1280, height: 720 } });
        const page = await context.newPage();

        await page.addInitScript(() => {
            const seen = { cls: 0, lcp: 0 };

            Object.defineProperty(window, '__menuCost', { value: seen });
            new PerformanceObserver(list => {
                for (const entry of list.getEntries()) {
                    if (Reflect.get(entry, 'hadRecentInput') !== true) {
                        seen.cls += Number(Reflect.get(entry, 'value'));
                    }
                }
            }).observe({ type: 'layout-shift', buffered: true });
            new PerformanceObserver(list => {
                for (const entry of list.getEntries()) {
                    seen.lcp = entry.startTime;
                }
            }).observe({ type: 'largest-contentful-paint', buffered: true });
        });
        const response = await page.goto(address, { waitUntil: 'load' });
        answers.add(`browser ${response?.headers()['x-magento-cache-debug'] ?? 'none'}`);
        await page.waitForTimeout(3_000);
        const measured = await page.evaluate((pattern: string) => {
            const seen: unknown = Reflect.get(window, '__menuCost');
            const menuFiles = performance.getEntriesByType('resource')
                .filter(entry => new RegExp(pattern).test(entry.name))
                .map(entry => ({
                    file: entry.name.replace(/^.*\/Hryvinskyi_MegaMenuFrontend\//, ''),
                    transfer: Reflect.get(entry, 'transferSize'),
                    body: Reflect.get(entry, 'encodedBodySize'),
                }));

            return { seen, nodes: document.getElementsByTagName('*').length, menus: document.querySelectorAll('nav.mm').length, menuFiles };
        }, MENU_FILES.source);
        const seen = measured.seen;

        if (typeof seen === 'object' && seen !== null && 'cls' in seen && 'lcp' in seen) {
            lab.cls.push(Number(seen.cls));
            lab.lcp.push(Number(seen.lcp));
        }
        lab.nodes.push(measured.nodes);
        printed.add(measured.menus);
        lab.transfer.push(measured.menuFiles.reduce((sum, file) => sum + Number(file.transfer), 0));
        files = measured.menuFiles.map(file => `${file.file} ${String(file.body)}`).join('; ');
        await context.close();
    }

    return {
        coldFirstByte: median(cold),
        coldFirstByteNoBlocks: median(coldNoBlocks),
        warmFirstByte: median(warm),
        cacheAnswers: [...answers].join(', '),
        html: Buffer.byteLength(html),
        htmlGzipped: zlib.gzipSync(html, { level: 6 }).length,
        domNodes: median(lab.nodes),
        menuLinks: menuLinks(html),
        cls: median(lab.cls),
        lcp: median(lab.lcp),
        menuFiles: files,
        menuTransfer: median(lab.transfer),
        menusInBrowser: [...printed].join(' or '),
    };
}

function format(figures: PageFigures): string[] {
    const ms = (seconds: number): string => `${String(Math.round(seconds * 1000))} ms`;
    const kb = (bytes: number): string => `${(bytes / 1024).toFixed(1)} KB`;

    return [
        ms(figures.coldFirstByte),
        ms(figures.coldFirstByteNoBlocks),
        ms(figures.warmFirstByte),
        kb(figures.html),
        kb(figures.htmlGzipped),
        String(figures.domNodes),
        String(figures.menuLinks),
        figures.cls.toFixed(4),
        `${String(Math.round(figures.lcp))} ms`,
        kb(figures.menuTransfer),
        figures.menuFiles === '' ? 'none' : figures.menuFiles,
        figures.menusInBrowser,
        figures.cacheAnswers,
    ];
}

function print(rows: readonly string[][]): void {
    const head = ['way', 'page', 'TTFB cold', 'TTFB cold, no block cache', 'TTFB warm', 'HTML', 'HTML gzip', 'DOM nodes',
        'links in menu', 'CLS', 'LCP', 'menu files transferred', 'menu files (encoded bytes)', 'menus in the browser', 'page cache'];

    process.stdout.write(`| ${head.join(' | ')} |\n`);
    process.stdout.write(`|${head.map(() => '---').join('|')}|\n`);
    for (const row of rows) {
        process.stdout.write(`| ${row.join(' | ')} |\n`);
    }
}

main().catch((error: unknown) => {
    console.error(error);
    process.exitCode = 1;
});
