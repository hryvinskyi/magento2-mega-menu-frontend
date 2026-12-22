/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The script of the results page: what the tag says and what the visit is become one message to the shop, and none
 * while the visitor's choice does not allow it or the tag names another shop's address.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { reportSearch } from '../src/adapters/searches.ts';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** A results page whose tag says `url`, opened by a visitor whose choice is `allowed`; answers what was sent. */
function sentFrom(url: string, allowed: boolean): readonly (readonly [string, unknown])[] {
    GlobalRegistrator.register({ url: 'https://shop.test/catalogsearch/result/?q=work+bag' });
    const tag = document.createElement('script');
    tag.dataset['mmSearch'] = JSON.stringify({ store: 2, url, guards: [{ api: 'shopChoices', category: 'statistics' }] });
    document.body.append(tag);
    const sent: (readonly [string, unknown])[] = [];

    const page = {
        document,
        location: window.location,
        performance: { getEntriesByType: () => [{ type: 'navigate' }] },
        shopChoices: { allows: (code: string) => allowed && code === 'statistics' },
        fetch(address: string, init: RequestInit): Promise<Response> {
            sent.push([address, JSON.parse(String(init.body))]);
            return Promise.resolve(new Response(null, { status: 204 }));
        },
    };

    reportSearch(page);

    return sent;
}

it('tells the shop of the search with the store view it was made in', () => {
    assert.deepEqual(sentFrom('/mega_menu/search/index/', true), [
        ['https://shop.test/mega_menu/search/index/', { store: 2, search: 'work bag', from: '' }],
    ]);
});

it('says nothing while the visitor has not agreed', () => {
    assert.deepEqual(sentFrom('/mega_menu/search/index/', false), []);
});

it('says nothing to an address of another shop', () => {
    assert.deepEqual(sentFrom('//other.test/collect', true), []);
});
