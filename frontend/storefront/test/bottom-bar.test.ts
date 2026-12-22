/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The bottom bar in a browser's document. It is printed away from the menu, at the end of the page, and names the menu
 * it belongs to: its Menu button drives that menu's drawer, its link to the page being viewed is marked, its bag
 * shows the number the shop's private cart data gives, and its Search opens the search of the page where there is one.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { start } from '../src/main.ts';
import type { StartHooks } from '../src/main.ts';
import { click, element, focused, menuMarkup, press, said } from './markup.ts';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** The bar of the menu whose list of entries has the id given. */
const bottomBar = (id: string, barId: string): string => `<nav class="mm mm__bottom" id="${id}" aria-label="Shortcuts" data-mm-bottom="${barId}">
    <a class="mm__bottom-link" data-mm-bottom-link="home" href="/">Home</a>
    <button type="button" class="mm__bottom-link" data-mm-bottom-link="menu" data-mm-drawer-toggle aria-expanded="false"
      aria-controls="${barId}">Menu</button>
    <a class="mm__bottom-link" data-mm-bottom-link="search" data-mm-bottom-search href="/search/">Search</a>
    <a class="mm__bottom-link" data-mm-bottom-link="cart" href="/cart/">Bag<span data-mm-bottom-count hidden></span></a>
  </nav>`;

/** Starts the menu of a phone page at the address given, with its bottom bar and that of another menu. */
function started(hooks: StartHooks = {}, url = 'https://shop.test/'): { stop(): void } {
    GlobalRegistrator.register({ url, width: 390, height: 800 });
    document.body.innerHTML = `${menuMarkup()}<main><input id="search"></main>
      ${bottomBar('own', 'mm-main-menu-bar')}${bottomBar('other', 'mm-help-bar')}`;
    return start(element('nav[data-mm]'), hooks);
}

const link = (code: string, bar = 'own'): HTMLElement => element(`#${bar} [data-mm-bottom-link="${code}"]`);

describe('the bottom bar', () => {
    it('opens and closes the drawer of the menu it names from its Menu button, and no other menu\'s', () => {
        started();
        const drawer = (): string | null => element('nav[data-mm]').getAttribute('data-mm-drawer');

        click(link('menu', 'other'));
        const afterTheOther = drawer();
        click(link('menu'));
        const open = [drawer(), link('menu').getAttribute('aria-expanded')];
        click(link('menu'));

        assert.deepEqual(
            { afterTheOther, open, closed: [drawer(), link('menu').getAttribute('aria-expanded')] },
            { afterTheOther: null, open: ['open', 'true'], closed: [null, 'false'] },
        );
    });

    it('marks its link to the page being viewed, whatever the address asks of the page', () => {
        started({}, 'https://shop.test/cart/?from=mail#items');

        assert.deepEqual(
            ['home', 'search', 'cart'].map((code) => link(code).getAttribute('aria-current')),
            [null, null, 'page'],
        );
    });

    it('shows how much the cart holds, follows it, and shows nothing for an empty one', () => {
        let tell: (cart: unknown) => void = () => assert.fail('nobody asked for the cart');
        started({
            watchCart(told) {
                tell = told;
                told({ summary_count: 2 });
                return () => undefined;
            },
        });
        const count = element('#own [data-mm-bottom-count]');
        const shown = (): unknown => [count.hidden, count.textContent];

        const atStart = shown();
        tell({ summary_count: 3 });
        const afterAdding = shown();
        tell({ summary_count: 0 });

        assert.deepEqual({ atStart, afterAdding, emptied: shown() }, {
            atStart: [false, '2'],
            afterAdding: [false, '3'],
            emptied: [true, ''],
        });
    });

    it('stopped, no longer follows the cart', () => {
        let following = true;
        const menu = started({ watchCart: () => () => {
            following = false;
        } });

        menu.stop();

        assert.equal(following, false);
    });
});

describe('Search in the bottom bar', () => {
    const search = { exists: () => true, open: () => element('#search').focus() };

    it("closes the drawer and opens the page's search, from a click and from the Space key of a button", () => {
        started({ search });
        click(link('menu'));

        const clicked = click(link('search'));
        const afterTheClick = [clicked.defaultPrevented, focused(), element('nav[data-mm]').hasAttribute('data-mm-drawer')];
        link('search').focus();
        const space = press(' ');

        assert.deepEqual(
            { role: link('search').getAttribute('role'), afterTheClick, afterSpace: [space.defaultPrevented, focused()] },
            { role: 'button', afterTheClick: [true, 'search', false], afterSpace: [true, 'search'] },
        );
    });

    it('leaves a click for a new tab to the browser', () => {
        started({ search });

        assert.deepEqual(
            [click(link('search'), { ctrlKey: true }).defaultPrevented, click(link('search')).defaultPrevented],
            [false, true],
        );
    });

    it('is the link it was printed as on a page without a search field', () => {
        let there = true;
        const menu = started({ search: { ...search, exists: () => there } });
        const withAField = said(link('search'), 'role');
        menu.stop();
        there = false;

        start(element('nav[data-mm]'), { search: { exists: () => there, open: () => assert.fail('there is nothing to open') } });

        assert.deepEqual(
            [withAField, said(link('search'), 'role'), click(link('search')).defaultPrevented],
            [['button'], [null], false],
        );
    });
});
