/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';

const options = {
    menu: 8, store: 2, bar: 'a'.repeat(40), url: '/mega_menu/click/index',
    guards: [{ api: 'shopChoices', category: 'statistics' }],
};

it('reads the current choice for every activation and fails closed if the provider is missing', async () => {
    const { permitted } = await import('../src/adapters/clicks.ts');
    let allowed = true;
    const host = { shopChoices: { allows: (code: string) => allowed && code === 'statistics' } };
    assert.equal(permitted(options.guards, host), true);
    allowed = false;
    assert.equal(permitted(options.guards, host), false);
    assert.equal(permitted(options.guards, {}), false);
    assert.equal(permitted([], {}), true);
});

it('refuses malformed consent settings and collectors on another origin', async () => {
    const { readClicks } = await import('../src/adapters/clicks.ts');
    const page = 'https://shop.test/gear';
    assert.equal(readClicks(JSON.stringify(options), page)?.url, 'https://shop.test/mega_menu/click/index');
    assert.equal(readClicks(JSON.stringify({ ...options, guards: [{}] }), page), null);
    assert.equal(readClicks(JSON.stringify({ ...options, url: '//other.test/collect' }), page), null);
    assert.equal(readClicks('{', page), null);
});

it('sends one bounded request that can outlive navigation without a referrer, redirect or retry', async () => {
    const { postClick } = await import('../src/adapters/clicks.ts');
    const posts: RequestInit[] = [];
    const payload = {
        menu: 8, store: 2, bar: options.bar, panel: null, top: 'Gear', link: 'Gear', phone: false,
    };
    const accepted = await postClick(async (_url, init) => {
        posts.push(init);
        throw new Error('offline');
    }, options.url, payload);
    assert.equal(accepted, false);
    assert.equal(posts.length, 1);
    const post = posts[0];
    assert.ok(post?.signal);
    assert.equal(post.method, 'POST');
    assert.equal(post.keepalive, true);
    assert.equal(post.referrerPolicy, 'no-referrer');
    assert.equal(post.redirect, 'error');
    assert.equal(post.mode, 'same-origin');
    assert.equal(post.credentials, 'same-origin');
    assert.deepEqual(JSON.parse(String(post.body)), payload);
});
