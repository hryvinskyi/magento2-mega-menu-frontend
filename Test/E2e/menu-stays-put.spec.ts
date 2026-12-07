import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { HeldResponses, LINKED_CATEGORY, MENU_SCRIPT, MENU_STYLESHEET, shiftsOfMenuOrContent } from './menu-page';
import { onTheSampleShop, test } from './menu-test';

onTheSampleShop();

/**
 * The page's main content, below the header. The home page is used: a category page's own filters fold up when the
 * theme's script starts, which moves them whatever the menu does.
 */
const CONTENT = '#maincontent';

/** The home page's main heading, the first element of the main content. */
const HEADING = 'h1.page-title';

test(
    'on a wide screen, starting the menu\'s script moves neither the menu nor anything below the header',
    { tag: MUTATING_TAG },
    async ({ menu, page }) => {
        await menu.recordLayoutShifts();
        const script = await HeldResponses.of(page, MENU_SCRIPT);

        // The page's load event waits for the scripts it asked for, the held one too.
        await menu.openWithoutWaiting('');
        await expect(page.locator(CONTENT)).toBeVisible();
        await expect.poll(() => script.requests, 'the page asks for the menu\'s script').toBeGreaterThan(0);
        await expect(menu.nav(), 'the script is held back, so it has not started').not.toHaveAttribute('data-mm-ready');
        const before = {
            content: await menu.position(page.locator(CONTENT)),
            heading: await menu.box(page.locator(HEADING)),
            bar: await menu.box(menu.nav().locator('.mm__bar')),
        };

        script.letGo();
        await menu.expectStarted();
        await menu.settle();

        expect(await menu.position(page.locator(CONTENT)), 'the main content stays where it was before the script started')
            .toEqual(before.content);
        expect(await menu.box(page.locator(HEADING)), 'and so does its heading').toEqual(before.heading);
        expect(await menu.box(menu.nav().locator('.mm__bar')), 'the bar keeps its place and size').toEqual(before.bar);
        expect(shiftsOfMenuOrContent(await menu.layoutShifts()), 'no layout shift moved the menu or the main content').toEqual([]);
    },
);

test(
    'the page is painted before the menu\'s full stylesheet arrives, and the bar keeps its place and size when it does',
    { tag: MUTATING_TAG },
    async ({ menu, page }) => {
        await menu.recordLayoutShifts();
        const stylesheet = await HeldResponses.of(page, MENU_STYLESHEET);

        // The page's load event waits for every stylesheet, the held one too: the test waits for the first paint.
        await menu.openWithoutWaiting('');
        await page.waitForFunction(() => performance.getEntriesByType('paint').some(entry => entry.name === 'first-contentful-paint'));
        await expect(page.locator(CONTENT), 'the main content is drawn').toBeVisible();
        expect(stylesheet.requests, 'the page asked for the menu\'s stylesheet').toBeGreaterThan(0);
        expect(await menu.stylesheetApplied(MENU_STYLESHEET), 'and is painted without it').toBe(false);
        const before = {
            content: await menu.position(page.locator(CONTENT)),
            heading: await menu.box(page.locator(HEADING)),
            bar: await menu.box(menu.nav().locator('.mm__bar')),
        };

        stylesheet.letGo();
        await expect.poll(() => menu.stylesheetApplied(MENU_STYLESHEET), 'the stylesheet arrives').toBe(true);
        await menu.settle();

        expect(await menu.box(menu.nav().locator('.mm__bar')), 'the bar keeps its place and size').toEqual(before.bar);
        expect(await menu.position(page.locator(CONTENT)), 'the main content stays where it was').toEqual(before.content);
        expect(await menu.box(page.locator(HEADING)), 'and so does its heading').toEqual(before.heading);
        expect(shiftsOfMenuOrContent(await menu.layoutShifts()), 'no layout shift moved the menu or the main content').toEqual([]);
    },
);

test(
    'on a wide screen, opening and closing a dropdown, a panel and a tabbed submenu moves nothing on the page',
    { tag: MUTATING_TAG },
    async ({ menu }) => {
        await menu.recordLayoutShifts();
        await menu.openStarted(LINKED_CATEGORY);
        const shiftsOfLoading = (await menu.layoutShifts()).length;

        for (const key of ['i_tops', 'i_shop', 'i_men']) {
            await menu.link(key).hover();
            await expect(menu.panel(key), `the submenu of ${key} opens`).toBeVisible();
            await menu.pointAway();
            await expect(menu.panel(key), `the submenu of ${key} closes`).toBeHidden();
        }

        expect((await menu.layoutShifts()).slice(shiftsOfLoading), 'no layout shift after the page had loaded').toEqual([]);
    },
);
