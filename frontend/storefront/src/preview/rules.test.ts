/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';

it('restores a newly added part on its first appearance but never forces it in Try', async () => {
    const { restore } = await import('./rules.ts');
    assert.equal(restore('edit', null, 'new'), 'new');
    assert.equal(restore('try', null, 'new'), null);
    assert.equal(restore('try', 'visitor', 'new'), 'visitor');
});

it('a closed phone leaves the desktop submenu alone while the drawer starts at its root', async () => {
    const { phoneView } = await import('./rules.ts');
    assert.deepEqual(phoneView({ view: 'closed' }), { drawer: false });
    assert.deepEqual(phoneView({ view: 'drawer' }), { drawer: true, part: null });
    assert.deepEqual(phoneView({ view: 'part', partId: 'bags' }), { drawer: true, part: 'bags' });
});

it('a second request supersedes the first even when it asks for the same draft', async () => {
    const { latestRequest } = await import('./rules.ts');
    const next = latestRequest();
    const first = next();
    const second = next();
    assert.equal(first(), false);
    assert.equal(second(), true);
});
