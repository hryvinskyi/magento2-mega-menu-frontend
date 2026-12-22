/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer in a browser's document, below the width of the bar: what becomes the dialog and what it says of itself,
 * where the focus goes and that Tab keeps it there, which buttons of the page drive it, a theme's own among them, what
 * the rows of its list are, and everything put back as it was when it closes and when the menu stops. When it opens
 * and closes is proven beside the rules.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { start } from '../src/main.ts';
import { BAGS, BAGS_PANEL, click, element, focused, menuMarkup, press, resizeTo, said } from './markup.ts';

const DIALOG = ['role', 'aria-modal', 'aria-label', 'data-mm-dialog'] as const;

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** A page on a phone, 390 pixels wide unless told otherwise, holding the markup given. */
function page(body: string, width = 390): void {
    GlobalRegistrator.register({ url: 'https://shop.test/', width, height: 800 });
    document.body.innerHTML = body;
}

/** The page of a theme that keeps the menu among sections of its own, with a button for them in its header. */
function themePage(): HTMLElement {
    page(`<header><span id="theme-button" class="toggle"><span>Toggle Nav</span></span></header>
      <div id="sections"><div class="section" id="menu-section" aria-hidden="true">${menuMarkup({ burger: false })}</div>
        <div class="section" id="account-section" aria-hidden="true"><a href="/wishlist" id="wishlist">Wish List</a></div></div>`);
    return element('nav.mm');
}

const startOnThemePage = (nav: HTMLElement): { stop(): void } => start(nav, {
    drawer: { box: element('#sections'), openers: '.toggle', sections: '.section' },
});

describe("the menu's own drawer", () => {
    it('is a modal dialog with the name printed in its head and the focus on its close button', () => {
        page(menuMarkup());
        const nav = element('nav.mm');
        start(nav);

        click(element('#burger'));

        assert.deepEqual(
            [said(nav, ...DIALOG, 'data-mm-drawer'), said(element('#burger'), 'aria-expanded'), focused()],
            [['dialog', 'true', 'Menu', '', 'open'], ['true'], 'close'],
        );
    });

    for (const [closing, close] of [
        ["its head's close button", (): unknown => click(element('#close'))],
        ["the close button of a submenu's screen", (): unknown => {
            element('#bags-toggle').click();
            return click(element('#close-bags'));
        }],
    ] as const) {
        it(`closed by ${closing}, it is the navigation it was, and the focus is back on what opened it`, () => {
            page(menuMarkup());
            const nav = element('nav.mm');
            start(nav);
            click(element('#burger'));

            close();

            assert.deepEqual(
                [said(nav, ...DIALOG, 'data-mm-drawer'), said(element('#burger'), 'aria-expanded'), focused()],
                [[null, null, 'Main', null, null], ['false'], 'burger'],
            );
        });
    }

    it('closed with Escape from what stands under the list, it gives the focus back too', () => {
        page(`<div class="mm-drawer">${menuMarkup()}<div class="mm__foot"><a href="/login" id="login">Sign in</a></div></div>`);
        start(element('nav.mm'));
        click(element('#burger'));
        element('#login').focus();

        press('Escape');

        assert.deepEqual([said(element('#burger'), 'aria-expanded'), focused()], [['false'], 'burger']);
    });

    it('takes the place of the opener that needs no script, and gives it back when the menu stops', () => {
        page(menuMarkup());
        const nav = element('nav.mm');
        nav.insertAdjacentHTML('afterbegin', '<details class="mm__open" open><summary>Menu</summary></details>');
        const opener = (): string => nav.firstElementChild?.className ?? '';

        const menu = start(nav);
        const started = opener();
        menu.stop();

        assert.deepEqual([started === 'mm__open', opener()], [false, 'mm__open']);
    });

    it('is the box that holds the menu with more beside it, where the page has one', () => {
        page(`<div class="mm-drawer" id="box">${menuMarkup()}<div class="mm__foot"><a href="/login">Sign in</a></div></div>`);
        start(element('nav.mm'));

        click(element('#burger'));

        assert.deepEqual(
            [said(element('#box'), 'role', 'data-mm-dialog'), said(element('nav.mm'), 'role', 'data-mm-dialog')],
            [['dialog', ''], [null, null]],
        );
    });

    it('keeps the focus: Tab goes from its last control to its first and Shift with Tab the other way', () => {
        page(`<a href="/before">Before</a><div class="mm-drawer">${menuMarkup()}<a href="/login" id="last">Sign in</a></div>
          <a href="/after">After</a>`);
        start(element('nav.mm'));
        element('#burger').style.display = 'none';
        click(element('#burger'));

        const backwards = [press('Tab', { shiftKey: true }).defaultPrevented, focused()];
        const inside = press('Tab', { shiftKey: true }).defaultPrevented;
        const onwards = [press('Tab').defaultPrevented, focused()];

        assert.deepEqual({ backwards, inside, onwards }, { backwards: [true, 'last'], inside: false, onwards: [true, 'close'] });
    });

    it("leaves Tab alone while something else on the page holds the focus, such as a dialog of the theme's", () => {
        page(`${menuMarkup()}<div role="dialog"><button type="button" id="other">Agree</button></div>`);
        start(element('nav.mm'));
        element('#burger').style.display = 'none';
        click(element('#burger'));
        const heldInTheDrawer = press('Tab', { shiftKey: true }, element('#close')).defaultPrevented;
        element('#other').focus();

        assert.deepEqual([heldInTheDrawer, press('Tab').defaultPrevented, focused()], [true, false, 'other']);
    });

    it('starts each screen from its top', () => {
        page(menuMarkup());
        const nav = element('nav.mm');
        start(nav);
        click(element('#burger'));
        nav.scrollTop = 300;

        element('#bags-toggle').click();

        assert.equal(nav.scrollTop, 0);
    });
});

describe('a drawer the theme brings', () => {
    it("is the theme's own box, read out whole while it is open and as the theme had it once it closes", () => {
        startOnThemePage(themePage());
        const state = (): unknown => [
            said(element('#sections'), ...DIALOG),
            ['#menu-section', '#account-section'].map((section) => element(section).getAttribute('aria-hidden')),
        ];

        click(element('#theme-button > span'));
        const open = state();
        press('Escape');

        assert.deepEqual(
            { open, closed: state() },
            { open: [['dialog', 'true', 'Menu', ''], [null, null]], closed: [[null, null, null, null], ['true', 'true']] },
        );
    });

    it("leaves out the theme's rows that lead where the menu's own links under the list lead, and no other", () => {
        const nav = themePage();
        nav.insertAdjacentHTML('afterend', '<div class="mm__foot"><a href="/login">Sign in</a></div>');
        element('#account-section').innerHTML = '<ul><li id="theirs"><a href="/login">Sign In</a></li>'
            + '<li id="create"><a href="/create">Create an Account</a></li></ul>';
        startOnThemePage(nav);

        click(element('#theme-button'));

        assert.deepEqual(
            ['#theirs', '#create', '.mm__foot a'].map((row) => element(row).hasAttribute('data-mm-repeated')),
            [true, false, false],
        );
    });

    it("opens from the keyboard on the theme's button, which is no button of its own, and gives it the focus back", () => {
        startOnThemePage(themePage());
        const button = element('#theme-button');
        const closed = said(button, 'role', 'tabindex', 'aria-label', 'aria-expanded', 'aria-controls');
        button.focus();

        const enter = press('Enter');
        const open = [enter.defaultPrevented, focused(), button.getAttribute('aria-expanded')];
        press('Escape');

        assert.deepEqual(
            { closed, open, after: focused() },
            {
                closed: ['button', '0', 'Menu', 'false', 'mm-main-menu-bar'],
                open: [true, 'close', 'true'],
                after: 'theme-button',
            },
        );
    });

    it("stopped while it is open, leaves the theme's box and button as they were and hears them no more", () => {
        const nav = themePage();
        const before = document.body.innerHTML;
        const menu = startOnThemePage(nav);
        click(element('#theme-button'));
        const open = element('#sections').hasAttribute('data-mm-dialog');

        menu.stop();
        click(element('#theme-button'));

        assert.equal(open, true);
        assert.equal(document.body.innerHTML, before);
    });
});

describe('a row of the drawer', () => {
    const LINK = ['tabindex', 'aria-hidden'] as const;

    it('that opens a submenu leaves its link out of reach, one without a submenu is its link', () => {
        page(menuMarkup());

        start(element('nav.mm'));

        assert.deepEqual(
            [said(element('#bags-link'), ...LINK), said(element('#sale-link'), ...LINK)],
            [['-1', 'true'], [null, null]],
        );
    });

    it('is a link again once the screen is as wide as the bar', () => {
        page(menuMarkup());
        start(element('nav.mm'));
        const narrow = said(element('#bags-link'), ...LINK);

        resizeTo(1280);

        assert.deepEqual([narrow, said(element('#bags-link'), ...LINK)], [['-1', 'true'], [null, null]]);
    });

    it('is the same in a submenu that arrived after the page', async () => {
        page(menuMarkup({ submenusUrl: '/submenus' }));
        const nav = element('nav.mm');
        const inner = '<li class="mm__item"><a class="mm__link" href="/belts.html" id="belts-link">Belts</a>'
            + '<button type="button" class="mm__toggle" aria-controls="p-belts"></button><div id="p-belts" data-mm-panel></div></li>';
        Object.defineProperty(window, 'fetch', {
            configurable: true,
            value: async () => ({ ok: true, text: async () => `<div data-mm-for="${BAGS}">${BAGS_PANEL}<ul>${inner}</ul></div>` }),
        });
        const loaded = new Promise((resolve) => {
            nav.addEventListener('mm:loaded', resolve);
        });
        start(nav);

        click(element('#burger'));
        await loaded;

        assert.deepEqual(said(element('#belts-link'), ...LINK), ['-1', 'true']);
    });
});
