/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The browser behind the menu's ports, faked as narrowly as each adapter uses it: the session store never breaks
 * the menu, a request for submenus gives up after eight seconds, and "idle" means idle after the page loaded.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fetchSource } from './fetch-source.ts';
import { browserScheduler } from './browser-scheduler.ts';
import { sessionStore } from './session-store.ts';

describe('the session store', () => {
    it('reads nothing when the browser refuses the storage', () => {
        const refusing = {
            get sessionStorage(): Storage {
                throw new Error('The operation is insecure.');
            },
        };

        assert.equal(sessionStore(refusing).read('mega-menu'), null);
        assert.doesNotThrow(() => sessionStore(refusing).prune('mega-menu', () => true));
    });

    it('drops a write the storage refuses, as when it is full', () => {
        const full = {
            sessionStorage: {
                getItem: () => null,
                setItem: () => {
                    throw new Error('QuotaExceededError');
                },
                removeItem: () => undefined,
                key: () => null,
                length: 0,
            },
        };

        assert.doesNotThrow(() => sessionStore(full).write('mega-menu', 'x'));
    });

    it('removes every stale entry under a name, and none of the others', () => {
        const values = new Map([['menu:a', 'old'], ['menu:b', 'old'], ['menu:c', 'new'], ['cart', 'old']]);
        const window = {
            sessionStorage: {
                getItem: (name: string) => values.get(name) ?? null,
                setItem: (name: string, value: string) => void values.set(name, value),
                removeItem: (name: string) => void values.delete(name),
                key: (index: number) => Array.from(values.keys())[index] ?? null,
                get length(): number {
                    return values.size;
                },
            },
        };

        sessionStore(window).prune('menu:', (raw) => raw === 'old');

        assert.deepEqual(Array.from(values.keys()), ['menu:c', 'cart']);
    });
});

/** A window whose fetch and timers the test holds. */
function requestWindow(answer: (url: string, signal: AbortSignal) => Promise<{ ok: boolean; text(): Promise<string> }>) {
    const timers: { readonly ms: number; readonly run: () => void }[] = [];
    const window = {
        fetch: (url: string, init: { signal: AbortSignal }) => answer(url, init.signal),
        setTimeout: (run: () => void, ms: number) => timers.push({ ms, run }),
        clearTimeout: () => undefined,
    };
    return { window, timers };
}

/** An answer that never comes, unless the request is aborted. */
const hanging = (_url: string, signal: AbortSignal) => new Promise<never>((_resolve, reject) => {
    signal.addEventListener('abort', () => reject(new Error('aborted')));
});

describe('a request for submenus', () => {
    it('fails on a response that is not a success', async () => {
        const { window } = requestWindow(async () => ({ ok: false, text: async () => 'Not found' }));

        await assert.rejects(fetchSource(window).fetch('/submenus').answer);
    });

    it('gives up after eight seconds without an answer', async () => {
        const { window, timers } = requestWindow(hanging);
        const request = fetchSource(window).fetch('/submenus');

        assert.deepEqual(timers.map((timer) => timer.ms), [8000]);
        timers[0]?.run();

        await assert.rejects(request.answer);
    });

    it('is aborted when it is cancelled', async () => {
        const { window } = requestWindow(hanging);
        const request = fetchSource(window).fetch('/submenus');

        request.cancel();

        await assert.rejects(request.answer);
    });
});

/** A window still loading, whose load event, idle callbacks and timers the test holds. */
function loadingWindow(idleCallbacks: boolean) {
    const load: (() => void)[] = [];
    const idle: (() => void)[] = [];
    const timers: (() => void)[] = [];
    const window = {
        document: { readyState: 'loading' },
        addEventListener: (_type: 'load', run: () => void) => load.push(run),
        removeEventListener: (_type: 'load', run: () => void) => load.splice(load.indexOf(run), 1),
        setTimeout: (run: () => void) => timers.push(run),
        clearTimeout: () => undefined,
        ...(idleCallbacks
            ? { requestIdleCallback: (run: () => void) => idle.push(run), cancelIdleCallback: () => undefined }
            : {}),
    };
    return { window, load, idle, timers };
}

describe('the browser being idle', () => {
    it('comes after the page loaded, when the browser has nothing else to do', () => {
        const { window, load, idle } = loadingWindow(true);
        let ran = 0;

        browserScheduler(window).whenIdle(() => {
            ran += 1;
        });
        assert.equal(idle.length, 0);
        load.forEach((run) => run());
        idle.forEach((run) => run());

        assert.equal(ran, 1);
    });

    it('comes shortly after the page loaded in a browser that offers no idle callback', () => {
        const { window, load, timers } = loadingWindow(false);
        let ran = 0;

        browserScheduler(window).whenIdle(() => {
            ran += 1;
        });
        load.forEach((run) => run());
        timers.forEach((run) => run());

        assert.equal(ran, 1);
    });

    it('never comes once it was cancelled before the page loaded', () => {
        const { window, load, idle } = loadingWindow(true);

        browserScheduler(window).whenIdle(() => undefined)();

        assert.equal(load.length, 0);
        assert.equal(idle.length, 0);
    });
});
