/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { drawn, partsHidden, show } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { start } from '../main.ts';
import { editing } from './editing.ts';

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

const off = { nav: '', styles: '', hidden: [] };
const enabled = '<nav data-mm="main"><ul class="mm__bar"></ul></nav>';

function page(markup: string) {
    GlobalRegistrator.register({ url: 'https://shop.test/preview' });
    document.body.innerHTML = markup;
    const previous = document.querySelector<HTMLElement>('nav');
    if (previous) {
        start(previous);
    }
    const told: unknown[] = [];
    const commands = editing(window, { fragmentAddress: '/fragment', addBlock: 'Add a block', expired: false }, {
        tell: (message) => told.push(message),
        replaced: (parts) => told.push(partsHidden(parts)),
    });
    const paints: FrameRequestCallback[] = [];
    window.requestAnimationFrame = (paint) => paints.push(paint);
    async function fetched(data: unknown): Promise<void> {
        window.fetch = async () => Response.json(data);
        commands.show(show('draft'));
        await new Promise<void>((done) => setTimeout(done, 0));
    }
    async function answer(data: unknown): Promise<void> {
        await fetched(data);
        for (const paint of paints.splice(0)) paint(0);
    }
    return { previous, told, answer, fetched };
}

it('acknowledges only an empty fragment on a switched-off page without revealing a menu', async () => {
    const { told, answer } = page('<p data-mm-preview="off">Switched off</p>');
    await answer(off);
    assert.deepEqual(told, [partsHidden([]), drawn('draft', 'shown')]);
    for (const changed of [{ nav: enabled }, { styles: 'nav {}' }, { hidden: ['bags'] }]) {
        await answer({ ...off, ...changed });
        assert.deepEqual(told.at(-1), drawn('draft', 'refused'));
    }
    assert.ok(!document.querySelector('nav'));
    assert.equal(document.body.textContent, 'Switched off');
});

it('refuses a switch or a broken menu on a working page and keeps the original running', async () => {
    const { previous, told, answer } = page(enabled);
    for (const nav of ['', '<nav data-mm="main"></nav>']) {
        await answer({ ...off, nav });
        assert.deepEqual(told.at(-1), drawn('draft', 'refused'));
        assert.ok(previous?.isConnected && previous.hasAttribute('data-mm-ready'));
    }
});

it('shows the draft without waiting to be drawn while the tab is out of sight', async () => {
    const { previous, told, fetched } = page(enabled);
    Object.defineProperty(document, 'visibilityState', { value: 'hidden', configurable: true });
    await fetched({ ...off, nav: enabled });
    assert.deepEqual(told.at(-1), drawn('draft', 'shown'));
    assert.ok(!previous?.isConnected);
});

it('answers a failed DOM replacement exactly once and leaves the working styles in place', async () => {
    const { previous, told, answer } = page(enabled);
    assert.ok(previous);
    previous.replaceWith = () => { throw new Error('Replacement failed'); };
    await answer({ ...off, nav: enabled, styles: 'nav { color: red }' });
    assert.deepEqual(told, [drawn('draft', 'refused')]);
    assert.ok(previous.isConnected && previous.hasAttribute('data-mm-ready'));
    assert.equal(document.adoptedStyleSheets.length, 0);
});

const bottomBar = (label: string): string => '<nav class="mm__bottom" data-mm-bottom="bar" data-mm-bottom-of="main">'
    + `<button data-mm-drawer-toggle aria-controls="bar" aria-expanded="false">${label}</button></nav>`;
const phoned = '<nav data-mm="main"><script type="application/json" data-mm-config>{"barFrom":2000}</script>'
    + '<ul class="mm__bar" id="bar"></ul></nav>';
const bars = (): (string | null)[] =>
    Array.from(document.querySelectorAll('nav[data-mm-bottom]'), (bar) => bar.textContent);

it('brings the bottom bar of the draft, in working order, and takes it away with a draft that has none', async () => {
    const { answer } = page(phoned);
    await answer({ ...off, nav: phoned, bottom: bottomBar('Menu') });
    assert.deepEqual(bars(), ['Menu']);
    document.querySelector<HTMLElement>('[data-mm-drawer-toggle]')?.click();
    assert.equal(document.querySelector('nav[data-mm]')?.getAttribute('data-mm-drawer'), 'open');

    await answer({ ...off, nav: phoned, bottom: bottomBar('All') });
    assert.deepEqual(bars(), ['All']);

    await answer({ ...off, nav: phoned, bottom: '' });
    assert.deepEqual(bars(), []);
});

it('keeps the bottom bar of the page when the draft cannot be shown', async () => {
    const { previous, told, answer } = page(phoned + bottomBar('Menu'));
    assert.ok(previous);
    await answer({ ...off, nav: phoned, bottom: '<p>All</p>' });
    assert.deepEqual([told.at(-1), bars()], [drawn('draft', 'refused'), ['Menu']]);

    previous.replaceWith = () => { throw new Error('Replacement failed'); };
    await answer({ ...off, nav: phoned, bottom: bottomBar('All') });
    assert.deepEqual([told.at(-1), bars()], [drawn('draft', 'refused'), ['Menu']]);
});
