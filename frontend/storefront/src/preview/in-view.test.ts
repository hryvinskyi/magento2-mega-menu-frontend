/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { bringIntoView } from './in-view.ts';

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

/** A part from `top` to `bottom` of what is seen, in a list 600 px high that is scrolled to 200 and starts at `listTop`. */
function scrolledTo(top: number, bottom: number, { listTop = 0, drawn = true } = {}): number {
    GlobalRegistrator.register();
    document.body.innerHTML = '<ul style="overflow-y: auto"><li></li></ul>';
    const list = document.querySelector('ul');
    const part = document.querySelector('li');
    assert.ok(list && part);
    Object.defineProperties(list, { scrollHeight: { value: 2000 }, clientHeight: { value: 600 } });
    list.scrollTop = 200;
    list.getBoundingClientRect = () => new DOMRect(0, listTop, 300, 600);
    part.getBoundingClientRect = () => new DOMRect(0, top, 300, bottom - top);
    Object.defineProperty(part, 'getClientRects', { value: () => drawn ? [part.getBoundingClientRect()] : [] });
    assert.equal(bringIntoView(part), drawn);

    return list.scrollTop;
}

const cases: readonly (readonly [string, readonly [number, number, { listTop?: number; drawn?: boolean }?], number])[] = [
    ['stays where it is while the part is seen whole', [40, 560], 200],
    ['goes down by as much as the part lies under it', [500, 700], 340],
    ['goes to the top of a part taller than itself', [300, 1400], 460],
    ['goes to its very top for a part that is seen whole from there', [-100, 50], 0],
    ['goes up to a part that is not', [-100, 420], 60],
    ['counts from where the list itself starts', [100, 520, { listTop: 100 }], 160],
    ['stays where it is for a part that is not drawn', [900, 1000, { drawn: false }], 200],
];
for (const [what, [top, bottom, list], scroll] of cases) {
    it(`the list ${what}`, () => {
        assert.equal(scrolledTo(top, bottom, list), scroll);
    });
}
