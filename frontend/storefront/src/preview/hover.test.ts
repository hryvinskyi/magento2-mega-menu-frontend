/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { mode, open } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { start } from '../main.ts';
import { FakeScheduler } from '../../test/menu-fakes.ts';
import { editing } from './editing.ts';

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

it('crossing the bar and leaving the frame keep the chosen panel in Edit and follow the pointer in Try', (context) => {
    GlobalRegistrator.register({ url: 'https://shop.test/preview', width: 1280 });
    const nav = document.createElement('nav');
    nav.setAttribute('data-mm', 'main');
    nav.innerHTML = `<ul class="mm__bar">
        <li class="mm__item" data-mm-part="bags"><button class="mm__toggle" aria-controls="p"></button>
            <div class="mm__panel" data-mm-panel id="p"></div></li>
        <li class="mm__item" data-mm-part="sale">Sale</li></ul>`;
    document.body.append(nav);
    const bags = nav.querySelector('li');
    const sale = nav.querySelector('li:last-child');
    assert.ok(bags && sale);
    const timers = new FakeScheduler();
    context.mock.method(window, 'setTimeout', (run: () => void, ms: number) => {
        timers.after(ms, run);
        return 1;
    });
    start(nav);
    const commands = editing(window, { fragmentAddress: null, expired: false, addBlock: 'Add a block' }, {
        tell() {}, replaced() {},
    });
    function point(target: Element, event: string): boolean {
        target.dispatchEvent(new PointerEvent(event, { bubbles: true, pointerType: 'mouse' }));
        timers.advance(500);
        return bags?.hasAttribute('data-mm-open') === true;
    }
    commands.open(open('bags'));
    assert.equal(point(sale, 'pointerover'), true, 'passing another item keeps the selection');
    assert.equal(point(nav, 'pointerleave'), true, 'leaving the preview keeps the selection');
    commands.mode(mode('try'));
    assert.equal(point(bags, 'pointerover'), true, 'a visitor can hover to open');
    assert.equal(point(nav, 'pointerleave'), false, 'a visitor can leave to close');
});
