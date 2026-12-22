import path from 'node:path';
import { expect, READONLY_TAG, test } from '@hryvinskyi/magento2-e2e';
import type { Page } from '@hryvinskyi/magento2-e2e';

const assets = path.resolve(__dirname, '../../view/frontend/web');
const bar = 'a'.repeat(40);
const panel = 'b'.repeat(40);
const child = '<a data-mm-link="boots" href="#boots">Boots</a>';
const narrow = { width: 390, height: 844 };

async function render(page: Page, options: { scripted: boolean; delayed?: boolean; guarded?: boolean }) {
    const visits: unknown[] = [];
    const collector = {
        menu: 4, store: 2, bar, url: '/visits',
        guards: options.guarded ? [{ api: 'statistics', category: 'analytics' }] : [],
    };
    await page.setViewportSize(narrow);
    await page.route('https://menu.example/**', async route => {
        if (route.request().url().endsWith('/visits')) {
            visits.push(route.request().postDataJSON());
            await route.fulfill({ status: 204 });
            return;
        }
        await route.fulfill({ contentType: 'text/html', body: `<!doctype html>
            <nav class="mm mm--bar mm--bar-m" data-mm="store" data-mm-trigger="click"
                 data-mm-mobile="drill" data-mm-click='${JSON.stringify(collector)}'>
                <script type="application/json" data-mm-config>{"barFrom":768}</script>
                <button class="mm__burger" aria-controls="bar" aria-expanded="false">
                    <span class="mm__sr">Menu</span>
                </button>
                ${options.scripted ? '' : '<details class="mm__open"><summary>Menu</summary></details>'}
                <div class="mm__top">
                    <span class="mm__top-title">Menu</span>
                    <button class="mm__close"><span class="mm__sr">Close the menu</span></button>
                </div>
                <ul id="bar" class="mm__bar">
                    <li class="mm__item" data-mm-key="gear">
                        <button class="mm__link mm__link--toggle" aria-controls="gear" aria-expanded="false">Gear</button>
                        <div class="mm__panel" id="gear" data-mm-panel>
                            <div data-mm-panel-hash="${panel}">${options.delayed ? '' : child}</div>
                        </div>
                    </li>
                    <li class="mm__item" data-mm-key="help"><a class="mm__link" data-mm-link="help" href="#help">Help</a></li>
                </ul>
            </nav>
            <main style="height: 3000px">The page</main>` });
    });
    await page.goto('https://menu.example/');
    for (const file of ['critical-m.css', 'menu.css']) {
        await page.addStyleTag({ path: path.join(assets, 'css/standard', file) });
    }
    if (options.scripted) {
        await page.addScriptTag({ path: path.join(assets, 'js/core.js') });
        await page.addScriptTag({ content: 'window.hryvinskyiMegaMenu.start(document.querySelector("nav"))' });
        await expect(page.locator('nav[data-mm-ready]')).toBeVisible();
    }
    return visits;
}

test.describe('A menu with its own drawer', { tag: READONLY_TAG }, () => {
    test('the menu button draws a mark and opens a dialog that covers the page, which stands still', async ({ page }) => {
        await render(page, { scripted: true });
        const toggle = page.getByRole('button', { name: 'Menu', exact: true });
        const mark = await toggle.evaluate(el => {
            const style = getComputedStyle(el, '::before');
            return { display: style.display, width: parseFloat(style.width) };
        });
        expect(mark.display).not.toBe('inline');
        expect(mark.width).toBeGreaterThan(0);

        await toggle.click();

        const dialog = page.getByRole('dialog');
        await expect(dialog.getByRole('link', { name: 'Help' })).toBeVisible();
        await expect.poll(() => dialog.boundingBox()).toEqual({ x: 0, y: 0, ...narrow });
        await page.mouse.wheel(0, 600);
        expect(await page.evaluate(() => window.scrollY)).toBe(0);
    });

    test('the focus stays inside the open drawer, from its close button round to it again', async ({ page }) => {
        await render(page, { scripted: true });
        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        const close = page.getByRole('button', { name: 'Close the menu' });

        await expect(close).toBeFocused();
        await page.keyboard.press('Shift+Tab');
        await expect(page.getByRole('link', { name: 'Help' })).toBeFocused();
        await page.keyboard.press('Tab');
        await expect(close).toBeFocused();
    });

    test('closing with Escape and with the close button hides the bar and gives the focus back', async ({ page }) => {
        await render(page, { scripted: true });
        const toggle = page.getByRole('button', { name: 'Menu', exact: true });
        const shut = page.getByRole('button', { name: 'Close the menu' });
        for (const close of [() => page.keyboard.press('Escape'), () => shut.click()]) {
            await toggle.click();
            await expect(page.locator('#bar')).toBeVisible();
            await close();
            await expect(toggle).toBeFocused();
            await expect(page.locator('#bar')).toBeHidden();
        }
    });

    test('without the script a keyboard can still reach a link under an item', async ({ page }) => {
        await render(page, { scripted: false });
        await expect(page.locator('#bar')).toBeHidden();
        await page.keyboard.press('Tab');
        await page.keyboard.press('Enter');
        await expect(page.locator('#gear')).toBeVisible();
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        await expect(page.getByRole('link', { name: 'Boots' })).toBeFocused();
    });

    test('visiting a link inserted after startup counts one phone click and no control clicks', async ({ page }) => {
        const visits = await render(page, { scripted: true, delayed: true });
        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        await page.getByRole('button', { name: 'Gear' }).click();
        await page.locator('[data-mm-panel-hash]').evaluate((node, link) => node.insertAdjacentHTML('beforeend', link), child);
        await page.getByRole('link', { name: 'Boots' }).click();
        await expect(page).toHaveURL(/#boots$/);
        await expect.poll(() => visits).toEqual([{ menu: 4, store: 2, bar, panel, top: 'gear', link: 'boots', phone: true }]);
    });

    test('analytics consent governs clicks without interfering with navigation', async ({ page }) => {
        const visits = await render(page, { scripted: true, guarded: true });
        await page.setViewportSize({ width: 1280, height: 800 });
        const link = page.getByRole('link', { name: 'Help' });
        await link.click();
        await expect(page).toHaveURL(/#help$/);
        await page.evaluate(() => {
            Object.assign(window, { statistics: { allows: (category: string) => category === 'analytics' } });
        });
        await link.click();
        await expect.poll(() => visits).toEqual([{ menu: 4, store: 2, bar, panel: null, top: 'help', link: 'help', phone: false }]);
    });
});
