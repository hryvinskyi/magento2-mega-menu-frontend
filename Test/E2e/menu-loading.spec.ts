import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { HeldResponses, LINKED_CATEGORY, SUBMENUS_ADDRESS, UNLINKED_CATEGORY } from './menu-page';
import type { MenuPage } from './menu-page';
import { onTheSampleShop, test } from './menu-test';
import { SETTING } from './sample-shop';

onTheSampleShop();

/** How many times the page asked for one of `addresses`. */
function askedFor(menu: MenuPage, addresses: readonly string[]): number {
    return menu.requests().filter(address => addresses.includes(address)).length;
}

test(
    'with pictures loaded when the panel first opens, no picture of a panel is asked for until its panel opens',
    { tag: MUTATING_TAG },
    async ({ menu, settings }) => {
        await settings.set(SETTING.submenus, 'page');
        await settings.set(SETTING.pictures, 'open');
        await menu.openStarted();
        const pictures = await menu.panelPictures();

        expect(pictures.length, 'the Shop panel holds the banner and three product pictures').toBe(4);
        expect(askedFor(menu, pictures), 'no panel picture was asked for while no panel was open').toBe(0);

        await menu.link('i_shop').hover();
        await expect(menu.panel('i_shop')).toBeVisible();

        await expect.poll(() => askedFor(menu, pictures), 'opening the panel asks for each of its pictures').toBe(pictures.length);
    },
);

test(
    'with pictures loaded with the page, a panel\'s pictures are asked for before any panel opens',
    { tag: MUTATING_TAG },
    async ({ menu, settings }) => {
        await settings.set(SETTING.submenus, 'page');
        await settings.set(SETTING.pictures, 'page');
        await menu.openStarted();
        const pictures = await menu.panelPictures();

        expect(pictures.length).toBe(4);
        await expect(menu.nav().locator('[data-mm-open]'), 'no panel is open').toHaveCount(0);
        expect(askedFor(menu, pictures), 'each panel picture was asked for with the page').toBe(pictures.length);
    },
);

test(
    'with submenus loaded when first needed, the page arrives with panels that hold nothing but their head, one request fills them, and the next page asks for none',
    { tag: MUTATING_TAG },
    async ({ menu, page, settings }) => {
        await settings.set(SETTING.submenus, 'needed');
        const submenus = await HeldResponses.of(page, SUBMENUS_ADDRESS);
        const panels = menu.nav().locator('[data-mm-panel]');

        await menu.open();
        await menu.expectStarted();

        await expect(panels, 'one panel for each item with a submenu').toHaveCount(3);
        await expect(menu.nav().locator('[data-mm-panel][data-mm-empty]'), 'every panel arrives unfilled').toHaveCount(3);
        await expect(panels.locator('a:not(.mm__all)'), 'and links to nothing but the page of its own item').toHaveCount(0);

        await menu.link('i_shop').hover();
        await expect.poll(() => submenus.requests, 'reaching for the menu asks for the submenus').toBe(1);
        submenus.letGo();
        await expect(menu.panel('i_shop').locator('a.mm__link', { hasText: 'Jackets' }), 'the panel opens with its links').toBeVisible();
        await expect(menu.nav().locator('[data-mm-empty]'), 'every panel is filled').toHaveCount(0);

        await menu.openStarted(LINKED_CATEGORY);
        await menu.link('i_men').hover();
        await expect(menu.panel('i_men').locator('.mm__tab', { hasText: 'Tops' }), 'the next page\'s panel opens with its content').toBeVisible();
        expect(submenus.requests, 'one request served both pages').toBe(1);
    },
);

/** Opens the first product of the category page in view by a click, as a visitor does, and answers its name. */
async function openFirstProduct(menu: MenuPage): Promise<string> {
    const product = menu.page.locator('.product-item-link').first();
    const name = (await product.innerText()).trim();

    await product.click();
    await expect(menu.page.locator('.breadcrumbs li.item.product')).toHaveText(name);

    return name;
}

for (const [delivery, way] of [['page', 'in the page'], ['needed', 'loaded when first needed']] as const) {
    test(
        `with submenus ${way}, a product reached from a category the menu links to shows the menu's trail to it`,
        { tag: MUTATING_TAG },
        async ({ menu, settings }) => {
            await settings.set(SETTING.submenus, delivery);
            await menu.openStarted();
            await menu.link('i_tops').hover();
            await menu.link('i_jackets').click();
            await menu.page.waitForURL(url => url.pathname.endsWith(LINKED_CATEGORY));

            const product = await openFirstProduct(menu);

            await expect(menu.page.locator('.breadcrumbs .items > li')).toHaveText(['Home', 'Tops', 'Jackets', product]);
            await expect(menu.page.locator('.breadcrumbs li.item.category a').last()).toHaveAttribute('href', new RegExp(`/${LINKED_CATEGORY}$`));
        },
    );
}

test(
    'a product reached from a category the menu does not link to shows Home and the product',
    { tag: MUTATING_TAG },
    async ({ menu, settings }) => {
        await settings.set(SETTING.submenus, 'page');
        await menu.openStarted();
        // The category's address in the form the menu's own links take, so only the menu's links decide the trail.
        const linked = await menu.link('i_jackets').getAttribute('href') ?? '';
        expect(linked.endsWith(LINKED_CATEGORY), 'the menu links the category of jackets').toBe(true);
        await menu.page.goto(linked.slice(0, -LINKED_CATEGORY.length) + UNLINKED_CATEGORY);

        const product = await openFirstProduct(menu);
        await menu.settle();

        await expect(menu.page.locator('.breadcrumbs .items > li')).toHaveText(['Home', product]);
    },
);
