/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import {
    drawn, mode, open, outline, partsHidden, phone, ready, show, submenuShown, type ToThePreview,
} from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { SOURCES } from '../../tools/sources.mjs';
import { styleSheets } from '../../tools/style-sheets.mjs';
import { start } from '../main.ts';
import { editing } from './editing.ts';
import { startReporting } from './reporting.ts';
import * as rules from './rules.ts';

const origin = 'https://editor.test';
const settle = () => new Promise<void>((done) => setTimeout(done, 0));

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

function menu(targets: readonly string[]): string {
    return `<nav class="mm mm--bar-m" data-mm="main"><ul class="mm__bar">
        <li class="mm__item" data-mm-part="bags">
            <button class="mm__toggle" aria-controls="panel"></button>
            <div class="mm__panel" id="panel" data-mm-panel>
                <ul role="tablist" class="mm__tabs">
                    ${targets.map((target, i) => `<li><a class="mm__tab" role="tab" id="link-${i}" href="/category/99"
                        data-mm-target="${target}" aria-selected="${i === 0}" aria-controls="pane-${i}">
                        Bags <span class="mm__count">66</span></a></li>`).join('')}
                </ul>
                ${targets.map((target, i) => `<div class="mm__tabpanel" role="tabpanel" id="pane-${i}" ${i ? 'hidden' : ''}>
                    <div class="mm__col" data-mm-part="column">
                        <div class="mm__block" data-mm-part="products">${target}</div>
                    </div></div>`).join('')}
            </div>
        </li></ul></nav>`;
}

function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found, selector);
    return found;
}

function frame(width = 1280) {
    GlobalRegistrator.register({ url: 'https://shop.test/preview', width });
    document.body.innerHTML = menu(['c12', 'c34']) + `<script data-mm-editor="${origin}"></script>`;
    start(element('nav'));
    const told: unknown[] = [];
    const editor = { postMessage(message: unknown) { told.push(message); } };
    const config = { fragmentAddress: '/fragment', addBlock: 'Add a block', expired: false };
    startReporting(document, editor, (reports) => editing(window, config, reports));
    function post(data: ToThePreview): void {
        const event = new MessageEvent('message', { data, origin });
        Object.defineProperty(event, 'source', { value: editor });
        window.dispatchEvent(event);
    }
    async function replace(targets: readonly string[]): Promise<void> {
        window.fetch = async () => Response.json({ nav: menu(targets), styles: '', hidden: [] });
        const paints: FrameRequestCallback[] = [];
        window.requestAnimationFrame = (paint) => paints.push(paint);
        post(show('update'));
        await settle();
        const paint = paints.shift();
        assert.ok(paint);
        paint(0);
    }
    return { post, told, replace };
}

function outlinedCategory(): string | null {
    assert.equal(document.querySelectorAll('[data-mm-selected]').length, 1);
    return element('[role="tabpanel"]:not([hidden]) [data-mm-selected]').textContent;
}

it('shows only the active category and its outlined block in the phone drawer while editing', async () => {
    const { post, replace } = frame(390);
    const css = (files: readonly string[]) =>
        Promise.all(files.map((file) => readFile(new URL(`../../styles/${file}`, import.meta.url), 'utf8')));
    const sheets = styleSheets({ m: 768 }, { critical: await css(SOURCES.critical), full: await css(SOURCES.full) });
    const style = document.createElement('style');
    style.textContent = [...sheets.values()].join('\n');
    document.head.append(style);
    post(open('bags', 34));
    post(outline('products', 'Products'));
    post(phone({ view: 'part', partId: 'products' }));
    const visible = () => Array.from(document.querySelectorAll('.mm__tabpanel'))
        .filter((panel) => getComputedStyle(panel).display !== 'none').map((panel) => panel.id);
    assert.deepEqual(visible(), ['pane-1']);
    assert.equal(outlinedCategory(), 'c34Products');
    post(mode('try'));
    // A fresh render avoids reusing computed styles cached before the mode changed.
    await replace(['c12', 'c34']);
    assert.deepEqual(visible(), []);
});

it('recognises only canonical positive safe category targets', () => {
    assert.equal(rules.tabCategory('c1'), 1);
    for (const target of [null, 'p1', 'c0', 'c01', 'c1.5', 'c1extra', 'c9007199254740992']) {
        assert.equal(rules.tabCategory(target), undefined, String(target));
    }
});

it('opens the requested category without moving focus and keeps it through Try and a plain open', async () => {
    const { post, told } = frame();
    element('button').focus();
    post(open('bags', 34));
    await settle();
    assert.equal(element('[aria-selected="true"]').getAttribute('data-mm-target'), 'c34');
    assert.equal(document.activeElement?.tagName, 'BUTTON');
    assert.deepEqual(told, [ready(), submenuShown('bags', 34)]);
    post(mode('try'));
    await settle();
    post(mode('edit'));
    post(open('bags'));
    await settle();
    assert.deepEqual(told.slice(2), [submenuShown(null), submenuShown('bags', 34)]);
});

it('clicking the tab count changes category and moves the outline without picking the top item', async () => {
    const { post, told } = frame();
    post(open('bags'));
    post(outline('products', 'Products'));
    await settle();
    element('#link-1 span').click();
    await settle();
    assert.deepEqual(told, [ready(), submenuShown('bags', 12), submenuShown('bags', 34)]);
    assert.equal(outlinedCategory(), 'c34Products');
});

it('follows a keyboard selection across a reordered fragment and reports a removed category’s replacement', async () => {
    const { post, told, replace } = frame();
    post(open('bags'));
    post(outline('products', 'List'));
    await settle();
    element('#link-0').dispatchEvent(new KeyboardEvent('keydown', { bubbles: true, key: 'ArrowRight' }));
    await settle();
    assert.equal(outlinedCategory(), 'c34List');
    told.length = 0;
    await replace(['c56', 'c12', 'c34']);
    assert.equal(outlinedCategory(), 'c34List');
    assert.deepEqual(told, [partsHidden([]), drawn('update', 'shown')]);
    await replace(['c12', 'c56']);
    assert.equal(outlinedCategory(), 'c12List');
    assert.deepEqual(told.slice(2), [submenuShown('bags', 12), partsHidden([]), drawn('update', 'shown')]);
});

it('keeps the editor category across a redraw while Try has released the submenu', async () => {
    const { post, replace } = frame();
    post(open('bags', 34));
    post(mode('try'));
    await replace(['c56', 'c34']);
    assert.ok(!document.querySelector('[data-mm-open]'));
    post(mode('edit'));
    assert.equal(element('[data-mm-open] [aria-selected="true"]').getAttribute('data-mm-target'), 'c34');
});

it('reports no category for a tab without a category target and keeps its panel selectable', async () => {
    const { post, told, replace } = frame();
    post(open('bags'));
    await replace(['c12', 'p34']);
    element('#link-1').click();
    await settle();
    assert.equal(element('[role="tabpanel"]:not([hidden]) .mm__block').textContent, 'p34');
    assert.deepEqual(told.at(-1), submenuShown('bags'));
});
