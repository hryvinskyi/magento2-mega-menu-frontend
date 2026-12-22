/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The core started on the markup the server writes, in a browser's document: one case for each thing that holds
 * only once the rules, the document and the browser are put together — the attributes and texts the markup reads,
 * the focus, the events a visitor's keyboard and pointer raise, the panels filled from an answer, the current page,
 * and everything taken back when the core stops. The rules' own cases are proven beside the rules.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { start } from '../src/main.ts';

const PANEL = 'mm-main-menu-p-i_bags';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** The panel of Bags: its head, then two tabs over two panels, the first one shown. */
const BAGS_PANEL = `
    <div class="mm__head">
      <button type="button" class="mm__back">Back</button>
      <a class="mm__all mm__all--self" href="/bags.html">All Bags</a>
    </div>
    <ul class="mm__tabs" role="tablist">
      <li><a class="mm__tab" role="tab" id="tab-satchels" aria-controls="tabpanel-satchels" aria-selected="true" href="/bags/satchels.html">Satchels</a></li>
      <li><a class="mm__tab" role="tab" id="tab-totes" aria-controls="tabpanel-totes" aria-selected="false" href="/bags/totes.html">Totes</a></li>
    </ul>
    <div class="mm__tabpanel" role="tabpanel" id="tabpanel-satchels" aria-labelledby="tab-satchels"><a href="/bags/satchels/leather.html">Leather</a></div>
    <div class="mm__tabpanel" role="tabpanel" id="tabpanel-totes" aria-labelledby="tab-totes" hidden><a href="/bags/totes/canvas.html">Canvas</a></div>`;

/** An element the page must hold. */
function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found !== null, `the page holds ${selector}`);
    return found;
}

/** A browser page at the address and width given, holding the menu as the server writes it; answers its nav. */
function page(options: {
    readonly url?: string;
    readonly width?: number;
    readonly config?: string;
    readonly emptyPanels?: boolean;
    readonly burger?: boolean;
    readonly marked?: boolean;
} = {}): HTMLElement {
    GlobalRegistrator.register({ url: options.url ?? 'https://shop.test/home.html', width: options.width ?? 1280, height: 800 });
    const config = options.config ?? '{"hoverDelay":150,"barFrom":768,"submenus":null}';
    const empty = options.emptyPanels === true;
    document.body.innerHTML = `
      <a id="elsewhere" href="/elsewhere.html">Elsewhere</a>
      <nav class="mm" aria-label="Main menu" data-mm="main-menu" data-mm-trigger="hover" data-mm-mobile="drill" data-mm-anim="fade">
        <script type="application/json" data-mm-config>${config}</script>
        ${options.burger === false ? '' : '<button type="button" class="mm__burger" aria-expanded="false" aria-controls="mm-main-menu-bar"><span class="mm__sr">Menu</span></button>'}
        <ul class="mm__bar" id="mm-main-menu-bar">
          <li class="mm__item" data-mm-part="i_bags" data-mm-key="i_bags">
            <a class="mm__link" href="/bags.html" data-mm-target="c12"${options.marked === true ? ' aria-current="page"' : ''}>Bags</a>
            <button type="button" class="mm__toggle" aria-expanded="false" aria-controls="${PANEL}">
              <span class="mm__sr" data-mm-show="Show Bags submenu" data-mm-hide="Hide Bags submenu">Show Bags submenu</span>
            </button>
            <div class="mm__panel mm__panel--mega" id="${PANEL}" data-mm-panel${empty ? ' data-mm-empty' : ''}>${empty ? '' : BAGS_PANEL}</div>
          </li>
          <li class="mm__item" data-mm-part="i_sale" data-mm-key="i_sale"><a class="mm__link" href="/sale.html">Sale</a></li>
        </ul>
      </nav>`;
    return element('nav.mm');
}

function press(target: HTMLElement, key: string): KeyboardEvent {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true });
    target.dispatchEvent(event);
    return event;
}

function pointOver(target: HTMLElement): void {
    target.dispatchEvent(new PointerEvent('pointerover', { bubbles: true, pointerType: 'mouse' }));
}

/** Clicks with the main button, holding Control when asked; answers the event. */
function click(target: HTMLElement, init: { readonly ctrlKey?: boolean; readonly clientY?: number } = {}): MouseEvent {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
    target.dispatchEvent(event);
    return event;
}

describe('the core on the server-written menu', () => {
    it('marks the menu ready, and a control opens its submenu saying it now hides it, and closes it again', () => {
        const nav = page();
        const toggle = element('.mm__toggle');
        const item = element('[data-mm-key="i_bags"]');
        const sr = element('.mm__toggle .mm__sr');

        start(nav);
        toggle.click();

        assert.equal(nav.hasAttribute('data-mm-ready'), true);
        assert.equal(toggle.getAttribute('aria-expanded'), 'true');
        assert.equal(item.hasAttribute('data-mm-open'), true);
        assert.equal(sr.textContent, 'Hide Bags submenu');
        toggle.click();
        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        assert.equal(item.hasAttribute('data-mm-open'), false);
        assert.equal(sr.textContent, 'Show Bags submenu');
    });

    it('closes the submenu on Escape and puts the focus back on its control', () => {
        const nav = page();
        const toggle = element('.mm__toggle');
        start(nav);
        toggle.click();
        const link = element('#tabpanel-satchels a');
        link.focus();

        press(link, 'Escape');

        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        assert.equal(document.activeElement, toggle);
    });

    it('closes the submenu on a click outside the menu, and when the focus leaves the menu', () => {
        const nav = page();
        const toggle = element('.mm__toggle');
        const elsewhere = element('#elsewhere');
        start(nav);

        toggle.click();
        elsewhere.click();
        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        toggle.click();
        elsewhere.focus();

        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    });

    it('shows the panel of the tab pointed at and hides the other, and an arrow key moves on with the focus', () => {
        const nav = page();
        start(nav);
        element('.mm__toggle').click();
        const satchels = element('#tab-satchels');
        const totes = element('#tab-totes');

        pointOver(totes);
        assert.equal(totes.getAttribute('aria-selected'), 'true');
        assert.equal(satchels.getAttribute('aria-selected'), 'false');
        assert.equal(element('#tabpanel-totes').hidden, false);
        assert.equal(element('#tabpanel-satchels').hidden, true);
        const arrow = press(totes, 'ArrowLeft');

        assert.equal(satchels.getAttribute('aria-selected'), 'true');
        assert.equal(element('#tabpanel-totes').hidden, true);
        assert.equal(document.activeElement, satchels);
        assert.equal(arrow.defaultPrevented, true);
    });

    it('shows the panel of the tab clicked and stays on the page, and leaves a click for a new tab to the browser', () => {
        const nav = page();
        start(nav);
        element('.mm__toggle').click();
        const totes = element('#tab-totes');
        const satchels = element('#tab-satchels');

        const plain = click(totes);
        const forNewTab = click(satchels, { ctrlKey: true });

        assert.deepEqual(
            {
                'the tab clicked is selected': totes.getAttribute('aria-selected'),
                'its panel is hidden': element('#tabpanel-totes').hidden,
                'the click stays on the page': plain.defaultPrevented,
                'the click for a new tab stays on the page': forNewTab.defaultPrevented,
            },
            {
                'the tab clicked is selected': 'true',
                'its panel is hidden': false,
                'the click stays on the page': true,
                'the click for a new tab stays on the page': false,
            },
        );
    });

    it('closes the submenu on a click on the shade the open panel casts below the menu, and not on the bar', () => {
        const nav = page();
        const toggle = element('.mm__toggle');
        nav.getBoundingClientRect = () => new DOMRect(0, 100, 1280, 48);
        start(nav);
        toggle.click();

        click(nav, { clientY: 120 });
        const afterTheBar = toggle.getAttribute('aria-expanded');
        click(nav, { clientY: 700 });

        assert.deepEqual([afterTheBar, toggle.getAttribute('aria-expanded')], ['true', 'false']);
    });

    it('opens the submenu of an item inside an open one when the pointer rests on the item', async () => {
        const nav = page({ config: '{"hoverDelay":0,"barFrom":768,"submenus":null}' });
        element(`#${PANEL}`).innerHTML = '<ul class="mm__list"><li class="mm__item" id="inner">'
            + '<a class="mm__link" href="/bags/totes.html">Totes</a>'
            + '<button type="button" class="mm__toggle" aria-expanded="false" aria-controls="mm-inner"></button>'
            + '<div class="mm__panel mm__panel--drop" id="mm-inner" data-mm-panel></div></li></ul>';
        start(nav);
        element('.mm__toggle').click();

        pointOver(element('#inner > .mm__link'));
        await new Promise((resolve) => {
            setTimeout(resolve, 20);
        });

        assert.deepEqual(
            [element('[data-mm-key="i_bags"]'), element('#inner')].map((item) => item.hasAttribute('data-mm-open')),
            [true, true],
        );
    });

    it('opens the drawer from the menu button on a narrow screen, and a control makes its submenu the screen', () => {
        const nav = page({ width: 390 });
        const burger = element('.mm__burger');
        start(nav);

        burger.click();
        element('.mm__toggle').click();

        assert.equal(nav.getAttribute('data-mm-drawer'), 'open');
        assert.equal(burger.getAttribute('aria-expanded'), 'true');
        assert.equal(element('[data-mm-key="i_bags"]').hasAttribute('data-mm-screen'), true);
    });

    it('opens and closes the drawer a theme brings when its adapter says so', () => {
        const nav = page({ width: 390, burger: false });
        const menu = start(nav);

        menu.setDrawer(true);
        assert.equal(nav.getAttribute('data-mm-drawer'), 'open');
        menu.setDrawer(false);

        assert.equal(nav.hasAttribute('data-mm-drawer'), false);
    });

    it('marks the link to the page being viewed when the server marked none', () => {
        const nav = page({ url: 'https://shop.test/sale.html#top' });

        start(nav);

        assert.equal(element('a[href="/sale.html"]').getAttribute('aria-current'), 'page');
        assert.equal(element('a[href="/bags.html"]').hasAttribute('aria-current'), false);
    });

    it('leaves the link the server marked as the current page alone', () => {
        const nav = page({ url: 'https://shop.test/sale.html', marked: true });

        start(nav);

        assert.equal(element('a[href="/sale.html"]').hasAttribute('aria-current'), false);
    });

    it('takes back every listener and its ready mark when it stops', () => {
        const nav = page();
        const toggle = element('.mm__toggle');
        const menu = start(nav);

        menu.stop();
        toggle.click();

        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        assert.equal(nav.hasAttribute('data-mm-ready'), false);
    });
});

describe('the core on a menu whose submenus are not in the page', () => {
    const CONFIG = '{"hoverDelay":150,"barFrom":768,"submenus":{"url":"/mega-menu/submenus?m=main-menu","key":"k1"}}';
    const ANSWER = `<div data-mm-for="${PANEL}"><a class="mm__link" href="/bags/totes.html">Totes</a></div>`;

    /** Holds every address the page asks, answering each with the given text. */
    function answering(html: string): string[] {
        const asked: string[] = [];
        Object.defineProperty(window, 'fetch', {
            configurable: true,
            value: async (url: string) => {
                asked.push(String(url));
                return { ok: true, text: async () => html };
            },
        });
        return asked;
    }

    it('asks for them when the pointer enters the bar, moves them into their panels and hands the panels on', async () => {
        const nav = page({ url: 'https://shop.test/bags/totes.html#reviews', config: CONFIG, emptyPanels: true });
        const panel = element(`#${PANEL}`);
        const asked = answering(ANSWER);
        const handed: (readonly HTMLElement[])[] = [];
        const announced = new Promise<unknown>((resolve) => {
            nav.addEventListener('mm:loaded', (event) => {
                resolve(event instanceof CustomEvent ? event.detail : null);
            });
        });
        start(nav, { submenusInserted: (panels) => handed.push(panels) });

        pointOver(element('.mm__bar .mm__link'));
        const detail = await announced;

        assert.deepEqual(asked, ['https://shop.test/mega-menu/submenus?m=main-menu']);
        assert.equal(panel.querySelector('a')?.getAttribute('href'), '/bags/totes.html');
        assert.equal(panel.hasAttribute('data-mm-empty'), false);
        assert.equal(nav.hasAttribute('data-mm-loading'), false);
        assert.deepEqual(handed, [[panel]]);
        assert.deepEqual(detail, { panels: [panel] });
        assert.equal(panel.querySelector('a')?.getAttribute('aria-current'), 'page');
    });

    it('fills a panel in place of the head the page printed in it, and keeps the focus on the same control', async () => {
        const nav = page({ config: CONFIG, emptyPanels: true });
        const panel = element(`#${PANEL}`);
        panel.innerHTML = BAGS_PANEL;
        const [printed] = Array.from(panel.children);
        answering(`<div data-mm-for="${PANEL}">${BAGS_PANEL}</div>`);
        const loaded = new Promise<void>((resolve) => {
            nav.addEventListener('mm:loaded', () => resolve());
        });
        start(nav);

        element(`#${PANEL} .mm__back`).focus();
        await loaded;

        assert.equal(panel.querySelectorAll('.mm__head').length, 1);
        assert.equal(printed?.isConnected, false);
        assert.equal(document.activeElement, element(`#${PANEL} .mm__back`));
    });

    it('marks the links moved in that lead where the link the server marked leads, and no other', async () => {
        const nav = page({ url: 'https://shop.test/bags.html', config: CONFIG, emptyPanels: true, marked: true });
        answering(`<div data-mm-for="${PANEL}">`
            + '<a class="mm__all" href="/bags.html">All Bags</a>'
            + '<a class="mm__link" href="/bags.html" data-mm-target="c12">Bags</a>'
            + '<a class="mm__link" href="/bags/totes.html" data-mm-target="c13">Totes</a></div>');
        const loaded = new Promise<void>((resolve) => {
            nav.addEventListener('mm:loaded', () => resolve());
        });
        start(nav);

        pointOver(element('.mm__bar .mm__link'));
        await loaded;

        assert.deepEqual(
            Array.from(element(`#${PANEL}`).querySelectorAll('a')).map((link) => link.getAttribute('aria-current')),
            [null, 'page', null]
        );
    });

    it('asks for them when another script asks the menu by its event', () => {
        const nav = page({ config: CONFIG, emptyPanels: true });
        const asked = answering(ANSWER);
        const menu = start(nav);

        nav.dispatchEvent(new CustomEvent('mm:load'));
        menu.stop();

        assert.equal(asked.length, 1);
    });

    it('never asks an address of another origin', async () => {
        const nav = page({
            config: '{"hoverDelay":150,"barFrom":768,"submenus":{"url":"https://elsewhere.test/submenus","key":"k1"}}',
            emptyPanels: true,
        });
        const asked = answering(ANSWER);
        start(nav);

        nav.dispatchEvent(new CustomEvent('mm:load'));
        await new Promise((resolve) => {
            setTimeout(resolve, 0);
        });

        assert.deepEqual(asked, []);
    });
});
