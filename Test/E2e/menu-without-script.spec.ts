import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { LINKED_CATEGORY } from './menu-page';
import type { MenuPage } from './menu-page';
import { onTheSampleShop, test } from './menu-test';
import { SETTING } from './sample-shop';

onTheSampleShop();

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
