/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The built adapter for the platform's module loader as a page runs it: an anonymous module that names the core by
 * its module id, and whose value is the function the library calls with the config and the element, which starts
 * the core the loader handed over on that element. The file run is the committed one, which verify-build holds
 * equal to what the sources build.
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { afterEach, it } from 'node:test';
import { createContext, runInContext } from 'node:vm';
import { GlobalRegistrator } from '@happy-dom/global-registrator';

const ADAPTER = new URL('../../../view/frontend/web/js/adapter/requirejs.js', import.meta.url);

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

it('is an anonymous module depending on the core by its module id, and starts that core on the element', async () => {
    GlobalRegistrator.register({ url: 'https://shop.test/', width: 400, height: 800 });
    document.body.innerHTML = '<nav class="mm" data-mm="main-menu"><ul class="mm__bar"></ul></nav>';
    const nav = document.querySelector('nav');
    const defined: unknown[][] = [];
    const define = Object.assign((...args: unknown[]) => {
        defined.push(args);
    }, { amd: {} });
    const startedOn: unknown[] = [];
    const core = {
        start(element: unknown) {
            startedOn.push(element);
            return { stop() {}, setDrawer() {} };
        },
    };

    runInContext(
        await readFile(ADAPTER, 'utf8'),
        createContext({ define, HTMLElement: window.HTMLElement, AbortController }),
    );
    const [dependencies, factory] = defined[0] ?? [];
    const run = typeof factory === 'function' ? factory(core) : undefined;
    if (typeof run === 'function') {
        run({}, nav);
    }

    assert.equal(defined.length, 1);
    // The list was made in the script's own global scope, so it is compared by content, not by prototype.
    assert.deepEqual(Array.isArray(dependencies) ? [...dependencies] : dependencies, ['Hryvinskyi_MegaMenuFrontend/js/core']);
    assert.deepEqual(startedOn, [nav]);
});
