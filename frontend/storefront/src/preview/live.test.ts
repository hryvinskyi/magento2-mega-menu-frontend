/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { DetachedWindowAPI } from 'happy-dom';
import {
    addBlockAsked, cancel, drawn, mode, open, outline, partClicked, partsHidden, phone, ready, readFromThePreview,
    show, submenuShown, type ToThePreview,
} from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { start } from '../main.ts';
import { startOnTheme } from '../requirejs/start-on-theme.ts';
import { FakeScheduler } from '../../test/menu-fakes.ts';

const editorOrigin = 'https://editor.test';
const address = 'https://shop.test/fragment?store=3';
let load = 0;

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

function markup(title: string, mobile = 'drill'): string {
    return `<nav class="mm" data-mm="main" data-mm-mobile="${mobile}">
        <ul class="mm__bar"><li class="mm__item" data-mm-part="bags">
            <a class="mm__link" href="/bags">${title}</a>
            <button class="mm__toggle" aria-controls="panel-${title}" aria-expanded="false"></button>
            <div class="mm__panel" data-mm-panel id="panel-${title}">
                <div class="mm__col" data-mm-part="empty"> </div>
                <div class="mm__col" data-mm-part="filled">
                    <div class="mm__block" data-mm-part='a"]'>New in</div>
                </div>
            </div>
        </li></ul></nav>`;
}

function element(selector: string): HTMLElement {
    const node = document.querySelector<HTMLElement>(selector);
    assert.ok(node, selector);
    return node;
}

interface Request {
    url: string;
    options: RequestInit;
    respond(response: Response): void;
}

interface Loaded {
    readonly mobile?: string;
    readonly width?: number;
    readonly expired?: boolean;
    readonly fragmentAddress?: string;
    readonly hidden?: readonly string[];
}

async function frame({ mobile = '', width = mobile ? 390 : 1280, expired = false, fragmentAddress = address, hidden }: Loaded = {}) {
    GlobalRegistrator.register({
        width, height: 800, url: 'https://shop.test/preview?draft=initial',
    });
    const config = { editorOrigin, fragmentAddress, expired, addBlock: 'Block hinzufügen' };
    document.body.innerHTML = `
        <button data-action="toggle-nav"></button>
        <style>.theme { color: blue }</style><style data-mm-own>nav {color:red}</style>
        <div class="nav-sections">${markup('Original', mobile)}</div>
        ${hidden === undefined ? '' : `<script type="application/json" data-mm-hidden>${JSON.stringify(hidden)}</script>`}
        <script type="application/json" data-mm-preview>${JSON.stringify(config)}</script>
        <template data-mm-glyph="add"><svg><path></path></svg></template>
        <script data-mm-editor="${editorOrigin}"></script>`;
    const previous = element('nav');
    const timers = new FakeScheduler();
    if (mobile) {
        startOnTheme(previous, { start });
    } else {
        start(previous);
    }
    const told: unknown[] = [];
    const requests: Request[] = [];
    Object.defineProperty(window.parent, 'postMessage', { configurable: true, value(message: unknown, origin: string) {
        assert.equal(origin, editorOrigin);
        told.push(message);
    } });
    window.fetch = (url, options = {}) => new Promise<Response>((respond) => {
        requests.push({ url: String(url), options, respond });
    });
    const paints: FrameRequestCallback[] = [];
    window.requestAnimationFrame = (paint) => paints.push(paint);
    await import('../preview.ts?load=' + ++load);
    function post(data: ToThePreview): void {
        const event = new MessageEvent('message', { data, origin: editorOrigin });
        Object.defineProperty(event, 'source', { value: window.parent });
        window.dispatchEvent(event);
    }
    function request(index = 0): Request {
        const pending = requests[index];
        assert.ok(pending, 'the frame asked for the fragment');
        return pending;
    }
    async function answer(index: number, title: string): Promise<void> {
        request(index).respond(Response.json({
            nav: markup(title, mobile), hidden: [title], styles: 'nav {color:green}',
        }));
        await settled();
    }
    function paint(): void {
        const next = paints.shift();
        assert.ok(next, 'the parsed menu awaits paint');
        next(0);
    }
    return { previous, told, post, request, requests, answer, paint, paints, timers };
}

const settled = () => new Promise<void>((done) => setTimeout(done, 0));

it('swaps twice in place, keeping the open part, outline and only the latest draft styles', async () => {
    const { previous, told, post, request, answer, paint } = await frame();
    const theme = new CSSStyleSheet();
    document.adoptedStyleSheets = [theme];
    post(open('bags'));
    post(outline('a"]', 'Links'));
    post(show('first'));
    assert.equal(request().url, address + '&draft=first');
    assert.equal(request().options.mode, 'same-origin');
    await answer(0, 'First');
    assert.ok(previous.isConnected, 'the old menu stays until paint');
    paint();
    assert.ok(!previous.hasAttribute('data-mm-ready'), 'the adapter stopped the old menu');
    assert.equal(element('nav[data-mm-ready] .mm__link').textContent, 'First');
    assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'true');
    assert.ok(element('.mm__block').textContent?.includes('Links'));
    assert.equal(document.querySelectorAll('style').length, 1);
    assert.ok(element('style').textContent?.includes('.theme'));
    const first = document.adoptedStyleSheets[1];
    assert.ok(first && first.cssRules[0]?.cssText.includes('green'));
    assert.deepEqual(told.slice(-2), [partsHidden(['First']), drawn('first', 'shown')]);
    post(show('second'));
    await answer(1, 'Second');
    paint();
    assert.ok(document.adoptedStyleSheets.includes(theme) && !document.adoptedStyleSheets.includes(first));
    assert.deepEqual(told.slice(-2), [partsHidden(['Second']), drawn('second', 'shown')]);
    element('.mm__toggle').click();
    await settled();
    assert.deepEqual(told.at(-1), submenuShown(null));
    element('.mm__toggle').click();
    await settled();
    assert.deepEqual(told.at(-1), submenuShown('bags'));
    assert.equal(told.filter((message) => readFromThePreview(message)?.type === 'ready').length, 1);
});

it('cancels the older request and ignores both a late answer and a superseded paint', async () => {
    const { post, request, answer, paint, paints, told } = await frame();
    post(show('slow'));
    post(show('waiting'));
    assert.equal(request().options.signal?.aborted, true);
    await answer(1, 'Waiting');
    const stale = paints[0];
    assert.ok(stale);
    post(show('newest'));
    stale(0);
    assert.equal(element('.mm__link').textContent, 'Original');
    paints.length = 0;
    await answer(2, 'Newest');
    paint();
    await answer(0, 'Slow');
    for (const late of paints) late(0);
    assert.equal(element('.mm__link').textContent, 'Newest');
    assert.deepEqual(told, [ready(), partsHidden(['Newest']), drawn('newest', 'shown')]);
});

it('aborts a pending fragment as soon as editing resumes, before another draft exists', async () => {
    const { post, request, told } = await frame();
    post(show('pending'));
    post(cancel());
    assert.equal(request().options.signal?.aborted, true);
    request().respond(new Response(null, { status: 410 }));
    await settled();
    assert.deepEqual(told, [ready()]);
});

it('discards a cancelled paint and its reports while leaving the next draft usable', async () => {
    const { post, answer, paint, told } = await frame();
    post(show('queued'));
    await answer(0, 'Queued');
    post(cancel());
    paint();
    assert.equal(element('.mm__link').textContent, 'Original');
    post(show('current'));
    await answer(1, 'Current');
    paint();
    assert.equal(element('.mm__link').textContent, 'Current');
    assert.deepEqual(told, [ready(), partsHidden(['Current']), drawn('current', 'shown')]);
});

it('reports an expired full load immediately after ready', async () => {
    assert.deepEqual((await frame({ expired: true })).told, [ready(), drawn('initial', 'expired')]);
});

it('keeps the working menu through expiry, refusal, malformed data and missing navigation', async () => {
    const { previous, post, request, told } = await frame();
    const failures = [
        new Response(null, { status: 410 }), new Response(null, { status: 404 }),
        Response.json({ nav: markup('Wrong'), styles: '', hidden: [1] }),
        Response.json({ nav: '<p>Missing</p>', styles: '', hidden: [] }),
    ];
    for (const [index, response] of failures.entries()) {
        post(show(String(index)));
        request(index).respond(response);
        await settled();
        assert.deepEqual(told.at(-1), drawn(String(index), index === 0 ? 'expired' : 'refused'));
        assert.ok(previous.isConnected);
    }
});

it('draws nothing again when the page was loaded with the draft that is asked for', async () => {
    const { previous, post, told, requests, answer, paint } = await frame({ hidden: ['sale'] });
    told.length = 0;
    post(show('initial'));
    await settled();
    assert.equal(requests.length, 0);
    assert.ok(previous.isConnected);
    assert.deepEqual(told, [partsHidden(['sale']), drawn('initial', 'shown')]);
    post(show('newer'));
    await answer(0, 'Newer');
    paint();
    assert.equal(element('.mm__link').textContent, 'Newer');
    post(show('initial'));
    assert.equal(requests.length, 2, 'the page no longer shows the draft it was loaded with');
});

it('asks for the draft of a page that was loaded without it', async () => {
    const { post, requests } = await frame({ expired: true });
    post(show('initial'));
    assert.equal(requests.length, 1);
});

it('leaves the menu on the screen when the newer draft reads the same, and reports what the visit is not shown', async () => {
    const { post, request, answer, paint, told } = await frame();
    post(show('first'));
    await answer(0, 'Same');
    paint();
    const shown = element('nav');
    post(show('second'));
    request(1).respond(Response.json({ nav: markup('Same', ''), hidden: ['sale'], styles: 'nav {color:green}' }));
    await settled();
    paint();
    assert.ok(shown.isConnected);
    assert.deepEqual(told.slice(-2), [partsHidden(['sale']), drawn('second', 'shown')]);
    post(show('third'));
    request(2).respond(Response.json({ nav: markup('Same', ''), hidden: [], styles: 'nav {color:blue}' }));
    await settled();
    paint();
    assert.ok(!shown.isConnected, 'a change of the styles alone is a change');
});

it('keeps a picture that is already on the screen and loads only the one that is new', async () => {
    const { post, request, paint } = await frame();
    const bags = '<img src="/media/bags.jpg" alt="Bags">';
    const pictured = (title: string, pictures: string): string => markup(title).replace('New in', pictures);
    post(show('first'));
    request(0).respond(Response.json({ nav: pictured('First', bags), hidden: [], styles: '' }));
    await settled();
    paint();
    const picture = element('img');
    post(show('second'));
    request(1).respond(Response.json({
        nav: pictured('Second', '<img src="/media/hats.jpg" alt="Hats">' + bags), hidden: [], styles: '',
    }));
    await settled();
    paint();
    const [hats, kept] = document.querySelectorAll('nav img');
    assert.equal(element('.mm__link').textContent, 'Second');
    assert.equal(hats?.getAttribute('alt'), 'Hats');
    assert.ok(kept === picture, 'the picture is the one that was on the screen');
});

it('keeps a list where it was scrolled to', async () => {
    const { post, answer, paint } = await frame();
    element('[data-mm-panel]').scrollTop = 120;
    post(show('first'));
    await answer(0, 'First');
    paint();
    assert.equal(element('.mm__link').textContent, 'First');
    assert.equal(element('[data-mm-panel]').scrollTop, 120);
});

it('brings a chosen part into view once, a new one as soon as the draft that has it is drawn', async () => {
    const { post, request, paint } = await frame();
    const page = document.scrollingElement;
    assert.ok(page);
    Object.defineProperty(page, 'clientHeight', { value: 600 });
    HTMLElement.prototype.getBoundingClientRect = () => new DOMRect(0, 700, 300, 100);
    Object.defineProperty(HTMLElement.prototype, 'getClientRects', { value: () => [new DOMRect(0, 700, 300, 100)] });
    post(outline('added', ''));
    post(show('first'));
    request().respond(Response.json({
        nav: markup('First').replace('data-mm-part="empty"', 'data-mm-part="added"'), hidden: [], styles: '',
    }));
    await settled();
    assert.equal(page.scrollTop, 0);
    paint();
    assert.equal(page.scrollTop, 240);
    page.scrollTop = 0;
    post(outline('added', ''));
    assert.equal(page.scrollTop, 0, 'the same part again leaves the page where the person scrolled it');
});

it('refuses to send the draft to a fragment address outside the shop', async () => {
    const { requests, told, post } = await frame({ fragmentAddress: 'https://elsewhere.test/fragment' });
    post(show('new'));
    await settled();
    assert.deepEqual(told.at(-1), drawn('new', 'refused'));
    assert.equal(requests.length, 0);
});

it('abandons a pending show on leaving the page', async () => {
    const { post, request } = await frame();
    post(show('leaving'));
    window.dispatchEvent(new Event('pagehide'));
    assert.equal(request().options.signal?.aborted, true);
});

it('aborts the fragment after ten seconds and reports refusal once', async (context) => {
    const { post, request, timers, told } = await frame();
    context.mock.method(AbortSignal, 'timeout', (ms: number) => {
        const deadline = new AbortController();
        timers.after(ms, () => deadline.abort());
        return deadline.signal;
    });
    post(show('pending'));
    const signal = request().options.signal;
    timers.advance(9999);
    assert.equal(signal?.aborted, false);
    timers.advance(1);
    assert.equal(signal?.aborted, true);
    await settled();
    assert.deepEqual(told, [ready(), drawn('pending', 'refused')]);
});

it('draws the given label literally, opens idempotently and clears both on request', async () => {
    const { post } = await frame();
    post(open('bags'));
    post(open('bags'));
    post(outline('a"]', '<em>Links</em>'));
    assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'true');
    assert.ok(element('.mm__block').textContent?.includes('<em>Links</em>'));
    assert.ok(!document.querySelector('em'));
    post(outline(null, ''));
    post(open(null));
    assert.equal(element('.mm__block').textContent, 'New in');
    assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'false');
});

it('frames each item a chosen group puts in the bar, not those under them, and an outlined column says nothing', async () => {
    const { post } = await frame();
    element('.mm__bar').insertAdjacentHTML('beforeend', ['Men', 'Women'].map((name) =>
        `<li class="mm__item" data-mm-part="group"><a class="mm__link" href="/">${name}</a><div><ul>
            <li class="mm__item" data-mm-part="group"><a class="mm__link" href="/">Tops</a></li></ul></div></li>`).join(''));
    const framed = () => [...document.querySelectorAll('[data-mm-selected]')]
        .map((one) => [one.textContent, one.querySelectorAll('[data-mm-frame]').length, one.querySelectorAll('[data-mm-label]').length]);
    post(outline('group', ''));
    assert.deepEqual(framed(), [['Men', 1, 0], ['Women', 1, 0]]);
    post(outline('filled', ''));
    assert.deepEqual(framed().map(([, ...signs]) => signs), [[0, 0]]);
    assert.equal(document.querySelector('[data-mm-frame]'), null);
});

it('offers a localised add button with the supplied glyph only in an empty column in Edit', async () => {
    const { post, told } = await frame();
    assert.equal(document.querySelectorAll('.mm__col button').length, 1);
    const button = element('.mm__col button');
    assert.equal(button.textContent, 'Block hinzufügen');
    element('.mm__col button svg').dispatchEvent(new MouseEvent('click', { bubbles: true }));
    assert.deepEqual(told, [ready(), addBlockAsked('empty')]);
    post(mode('try'));
    assert.ok(!button.isConnected);
    post(mode('edit'));
    element('.mm__link').click();
    assert.deepEqual(told.at(-1), partClicked('bags'));
    assert.equal(document.querySelectorAll('.mm__col button').length, 1);
});

it('shows a panel with nothing to show to the editor, and its item as the plain link it is in Try', async () => {
    const { post, request, paint } = await frame();
    const item = (id: string, body: string, opener: string): string =>
        `<li class="mm__item" data-mm-part="${id}">${opener}<div class="mm__panel" data-mm-panel id="p-${id}">${body}</div></li>`;
    const beside = (id: string): string => `<a class="mm__link" href="/${id}">${id}</a>
        <button class="mm__toggle" aria-controls="p-${id}" aria-expanded="false"></button>`;
    const column = (id: string, blocks = ''): string => `<div class="mm__col" data-mm-part="${id}">${blocks}</div>`;
    const nav = `<nav class="mm" data-mm="main"><ul class="mm__bar">
        ${item('link', `<div class="mm__head"></div><div class="mm__cols">${column('l1')}${column('l2', '<div class="mm__block mm__block--nothing">Links</div>')}</div>`, beside('link'))}
        ${item('title', `<div class="mm__cols">${column('t1')}</div>`,
            '<button class="mm__link mm__link--toggle" aria-controls="p-title" aria-expanded="false">title</button>')}
        ${item('half', `<div class="mm__cols">${column('h1')}${column('h2', '<div class="mm__block">New in</div>')}</div>`,
            beside('half'))}
    </ul></nav>`;
    post(open('link'));
    post(show('empty'));
    request().respond(Response.json({ nav, hidden: [], styles: '' }));
    await settled();
    paint();
    const drawnNow = (): Node => {
        const copy = document.importNode(element('nav'), true);
        copy.querySelectorAll('[data-mm-restored]').forEach((item) => item.removeAttribute('data-mm-restored'));
        return copy;
    };
    const edited = drawnNow();
    assert.deepEqual(Array.from(document.querySelectorAll('[data-mm-add]'), (button) =>
        button.parentElement?.getAttribute('data-mm-part')), ['l1', 't1', 'h1']);
    assert.equal(element('[data-mm-part="link"] .mm__toggle').getAttribute('aria-expanded'), 'true');

    post(mode('try'));
    assert.deepEqual(Array.from(document.querySelectorAll('[data-mm-panel]'), (panel) => panel.id), ['p-half']);
    assert.deepEqual(Array.from(document.querySelectorAll('.mm__col'), (col) => col.getAttribute('data-mm-part')), ['h2']);
    assert.equal(document.querySelector('[data-mm-part="link"] .mm__toggle'), null);
    const title = element('[data-mm-part="title"] .mm__link');
    assert.ok(!title.hasAttribute('aria-controls') && !title.matches('.mm__link--toggle'));

    post(mode('edit'));
    assert.ok(drawnNow().isEqualNode(edited), 'the editor has back all that Try left out');
});

it('Try releases forced state and allows visitor controls while blocking travel and picks', async () => {
    const { post, told } = await frame();
    post(open('bags'));
    post(outline('bags', ''));
    await settled();
    assert.ok(document.querySelector('[data-mm-selected]'));
    post(mode('try'));
    post(outline('bags', ''));
    assert.equal(document.querySelector('[data-mm-selected]'), null);
    assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'false');
    await settled();
    assert.deepEqual(told.at(-1), submenuShown(null));
    told.length = 0;
    const link = new MouseEvent('click', { bubbles: true, cancelable: true });
    assert.equal(element('.mm__link').dispatchEvent(link), false);
    element('.mm__toggle').click();
    await settled();
    assert.deepEqual(told, [submenuShown('bags')]);
});

it('shows the part it was asked for once the frame has its new width, on a phone and back in the bar', async () => {
    const { post } = await frame({ mobile: 'drill', width: 1280 });
    const browser: unknown = Reflect.get(window, 'happyDOM');
    assert.ok(browser instanceof DetachedWindowAPI);
    const width = (next: number): void => {
        browser.setViewport({ width: next });
        window.dispatchEvent(new Event('resize'));
    };
    // The test browser tells a query's change from "does not match" on, so the bar is told first.
    width(1280);
    post(open('filled'));
    post(phone({ view: 'part', partId: 'filled' }));
    assert.ok(!element('nav').hasAttribute('data-mm-drawer'), 'the frame is still as wide as a bar');
    width(390);
    assert.equal(element('nav').getAttribute('data-mm-drawer'), 'open');
    assert.ok(element('.mm__item').hasAttribute('data-mm-open'));
    post(phone({ view: 'closed' }));
    width(1280);
    assert.ok(!element('nav').hasAttribute('data-mm-drawer'));
    assert.ok(element('.mm__item').hasAttribute('data-mm-open'), 'the chosen part is worked on in the bar again');
});

for (const mobile of ['drill', 'accordion']) {
    it('shows the containing submenu with ' + mobile + ' and keeps the theme drawer bound', async () => {
        const { post, answer, paint } = await frame({ mobile });
        post(phone({ view: 'part', partId: 'filled' }));
        assert.ok(element('.nav-sections').hasAttribute('data-mm-dialog'));
        assert.ok(element('.mm__item').hasAttribute('data-mm-open'));
        assert.equal(element('.mm__item').hasAttribute('data-mm-screen'), mobile === 'drill');
        post(show('new'));
        await answer(0, 'New');
        paint();
        assert.equal(element('nav').getAttribute('data-mm-drawer'), 'open');
        assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'true');
        element('[data-action]').click();
        assert.ok(!element('nav').hasAttribute('data-mm-drawer'));
        post(phone({ view: 'drawer' }));
        assert.equal(element('nav').getAttribute('data-mm-drawer'), 'open');
        assert.equal(element('.mm__toggle').getAttribute('aria-expanded'), 'false');
        post(phone({ view: 'closed' }));
        assert.ok(!element('.nav-sections').hasAttribute('data-mm-dialog'));
        assert.ok(!element('nav').hasAttribute('data-mm-drawer'));
    });
}
