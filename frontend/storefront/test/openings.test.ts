/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu on a page tells the shop which submenus of its bar were opened: when the page is left, once, and only
 * while the visitor's choices allow it. The counting itself is proven beside its rules.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { start } from '../src/main.ts';
import { element } from './markup.ts';

const BAR = 'a'.repeat(40);
const PANELS = 'b'.repeat(40);
const ADDRESS = 'https://shop.test/mega_menu/click/index';
const ALLOWED = { statistics: true };

interface Post {
    readonly address: string;
    readonly body: unknown;
}

afterEach(async () => {
    ALLOWED.statistics = true;
    await GlobalRegistrator.unregister();
});

/** A menu whose item Bags holds a list with a submenu of its own, Totes. */
const menu = (): string => `
  <nav class="mm" data-mm="main-menu" data-mm-trigger="click" data-mm-mobile="accordion" data-mm-click='${JSON.stringify({
    menu: 8, store: 2, bar: BAR, url: '/mega_menu/click/index', guards: [{ api: 'shopChoices', category: 'statistics' }],
})}'>
    <script type="application/json" data-mm-config>{"hoverDelay":150,"barFrom":768,"submenus":null}</script>
    <ul class="mm__bar" id="bar">
      <li class="mm__item" data-mm-key="i_bags"><a class="mm__link" href="/bags.html" data-mm-link="i_bags">Bags</a>
        <button type="button" class="mm__toggle" id="open-bags" aria-expanded="false" aria-controls="p-bags"></button>
        <div class="mm__panel" id="p-bags" data-mm-panel>
          <div class="mm__head" data-mm-panel-hash="${PANELS}"></div>
          <ul class="mm__list"><li class="mm__item" data-mm-key="i_totes">
            <a class="mm__link" id="totes" href="/totes.html" data-mm-link="i_totes">Totes</a>
            <button type="button" class="mm__toggle" id="open-totes" aria-expanded="false" aria-controls="p-totes"></button>
            <div class="mm__panel" id="p-totes" data-mm-panel><div class="mm__head" data-mm-panel-hash="${PANELS}"></div></div>
          </li></ul>
        </div>
      </li>
    </ul>
  </nav>`;

/** A page of the shop with the menu started on it; answers what the page sends. */
function page(width = 1280): Post[] {
    GlobalRegistrator.register({ url: 'https://shop.test/home.html', width, height: 800 });
    document.body.innerHTML = menu();
    const posts: Post[] = [];
    window.fetch = async (address, init) => {
        posts.push({ address: String(address), body: JSON.parse(String(init?.body)) });
        return new Response(null, { status: 204 });
    };
    Object.defineProperty(window, 'shopChoices', {
        configurable: true,
        value: { allows: (category: string) => category === 'statistics' && ALLOWED.statistics },
    });
    start(element('nav.mm'));
    return posts;
}

/** The visitor goes to another tab or application, and comes back. */
function hideAndReturn(): void {
    for (const state of ['hidden', 'visible']) {
        Object.defineProperty(document, 'visibilityState', { configurable: true, value: state });
        document.dispatchEvent(new Event('visibilitychange'));
    }
}

const leave = (): void => {
    window.dispatchEvent(new Event('pagehide'));
};

/** A click of the visitor's own hand, which a script cannot make. */
function clickByHand(target: HTMLElement): void {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
    Object.defineProperty(event, 'isTrusted', { value: true });
    target.dispatchEvent(event);
}

const message = (openings: object, phone = false): Post => ({
    address: ADDRESS,
    body: { menu: 8, store: 2, bar: BAR, panel: PANELS, phone, openings },
});

describe('a page with the menu', () => {
    it('tells the shop which items of the bar were opened when it is hidden, and later only what is new', () => {
        const posts = page();

        element('#open-bags').click();
        element('#open-totes').click();
        const whileOpen = [...posts];
        hideAndReturn();
        leave();
        element('#open-bags').click();
        element('#open-bags').click();
        leave();

        assert.deepEqual([whileOpen, posts], [[], [message({ i_bags: [1, 0] }), message({ i_bags: [1, 0] })]]);
    });

    it('tells of a link used inside the submenu, beside the message of the click itself', () => {
        const posts = page(400);
        element('#open-bags').click();

        clickByHand(element('#totes'));
        leave();

        const click = { menu: 8, store: 2, bar: BAR, panel: PANELS, top: 'i_bags', link: 'i_totes', phone: true };
        assert.deepEqual(posts, [{ address: ADDRESS, body: click }, message({ i_bags: [1, 1] }, true)]);
    });

    it('never holds an opening the visitor had not allowed yet', () => {
        const posts = page();
        ALLOWED.statistics = false;
        element('#open-bags').click();
        ALLOWED.statistics = true;
        leave();
        const beforeAllowed = [...posts];

        element('#open-bags').click();
        element('#open-bags').click();
        leave();

        assert.deepEqual([beforeAllowed, posts], [[], [message({ i_bags: [1, 0] })]]);
    });

    it('drops what it holds when the visitor withdraws the permission before it is left', () => {
        const posts = page();
        element('#open-bags').click();
        ALLOWED.statistics = false;
        leave();
        ALLOWED.statistics = true;
        leave();
        const withdrawn = [...posts];

        element('#open-bags').click();
        element('#open-bags').click();
        leave();

        assert.deepEqual([withdrawn, posts], [[], [message({ i_bags: [1, 0] })]]);
    });

    it('tells what it holds before another menu takes the place of the old one', () => {
        const posts = page();
        const previous = element('nav.mm');
        element('#open-bags').click();
        const next = document.createElement('div');
        next.innerHTML = menu();
        const nav = next.querySelector('nav');
        assert.ok(nav !== null);

        previous.replaceWith(nav);
        document.dispatchEvent(new CustomEvent('mm:replace', { detail: { previous, nav } }));

        assert.deepEqual(posts, [message({ i_bags: [1, 0] })]);
    });

    it('counts nothing while the menu is edited', () => {
        const posts = page();
        element('nav.mm').setAttribute('data-mm-edit', '');
        element('#open-bags').click();
        element('nav.mm').removeAttribute('data-mm-edit');
        leave();
        const edited = [...posts];

        element('#open-bags').click();
        element('#open-bags').click();
        leave();

        assert.deepEqual([edited, posts], [[], [message({ i_bags: [1, 0] })]]);
    });
});
