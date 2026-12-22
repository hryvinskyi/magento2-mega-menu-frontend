/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The script that starts the menu on a theme built on the platform's own script library, in a browser's document and
 * with the real core: the theme's block of sections is the drawer of the menu that stands in it and the theme's button
 * opens it, the block is readable while the menu is the bar, a menu elsewhere on the page has nothing to do with them,
 * the library starts the components of panels filled later, and the shop's cart data and search field reach the menu.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { start } from '../src/main.ts';
import type { StartHooks } from '../src/main.ts';
import { watchCart } from '../src/requirejs/customer-cart.ts';
import { startOnTheme } from '../src/requirejs/start-on-theme.ts';
import { click, element, focused, menuMarkup, press, resizeTo, said } from './markup.ts';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/**
 * A page of such a theme: its header's button and search field, its block of sections holding the menu, and a second
 * menu in the footer. The sections carry the theme's own marking of what nobody is reading. Answers the menu asked for.
 */
function themePage(menu: 'in the sections' | 'in the footer' = 'in the sections', width = 390): HTMLElement {
    GlobalRegistrator.register({ url: 'https://shop.test/', width, height: 800 });
    document.body.innerHTML = `
      <header><span data-action="toggle-nav" class="action nav-toggle" id="theme-button"><span>Toggle Nav</span></span>
        <input id="search"></header>
      <div class="sections nav-sections"><div class="section-items nav-sections-items">
        <div class="section-item-content nav-sections-item-content" id="store.menu" role="tabpanel"
          aria-hidden="true">${menuMarkup({ burger: false })}</div>
        <div class="section-item-content nav-sections-item-content" id="store.links" role="tabpanel"
          aria-hidden="true"><a href="/wishlist">Wish List</a></div></div></div>
      <footer id="footer">${menuMarkup({ burger: false }).replaceAll('mm-main-menu', 'mm-help')}</footer>`;
    return element(menu === 'in the sections' ? '.nav-sections nav' : '#footer nav');
}

/** How the theme's section that holds the menu is marked for assistive technology; null when it is not marked. */
const marking = (): string | null => element('.nav-sections-item-content').getAttribute('aria-hidden');

describe("the theme's block of sections", () => {
    it("is the menu's drawer: the theme's button opens it with everything the theme keeps in it, and Escape closes it", () => {
        startOnTheme(themePage(), { start });
        const state = (): unknown => [
            said(element('.nav-sections'), 'role', 'data-mm-dialog'),
            Array.from(document.querySelectorAll('.nav-sections-item-content'), (section) => section.getAttribute('aria-hidden')),
        ];

        click(element('#theme-button'));
        const open = state();
        press('Escape');

        assert.deepEqual({ open, closed: state() }, {
            open: [['dialog', ''], [null, null]],
            closed: [[null, null], ['true', 'true']],
        });
    });

    it('is readable to assistive technology while the menu in it is the bar, and as the theme had it while it is not', () => {
        const menu = startOnTheme(themePage('in the sections', 1280), { start });
        const asTheBar = marking();
        resizeTo(390);
        const asTheDrawer = marking();
        resizeTo(1280);
        const asTheBarAgain = marking();

        menu.stop();

        assert.deepEqual([asTheBar, asTheDrawer, asTheBarAgain, marking()], [null, 'true', null, 'true']);
    });

    it('is not touched for a menu that stands elsewhere on the page', () => {
        startOnTheme(themePage('in the footer'), { start });

        click(element('#theme-button'));

        assert.deepEqual(
            [marking(), element('.nav-sections').hasAttribute('data-mm-dialog'), element('#footer nav').hasAttribute('data-mm-drawer')],
            ['true', false, false],
        );
    });
});

describe('what the platform gives the menu and takes from it', () => {
    /** What the core is started with, by a core that only notes it. */
    function hooksOf(nav: HTMLElement): StartHooks {
        const given: StartHooks[] = [];
        startOnTheme(nav, {
            start(_nav, hooks) {
                given.push(hooks);
                return { stop: () => undefined, setDrawer: () => undefined };
            },
        });
        const [hooks] = given;
        assert.ok(hooks !== undefined, 'the core was started');
        return hooks;
    }

    it("fires the library's content event once on each panel filled by submenus that arrived later", () => {
        const hooks = hooksOf(themePage('in the footer'));
        const reached: string[] = [];
        document.addEventListener('contentUpdated', (event) => {
            reached.push(event.target instanceof Element ? event.target.id : '');
        });

        hooks.submenusInserted?.([element('#mm-help-p-i_bags'), element('#mm-main-menu-p-i_bags')]);

        assert.deepEqual(reached, ['mm-help-p-i_bags', 'mm-main-menu-p-i_bags']);
    });

    it("opens the theme's search by putting the focus in its field, on a page that has one", () => {
        const { search } = hooksOf(themePage());
        const there = search?.exists();
        search?.open();
        const inTheField = focused();
        element('#search').remove();

        assert.deepEqual([there, inTheField, search?.exists()], [true, 'search', false]);
    });

    it("follows the shop's private cart data from what the browser already holds, until it is stopped", () => {
        const asked: string[] = [];
        const listeners = new Set<(cart: unknown) => void>();
        const cart = Object.assign((): unknown => ({ summary_count: 2 }), {
            subscribe(told: (cart: unknown) => void) {
                listeners.add(told);
                return { dispose: () => listeners.delete(told) };
            },
        });
        const told: unknown[] = [];
        const stop = watchCart((modules, ready) => {
            asked.push(...modules);
            ready({ get: (section: string) => (section === 'cart' ? cart : undefined) });
        }, (now) => told.push(now));

        listeners.forEach((listener) => listener({ summary_count: 3 }));
        stop();

        assert.deepEqual(
            { asked, told, listeners: listeners.size },
            { asked: ['Magento_Customer/js/customer-data'], told: [{ summary_count: 2 }, { summary_count: 3 }], listeners: 0 },
        );
    });
});
