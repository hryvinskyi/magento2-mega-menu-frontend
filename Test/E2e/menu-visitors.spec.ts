import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import type { Page } from '@hryvinskyi/magento2-e2e';
import { LINKED_CATEGORY } from './menu-page';
import { onTheSampleShop, test } from './menu-test';
import { SAMPLE_MENU, TRADE_GROUP_ID } from './sample-shop';

onTheSampleShop();

test(
    'the keyboard passes over closed submenus, and the next Tab after opening one lands inside it',
    { tag: MUTATING_TAG },
    async ({ menu, page }) => {
        await menu.openStarted(LINKED_CATEGORY);

        await menu.link('i_tops').focus();
        await page.keyboard.press('Tab');
        await expect(menu.toggle('i_tops'), 'Tab moves from an item\'s link to its button').toBeFocused();
        await page.keyboard.press('Tab');
        await expect(menu.link('i_shop'), 'and from the button to the next item, past the closed submenu').toBeFocused();

        await page.keyboard.press('Tab');
        await expect(menu.toggle('i_shop')).toBeFocused();
        await page.keyboard.press('Enter');
        await expect(menu.panel('i_shop'), 'Enter on the button opens the submenu').toBeVisible();
        await expect(menu.toggle('i_shop'), 'and the button says it is open').toHaveAttribute('aria-expanded', 'true');
        await page.keyboard.press('Tab');
        await expect(menu.panel('i_shop').locator(':focus'), 'the next Tab lands inside the open submenu').toHaveCount(1);
    },
);

test.describe('a visitor whose device asks for less motion', () => {
    test.use({ reducedMotion: 'reduce' });

    test(
        'sees a submenu appear without an animation',
        { tag: MUTATING_TAG },
        async ({ menu, page }) => {
            await menu.openStarted(LINKED_CATEGORY);

            for (const key of ['i_tops', 'i_shop', 'i_men']) {
                await menu.toggle(key).click();
                // Read at once: an animation of the opening would still be running.
                const animations = await page.evaluate(identifier => {
                    const nav = document.querySelector(`nav.mm[data-mm="${identifier}"]`);

                    return document.getAnimations()
                        .map(animation => animation.effect instanceof KeyframeEffect ? animation.effect.target : null)
                        .filter(target => target !== null && nav !== null && nav.contains(target))
                        .map(target => (target instanceof Element ? target.className : 'a pseudo-element'));
                }, SAMPLE_MENU);

                await expect(menu.panel(key)).toBeVisible();
                expect(animations, `the submenu of ${key} opens with no animation or transition in the menu`).toEqual([]);
            }
        },
    );
});

/** What the browser's accessibility tree says of one element inside the menu. */
interface AccessibleNode {
    readonly role: string;
    readonly name: string;
    readonly expanded: boolean | null;
    readonly selected: boolean | null;
}

/** The accessibility tree of the sample menu, as the browser exposes it to assistive technology. */
async function accessibleNodes(page: Page): Promise<AccessibleNode[]> {
    const browser = await page.context().newCDPSession(page);

    try {
        const { root } = await browser.send('DOM.getDocument', { depth: 0 });
        const { nodeId } = await browser.send('DOM.querySelector', { nodeId: root.nodeId, selector: `nav.mm[data-mm="${SAMPLE_MENU}"]` });
        const { nodes } = await browser.send('Accessibility.queryAXTree', { nodeId });

        return nodes
            .filter(node => !node.ignored)
            .map(node => {
                const property = (name: string): boolean | null => {
                    const found = node.properties?.find(candidate => candidate.name === name);

                    return found === undefined ? null : found.value.value === true;
                };

                return {
                    role: String(node.role?.value ?? ''),
                    name: String(node.name?.value ?? '').trim(),
                    expanded: property('expanded'),
                    selected: property('selected'),
                };
            });
    } finally {
        await browser.detach();
    }
}

const NAMED_ROLES = ['link', 'button', 'tab', 'image', 'tabpanel', 'navigation'];

test(
    'with a panel and a tabbed submenu open, the menu names every control, link, tab and picture, and uses no menu roles',
    { tag: MUTATING_TAG },
    async ({ menu, page }) => {
        await menu.openStarted();
        // The theme marks the block that holds its menu as hidden from assistive technology, and leaves the mark
        // there on a wide screen; the menu's adapter takes it off while the menu is a bar, so the whole menu is in
        // the tree this test reads.
        await expect(menu.nav().locator('xpath=ancestor-or-self::*[@aria-hidden="true"]'), 'nothing above the menu hides it')
            .toHaveCount(0);

        for (const [key, open] of [['i_shop', 'Hide Shop submenu'], ['i_men', 'Hide Men submenu']] as const) {
            await menu.toggle(key).click();
            await expect(menu.panel(key)).toBeVisible();
            const nodes = await accessibleNodes(page);

            expect(nodes.filter(node => node.role === 'navigation').map(node => node.name), 'the menu is a named navigation landmark')
                .toEqual(['Browser sample (imported)']);
            expect(nodes.filter(node => /^menu/.test(node.role)), 'nothing in it is a menu, a menu bar or a menu item').toEqual([]);
            expect(nodes.filter(node => NAMED_ROLES.includes(node.role) && node.name === ''), 'every control, link, tab and picture has a name')
                .toEqual([]);
            expect(nodes.filter(node => node.role === 'button' && node.expanded === true).map(node => node.name), 'the open item\'s button says so')
                .toEqual([open]);
            if (key === 'i_shop') {
                expect(nodes.filter(node => node.role === 'image').map(node => node.name), 'the panel\'s pictures are named')
                    .toContain('Shorts');
            } else {
                expect(nodes.filter(node => node.role === 'tab').map(node => `${node.name}${node.selected === true ? ' (selected)' : ''}`), 'the tabs, the first selected')
                    .toEqual(['Tops 89 (selected)', 'Bottoms 13']);
                expect(nodes.filter(node => node.role === 'tabpanel').map(node => node.name), 'one tab panel shows, named by its tab')
                    .toEqual(['Tops 89']);
            }
        }
    },
);

test(
    'a guest does not see the item shown to one customer group, and a signed-in customer of that group does',
    { tag: MUTATING_TAG },
    async ({ menu, page, storefront, customerOf }) => {
        await menu.openStarted();
        await expect(menu.link('i_contact'), 'the guest sees the items without a rule').toBeVisible();
        await expect(menu.item('i_trade'), 'but not the item for the trade group').toHaveCount(0);

        const customer = await customerOf(TRADE_GROUP_ID);
        await storefront.open('customer/account/login/');
        const form = page.locator('form[action$="loginPost/"]');
        await form.locator('input[name="login[username]"]').fill(customer.email);
        await form.locator('input[name="login[password]"]').fill(customer.password);
        await form.getByRole('button', { name: 'Sign In', exact: true }).click();
        await expect(page).toHaveURL(/\/customer\/account\/?(\?.*)?$/);

        await menu.openStarted();
        await expect(menu.link('i_trade'), 'a signed-in customer of the trade group sees it').toBeVisible();
    },
);
