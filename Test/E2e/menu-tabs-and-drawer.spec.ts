import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import type { MenuPage } from './menu-page';
import { onTheSampleShop, test } from './menu-test';
import { SAMPLE_MENU, SAMPLE_MENU_IN_PLACE } from './sample-shop';

onTheSampleShop();

/** The tests that only a phone-sized screen runs: below the width at which the menu becomes a bar. */
const PHONE = [MUTATING_TAG, '@mobile-only'];

/** Opens the theme's drawer with the button the theme prints in its header. */
async function openDrawer(menu: MenuPage, identifier: string = SAMPLE_MENU): Promise<void> {
    await menu.page.locator('[data-action="toggle-nav"]').click();
    await expect(menu.nav(identifier), 'the menu knows the drawer is open').toHaveAttribute('data-mm-drawer', 'open');
    await expect(menu.link('i_tops', identifier), 'the drawer shows the menu').toBeVisible();
}

test(
    'on a wide screen, a tabbed submenu shows its tabs and the panel of one tab',
    { tag: MUTATING_TAG },
    async ({ menu }) => {
        await menu.openStarted();
        await menu.link('i_men').hover();

        await expect(menu.panel('i_men').locator('.mm__tab')).toHaveText([/^Tops\s+\d+$/, /^Bottoms\s+\d+$/]);
        await expect(menu.panel('i_men').locator('.mm__tabpanel:visible'), 'one tab panel is shown').toHaveCount(1);
        await expect(menu.panel('i_men').locator('.mm__tabpanel').first(), 'the panel of the first tab').toBeVisible();
    },
);

test(
    'on a phone, a tabbed submenu opened in the drawer is a list of links to its subcategories with their counts, and no tab panel',
    { tag: PHONE },
    async ({ menu }) => {
        await menu.openStarted();
        await openDrawer(menu);
        await menu.toggle('i_men').click();

        const tabs = menu.panel('i_men').locator('.mm__tab');
        await expect(tabs, 'each subcategory is listed with its number of products').toHaveText([/^Tops\s+\d+$/, /^Bottoms\s+\d+$/]);
        for (const tab of await tabs.all()) {
            await expect(tab, 'as a link to the subcategory').toHaveAttribute('href', /\/men\/(tops|bottoms)-men\.html$/);
            await expect(tab.locator('.mm__count'), 'with its count shown').toBeVisible();
        }
        await expect(menu.panel('i_men').locator('.mm__tabpanel:visible'), 'no tab panel is shown').toHaveCount(0);
    },
);

test(
    'on a phone, the theme\'s menu button opens the drawer with the menu, and a submenu set to slide opens as a screen of its own',
    { tag: PHONE },
    async ({ menu }) => {
        await menu.openStarted();
        await openDrawer(menu);

        await menu.toggle('i_shop').click();

        await expect(menu.item('i_shop'), 'the submenu is the drawer\'s screen').toHaveAttribute('data-mm-screen');
        const head = menu.panel('i_shop').locator('.mm__head');
        await expect(head.locator('.mm__level-title'), 'the screen is named after the item').toHaveText('Shop');
        await expect(head.getByRole('link', { name: 'All Shop' }), 'it starts with a link to all of the item').toBeVisible();
        await expect(head.getByRole('button', { name: 'Close the menu' })).toBeVisible();
        await expect(menu.link('i_tops'), 'the rest of the bar gives the screen its place').toBeHidden();

        await head.getByRole('button', { name: 'Back' }).click();
        await expect(menu.link('i_tops'), 'Back returns to the bar').toBeVisible();
    },
);

test(
    'on a phone, the drawer is a dialog that keeps what the theme keeps beside its menu under the list, and closes with its own button',
    { tag: PHONE },
    async ({ menu }) => {
        await menu.openStarted();
        await openDrawer(menu);

        const dialog = menu.page.getByRole('dialog');
        const signIn = dialog.locator('.mm__foot').getByRole('link', { name: 'Sign in' });
        await expect(signIn, 'the account stands under the list').toBeVisible();
        const themeLinks = await menu.page.locator('.nav-sections .header.links a').evaluateAll(
            links => links.filter(link => link.closest('[data-mm-repeated]') === null).map(link => link.textContent?.trim() ?? ''),
        );
        expect(themeLinks.length, "the theme's own account links are in the drawer").toBeGreaterThan(0);
        for (const text of themeLinks) {
            await expect(dialog.getByRole('link', { name: text }), `${text} can be reached`).toBeVisible();
        }

        await dialog.getByRole('button', { name: 'Close the menu' }).click();
        await expect(menu.link('i_tops'), 'the drawer is closed').toBeHidden();
        await expect(menu.page.locator('[data-action="toggle-nav"]'), 'the focus is back on the theme\'s button').toBeFocused();
    },
);

test(
    'on a phone, a submenu set to open in place unfolds under its item',
    { tag: PHONE },
    async ({ menu, sampleShop }) => {
        await sampleShop.placeInHeader(SAMPLE_MENU_IN_PLACE);
        try {
            await menu.openStarted('', SAMPLE_MENU_IN_PLACE);
            await openDrawer(menu, SAMPLE_MENU_IN_PLACE);

            await menu.toggle('i_tops', SAMPLE_MENU_IN_PLACE).click();

            const panel = menu.panel('i_tops', SAMPLE_MENU_IN_PLACE);
            await expect(panel.locator('a.mm__link', { hasText: 'Jackets' }), 'the submenu shows').toBeVisible();
            await expect(menu.link('i_shop', SAMPLE_MENU_IN_PLACE), 'the rest of the bar stays').toBeVisible();
            const item = await menu.box(menu.link('i_tops', SAMPLE_MENU_IN_PLACE));
            const unfolded = await menu.box(panel);
            const next = await menu.box(menu.link('i_shop', SAMPLE_MENU_IN_PLACE));
            expect(unfolded.y, 'the submenu starts below its item').toBeGreaterThanOrEqual(item.y + item.height);
            expect(next.y, 'and the next item moves down below it').toBeGreaterThanOrEqual(unfolded.y + unfolded.height);
        } finally {
            await sampleShop.placeInHeader(SAMPLE_MENU);
        }
    },
);
