/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The frame that shows figures on the menu: each figure stands on the link its keys name, the screen around the
 * frame alone decides what is open, a bar item a person clicks is named to that screen, and a menu drawn anew
 * carries the same figures.
 */
import assert from 'node:assert/strict';
import { afterEach, it, type TestContext } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import {
    barItemPicked, drawn, figures, mode, open, outline, phone, ready, show, submenuShown, type Figure,
    type ToThePreview,
} from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { FakeScheduler } from '../../test/menu-fakes.ts';
import { start } from '../main.ts';
import { editing } from './editing.ts';
import { startReporting } from './reporting.ts';

const origin = 'https://admin.test';
const settle = () => new Promise<void>((done) => setTimeout(done, 0));

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

/** An item of the bar named after its click key; `title` is its own link or heading. */
function item(key: string, title: string, panel: string): string {
    return `<li class="mm__item" data-mm-part="part-${key}" data-mm-key="${key}">${title}
        <button class="mm__toggle" aria-controls="panel-${key}" aria-expanded="false"></button>
        <div class="mm__panel" data-mm-panel id="panel-${key}">${panel}</div></li>`;
}

const link = (key: string, name = 'mm__link'): string => `<a class="${name}" href="/${key}" data-mm-link="${key}">${key}</a>`;

const tab = (key: string, first: boolean): string => `<li><a class="mm__tab" role="tab" id="tab-${key}" href="/${key}"
    data-mm-link="${key}" aria-controls="pane-${key}" aria-selected="${first}">${key}</a></li>`;

const pane = (key: string, first: boolean): string => `<div class="mm__tabpanel" role="tabpanel" id="pane-${key}"
    ${first ? '' : 'hidden'}><div class="mm__col" data-mm-part="column-${key}"></div>
    ${link(key, 'mm__more')}</div>`;

/** Bags with a list, New with tabs, and About, a heading that leads nowhere; `tabs` in the order they are written. */
function markup(tabs: readonly string[] = ['totes', 'wallets']): string {
    const written = (write: (key: string, first: boolean) => string): string =>
        tabs.map((key, index) => write(key, index === 0)).join('');
    return `<nav class="mm" data-mm="main"><ul class="mm__bar">
        ${item('bags', link('bags'), `<ul class="mm__links"><li>${link('satchels')}</li><li>${link('belts')}</li></ul>
            <a class="mm__card" href="/p7" data-mm-link="shelf:p7"><img alt=""><span class="mm__name">Tote</span></a>`)}
        ${item('new', link('new'), `<ul class="mm__tabs" role="tablist">${written(tab)}</ul>${written(pane)}`)}
        ${item('about', '<span class="mm__link">About</span>', `<ul class="mm__list"><li>${link('team')}</li></ul>`)}
        </ul></nav>`;
}

function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found, selector);
    return found;
}

function frame(context: TestContext) {
    GlobalRegistrator.register({ url: 'https://shop.test/preview', width: 1280 });
    document.body.innerHTML = `<header>Header</header>${markup()}<script data-mm-editor="${origin}"></script>`;
    const timers = new FakeScheduler();
    const later = window.setTimeout.bind(window);
    context.mock.method(window, 'setTimeout', (run: () => void, ms: number) => {
        timers.after(ms, run);
        return 1;
    });
    start(element('nav'));
    window.setTimeout = later;
    const told: unknown[] = [];
    const editor = { postMessage(message: unknown) { told.push(message); } };
    const config = { fragmentAddress: '/fragment', addBlock: 'Add a block', expired: false };
    startReporting(document, editor, (reports) => editing(window, config, reports));
    function post(data: ToThePreview): void {
        const event = new MessageEvent('message', { data, origin });
        Object.defineProperty(event, 'source', { value: editor });
        window.dispatchEvent(event);
    }
    async function redraw(tabs: readonly string[]): Promise<void> {
        window.fetch = () => Promise.resolve(Response.json({ nav: markup(tabs), hidden: [], styles: '.draft {}' }));
        window.requestAnimationFrame = (paint) => {
            paint(0);
            return 1;
        };
        post(show('next'));
        await settle();
        await settle();
    }
    return { told, post, redraw, timers };
}

const figure = (top: string, on: string, text: string, share: number | null = null): Figure =>
    ({ top, link: on, text, share });

/** Every figure that is drawn: the class and the key of what holds it, its text, and how much of a row is shaded. */
const standing = (): readonly (readonly string[])[] =>
    Array.from(document.querySelectorAll<HTMLElement>('[data-mm-figure]'), (drawnFigure) => {
        const holder = drawnFigure.parentElement;
        return [
            holder?.className ?? '', holder?.getAttribute('data-mm-link') ?? '', drawnFigure.textContent ?? '',
            holder?.style.getPropertyValue('--mm-figure-length') ?? '',
        ];
    });

const openItems = (): readonly (string | null)[] =>
    Array.from(document.querySelectorAll('[data-mm-open]'), (opened) => opened.getAttribute('data-mm-key'));

it('stands each figure on the one link its keys name, and replaces the figures before it', (context) => {
    const { post } = frame(context);
    post(figures('bags', [
        figure('bags', 'bags', '2,398'),
        figure('bags', 'satchels', '1,567', 0.674),
        figure('bags', 'belts', '4', 0.001),
        figure('bags', 'shelf:p7', '367'),
        figure('new', 'wallets', '260', 1),
        figure('about', 'about', '58'),
        figure('new', 'satchels', '9', 0.5),
        figure('gone', 'gone', '9', 0.5),
    ]));
    assert.deepEqual(standing(), [
        ['mm__link', 'bags', '2,398', ''],
        ['mm__link', 'satchels', '1,567', '67%'],
        ['mm__link', 'belts', '4', '3%'],
        ['mm__card', 'shelf:p7', '367', ''],
        ['mm__tab', 'wallets', '260', '100%'],
    ]);
    post(figures('bags', [figure('bags', 'belts', '12', 1)]));
    assert.deepEqual(standing(), [['mm__link', 'belts', '12', '100%']]);
    assert.equal(element('[data-mm-link="satchels"]').style.getPropertyValue('--mm-figure-length'), '');
    assert.ok(element('nav').hasAttribute('data-mm-figures'));
    post(figures('bags', []));
    assert.deepEqual(standing(), []);
    assert.ok(!element('nav').hasAttribute('data-mm-figures'), 'with no figure the menu looks as the shop draws it');
    assert.deepEqual(openItems(), ['bags']);
});

it('lets only the figures’ own message decide what is open, and draws nothing of the editor', (context) => {
    const { post, timers } = frame(context);
    post(outline('part-bags', 'Bags'));
    assert.ok(document.querySelector('[data-mm-add]') && document.querySelector('[data-mm-selected]'));
    post(figures('bags', []));
    const point = (target: Element, name: string): void => {
        target.dispatchEvent(new PointerEvent(name, { bubbles: name === 'pointerover', pointerType: 'mouse' }));
        timers.advance(1000);
    };
    point(element('[data-mm-key="new"] > .mm__link'), 'pointerover');
    point(element('nav'), 'pointerleave');
    element('nav').dispatchEvent(new KeyboardEvent('keydown', { bubbles: true, key: 'Escape' }));
    element('header').click();
    element('header').dispatchEvent(new FocusEvent('focusin', { bubbles: true }));
    element('[data-mm-key="bags"] > .mm__toggle').click();
    post(open('part-new'));
    post(mode('try'));
    post(mode('edit'));
    post(phone({ view: 'part', partId: 'part-new' }));
    assert.deepEqual(openItems(), ['bags']);
    post(outline('part-bags', 'Bags'));
    assert.equal(document.querySelector('[data-mm-edit],[data-mm-try],[data-mm-add],[data-mm-selected],[data-mm-label]'), null);
    post(figures('new', []));
    assert.deepEqual(openItems(), ['new']);
    post(figures(null, []));
    assert.deepEqual(openItems(), []);
});

it('names the bar item a person clicks, shows the tab they click, and leads nowhere', async (context) => {
    const { post, told } = frame(context);
    post(figures('new', [figure('about', 'team', '3', 1)]));
    await settle();
    assert.deepEqual(told, [ready(), submenuShown('part-new')]);
    const travels = (selector: string): boolean =>
        element(selector).dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
    assert.equal(travels('#tab-wallets'), false);
    await settle();
    assert.ok(!element('#pane-wallets').hidden && element('#pane-totes').hidden);
    assert.equal(travels('#pane-wallets .mm__more'), false);
    assert.equal(told.length, 2, 'a tab and a link of a panel are the frame’s own business');
    assert.equal(travels('[data-mm-key="bags"] > .mm__link'), false);
    travels('[data-mm-key="about"] > .mm__toggle');
    await settle();
    assert.deepEqual(told.slice(2), [barItemPicked('bags'), barItemPicked('about')]);
    assert.deepEqual(openItems(), ['new'], 'the screen answers a pick with figures of its own');
});

it('carries the figures, the open submenu, its tab and its looks onto a menu drawn anew', async (context) => {
    const { post, told, redraw } = frame(context);
    post(figures('new', [figure('new', 'wallets', '260', 1)]));
    const looks = document.adoptedStyleSheets.at(-1);
    assert.ok(looks);
    element('#tab-wallets').click();
    await redraw(['belts', 'wallets']);
    assert.deepEqual(told.at(-1), drawn('next', 'shown'));
    assert.deepEqual(standing(), [['mm__tab', 'wallets', '260', '100%']]);
    assert.deepEqual(openItems(), ['new']);
    assert.ok(!element('#pane-wallets').hidden && element('#pane-belts').hidden);
    assert.equal(document.querySelector('[data-mm-edit],[data-mm-add]'), null);
    await redraw(['wallets']);
    assert.equal(document.adoptedStyleSheets.length, 2, 'the draft’s styles and the figures’ own');
    assert.equal(document.adoptedStyleSheets.at(-1), looks, 'the figures’ own come after the draft’s');
});
