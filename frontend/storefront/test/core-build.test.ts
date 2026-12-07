/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The built core as a page runs it: where a module loader is present it is an anonymous module without
 * dependencies, and where none is it sets one namespace; either way its value offers `start`. The file run is the
 * committed one, which verify-build holds equal to what the sources build.
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { it } from 'node:test';
import { createContext, runInContext } from 'node:vm';

const CORE = new URL('../../../view/frontend/web/js/core.js', import.meta.url);

/** Runs the built core in a fresh global scope holding only what is given. */
async function runCore(globals: Record<string, unknown>): Promise<Record<string, unknown>> {
    const scope: Record<string, unknown> = { ...globals };
    scope['window'] = scope;
    runInContext(await readFile(CORE, 'utf8'), createContext(scope));
    return scope;
}

const offersStart = (value: unknown): boolean => typeof value === 'object'
    && value !== null
    && 'start' in value
    && typeof value.start === 'function';

it('registers itself as an anonymous module with no dependency where a module loader is present', async () => {
    const defined: unknown[][] = [];
    const define = Object.assign((...args: unknown[]) => {
        defined.push(args);
    }, { amd: {} });

    const scope = await runCore({ define });

    assert.equal(defined.length, 1);
    const [dependencies, factory] = defined[0] ?? [];
    // The list was made in the script's own global scope, so it is compared by content, not by prototype.
    assert.equal(Array.isArray(dependencies) && dependencies.length === 0, true);
    assert.equal(typeof factory === 'function' && offersStart(factory()), true);
    assert.equal('hryvinskyiMegaMenu' in scope, false);
});

it('sets the one namespace hryvinskyiMegaMenu where no module loader is present', async () => {
    const scope = await runCore({});

    assert.equal(offersStart(scope['hryvinskyiMegaMenu']), true);
});
