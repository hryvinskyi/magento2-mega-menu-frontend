import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { LINKED_CATEGORY } from './menu-page';
import type { MenuPage } from './menu-page';
import { onTheSampleShop, test } from './menu-test';
import { SETTING } from './sample-shop';

onTheSampleShop();

/** The tests that only a phone-sized screen runs: below the width at which the menu becomes a bar. */
const PHONE = [MUTATING_TAG, '@mobile-only'];

/**
 * Hovering an item shows its submenu and moving away hides it again. The focus anywhere inside an item shows its
 * submenu — on the item's link, on its button, and on a link of the submenu Tab moves to next — and the focus moving
 * to another item shows that item's submenu instead.
 */
async function expectSubmenusFollowPointerAndFocus(menu: MenuPage): Promise<void> {
    await expect(menu.panel('i_shop'), 'a submenu is hidden while nothing points at its item').toBeHidden();
    await menu.link('i_shop').hover();
    await expect(menu.panel('i_shop'), 'the pointer over an item shows its submenu').toBeVisible();
    await menu.pointAway();
    await expect(menu.panel('i_shop'), 'a submenu the pointer left is hidden').toBeHidden();

    await menu.link('i_tops').focus();
    await expect(menu.panel('i_tops'), 'the focus on an item shows its submenu').toBeVisible();
    await menu.page.keyboard.press('Tab');
    await expect(menu.toggle('i_tops')).toBeFocused();
    await expect(menu.panel('i_tops'), 'the focus on the item\'s button keeps its submenu shown').toBeVisible();
    await menu.page.keyboard.press('Tab');
    await expect(menu.panel('i_tops').locator(':focus'), 'Tab moves into the submenu shown').toHaveCount(1);
    await expect(menu.panel('i_tops'), 'which stays shown while the focus is in it').toBeVisible();

    await menu.link('i_shop').focus();
    await expect(menu.panel('i_shop'), 'the focus on the next item shows that item\'s submenu').toBeVisible();
    await expect(menu.panel('i_tops'), 'and hides the submenu it left').toBeHidden();
}

/** Below the width of the bar the list is closed until the visitor opens it, and then nothing of it is folded. */
async function expectThePlainOpenerShowsEveryLink(menu: MenuPage): Promise<void> {
    await expect(menu.link('i_shop'), 'the list is closed at first').toBeHidden();
    const opener = await menu.box(menu.nav().locator('.mm__open summary'));
    await menu.page.mouse.click(opener.x + opener.width / 2, opener.y + opener.height / 2);

    await expect(menu.link('i_shop'), 'the opener shows the list').toBeVisible();
    await expect(menu.panel('i_shop').locator('a.mm__all'), 'with the links of a panel').toBeVisible();
    await expect(
        menu.panel('i_tops').locator('a.mm__link', { hasText: 'Jackets' }),
        'and the links of a dropdown',
    ).toBeVisible();
}

test.describe('a browser that runs no script', () => {
    test.use({ javaScriptEnabled: false });

    test(
        'shows a submenu while the pointer is over its item or the focus is inside it',
        { tag: MUTATING_TAG },
        async ({ menu }) => {
            await menu.open(LINKED_CATEGORY);

            await expectSubmenusFollowPointerAndFocus(menu);
        },
    );

    test(
        'on a phone reaches every link of the menu through the plain opener, once the submenus come with the page',
        { tag: PHONE },
        async ({ menu, settings }) => {
            await settings.set(SETTING.submenus, 'page');
            await menu.open(LINKED_CATEGORY);

            await expectThePlainOpenerShowsEveryLink(menu);
        },
    );
});

test(
    'with "Open and Close With" set to None, a submenu shows while the pointer is over its item or the focus is inside it',
    { tag: MUTATING_TAG },
    async ({ menu, settings }) => {
        await settings.set(SETTING.openAndCloseWith, 'none');
        await menu.open(LINKED_CATEGORY);
        await menu.settle();

        await expect(menu.nav(), 'no script started the menu').not.toHaveAttribute('data-mm-ready');
        await expectSubmenusFollowPointerAndFocus(menu);
    },
);

test(
    'on a phone, with "Open and Close With" set to None, every link of the menu is reached through the plain opener',
    { tag: PHONE },
    async ({ menu, settings }) => {
        await settings.set(SETTING.openAndCloseWith, 'none');
        await menu.open(LINKED_CATEGORY);
        await menu.settle();

        await expectThePlainOpenerShowsEveryLink(menu);
    },
);
