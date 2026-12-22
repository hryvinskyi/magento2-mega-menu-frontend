/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { drawn } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { showDraft } from './fragment.ts';

afterEach(async () => {
    await GlobalRegistrator.unregister();
});

it('reports the new horizontal bar’s content width and drops it when the next menu cannot be measured', async () => {
    GlobalRegistrator.register({ url: 'https://shop.test/preview', width: 1024 });
    const told: unknown[] = [];
    const paints: FrameRequestCallback[] = [];
    window.requestAnimationFrame = (paint) => paints.push(paint);
    const item = '<li class="mm__item">Bags</li>';
    const expected: unknown[] = [];
    let layout: (nav: HTMLElement, bar: HTMLElement) => void;
    const { show } = showDraft(window, '/fragment', (message) => told.push(message), ({ nav }) => {
        const bar = nav?.querySelector<HTMLElement>('.mm__bar');
        assert.ok(nav && bar);
        document.body.replaceChildren(nav);
        Object.defineProperties(bar, {
            clientWidth: { value: 701, configurable: true },
            offsetWidth: { value: 720 },
            scrollWidth: { value: 900 },
        });
        layout(nav, bar);
        return true;
    });
    async function swap(name: string, arrange: typeof layout, barFrom = 1024, width?: number): Promise<void> {
        layout = arrange;
        const answer = drawn(name, 'shown');
        expected.push(width === undefined ? answer : { ...answer, barRoom: { viewport: 1024, width } });
        const nav = `<nav data-mm="main"><script data-mm-config type="application/json">{"barFrom":${barFrom}}</script>
            <ul class="mm__bar" style="display:flex;flex-direction:row;padding:0 12px 0 17px">${item}</ul></nav>`;
        window.fetch = async () => Response.json({ nav, styles: '', hidden: [] });
        show(name);
        await new Promise<void>((done) => setTimeout(done, 0));
        const paint = paints.shift();
        assert.ok(paint);
        paint(0);
    }

    await swap('bar', () => {}, 1024, 672);
    await swap('below breakpoint', () => {}, 1025);
    await swap('open drawer', (nav) => nav.setAttribute('data-mm-drawer', 'open'));
    await swap('vertical', (_, bar) => { bar.style.flexDirection = 'column'; });
    await swap('detached', (nav) => nav.remove());
    await swap('hidden', (nav) => { nav.style.visibility = 'hidden'; });
    await swap('empty', (_, bar) => bar.replaceChildren());
    await swap('hidden items', (_, bar) => { bar.querySelector('li')?.setAttribute('hidden', ''); });
    await swap('no room', (_, bar) => { bar.style.paddingLeft = '689px'; });
    await swap('layout unavailable', (_, bar) => {
        Object.defineProperty(bar, 'clientWidth', { get() { throw new Error('No layout'); } });
    });
    await swap('fractional padding', (_, bar) => { bar.style.paddingLeft = '19.5px'; }, 768, 669);
    assert.deepEqual(told, expected);
});
