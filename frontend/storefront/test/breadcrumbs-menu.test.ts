/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu as the breadcrumbs read it, from the markup the server prints: every link that is an entry's own link and
 * leads to a category, in the page's order, each inside the entry that encloses it; a link's title is the text a
 * visitor reads as its name.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { readMenu } from '../src/breadcrumbs/menu-reader.ts';
import type { MenuEntry } from '../src/breadcrumbs/trail.ts';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/**
 * A menu on hover: a plain link with a badge; "Men" with tabs (a tab with a category link and its count, a tab without
 * a link), a tab panel holding a category group of tiles and its "All" link; "Gear" without a link, its panel holding
 * a link to a CMS page and a category; "Sale", a CMS page, with a dropdown that holds a dropdown.
 */
function menu(): HTMLElement {
    GlobalRegistrator.register({ url: 'https://shop.test/men/tops/jackets/storm-jacket.html', width: 1280, height: 800 });
    document.body.innerHTML = `
      <nav class="mm" aria-label="Main menu" data-mm="main" data-mm-trigger="hover" data-mm-mobile="drill">
        <ul class="mm__bar" id="mm-main-bar">
          <li class="mm__item"><a class="mm__link" href="/what-is-new.html">What's New<span class="mm__badge">New</span></a></li>
          <li class="mm__item">
            <a class="mm__link" href="/men.html" data-mm-target="c11">Men</a>
            <button type="button" class="mm__toggle" aria-expanded="false" aria-controls="mm-main-p-men"><span
              class="mm__sr" data-mm-show="Show Men" data-mm-hide="Hide Men">Show Men</span></button>
            <div class="mm__panel mm__panel--tabs" id="mm-main-p-men" data-mm-panel>
              <div class="mm__head"><button type="button" class="mm__back">Back</button><a class="mm__all mm__all--self" href="/men.html" data-mm-target="c11">All Men</a></div>
              <ul class="mm__tabs" role="tablist">
                <li class="mm__tabitem" role="presentation"><a class="mm__tab" role="tab" id="mm-main-t-tops" aria-controls="mm-main-tp-tops"
                  aria-selected="true" href="/men/tops.html" data-mm-target="c12">Tops<span class="mm__count">40</span></a></li>
                <li class="mm__tabitem" role="presentation"><a class="mm__tab" role="tab" id="mm-main-t-bottoms" aria-controls="mm-main-tp-bottoms"
                  aria-selected="false" tabindex="0">Bottoms</a></li>
              </ul>
              <div class="mm__tabpanel" role="tabpanel" id="mm-main-tp-tops" aria-labelledby="mm-main-t-tops"><div class="mm__cols"><div class="mm__col mm-w-12">
                <div class="mm__block mm__block--cats">
                  <p class="mm__title">Categories</p>
                  <ul class="mm__tiles"><li><a class="mm__link" href="/men/tops/jackets.html" data-mm-target="c14"><img src="/media/jackets.jpg"
                    width="80" height="80" alt="Jackets" decoding="async">Jackets<span class="mm__badge">Hot</span><span class="mm__count">12</span></a></li></ul>
                  <a class="mm__more" href="/men/tops.html" data-mm-target="c12">All Tops<span class="mm__count">40</span></a>
                </div>
              </div></div></div>
              <div class="mm__tabpanel" role="tabpanel" id="mm-main-tp-bottoms" aria-labelledby="mm-main-t-bottoms" hidden><div class="mm__cols"><div class="mm__col mm-w-12">
                <div class="mm__block mm__block--cats"><ul class="mm__links"><li><a class="mm__link" href="/men/bottoms/pants.html" data-mm-target="c18">Pants</a></li></ul></div>
              </div></div></div>
            </div>
          </li>
          <li class="mm__item">
            <span class="mm__link">Gear</span>
            <button type="button" class="mm__toggle" aria-expanded="false" aria-controls="mm-main-p-gear"><span class="mm__sr">Show Gear</span></button>
            <div class="mm__panel mm__panel--mega" id="mm-main-p-gear" data-mm-panel><div class="mm__cols"><div class="mm__col mm-w-6">
              <div class="mm__block mm__block--links"><ul class="mm__links">
                <li><a class="mm__link" href="/about-us" data-mm-target="pabout-us">About us</a></li>
                <li><a class="mm__link" href="/gear/bags.html" data-mm-target="c4">Bags</a></li>
              </ul></div>
            </div></div></div>
          </li>
          <li class="mm__item">
            <a class="mm__link" href="/sale" data-mm-target="psale">Sale</a>
            <div class="mm__panel mm__panel--drop" id="mm-main-p-sale" data-mm-panel><ul class="mm__list">
              <li class="mm__item"><a class="mm__link" href="/men/shorts.html" data-mm-target="c20">Shorts</a>
                <div class="mm__panel mm__panel--drop" id="mm-main-p-shorts" data-mm-panel><ul class="mm__list">
                  <li class="mm__item"><a class="mm__link" href="/men/shorts/cargo.html" data-mm-target="c21">Cargo<span
                    class="mm__sr">, opens the category</span></a></li>
                </ul></div>
              </li>
            </ul></div>
          </li>
        </ul>
      </nav>`;
    const nav = document.querySelector<HTMLElement>('nav');
    assert.ok(nav !== null);
    return nav;
}

/** The addresses from the outermost entry to this one; an entry without a category link reads "none". */
function chainOf(entry: MenuEntry): string[] {
    const chain: string[] = [];
    for (let each: MenuEntry | null = entry; each !== null; each = each.within) {
        chain.unshift(each.link?.address ?? 'none');
    }
    return chain;
}

it("reads every category link that is an entry's own, in the page's order, inside the entry around it", () => {
    const entries = readMenu(menu());

    assert.deepEqual(entries.map(chainOf), [
        ['https://shop.test/men.html'],
        ['https://shop.test/men.html', 'https://shop.test/men/tops.html'],
        ['https://shop.test/men.html', 'https://shop.test/men/tops.html', 'https://shop.test/men/tops/jackets.html'],
        ['https://shop.test/men.html', 'none', 'https://shop.test/men/bottoms/pants.html'],
        ['none', 'https://shop.test/gear/bags.html'],
        ['none', 'https://shop.test/men/shorts.html'],
        ['none', 'https://shop.test/men/shorts.html', 'https://shop.test/men/shorts/cargo.html'],
    ]);
});

it("reads the link at the head of a panel as its entry's own when the title is the control of the submenu", () => {
    const nav = menu();
    nav.querySelectorAll('.mm__bar > .mm__item > a[data-mm-target="c11"]').forEach((title) => {
        title.outerHTML = '<button type="button" class="mm__link mm__link--toggle">Men<span class="mm__badge">Hot</span></button>';
    });

    const [men, tops] = readMenu(nav);

    assert.deepEqual(men?.link, { address: 'https://shop.test/men.html', title: 'Men' });
    assert.equal(tops?.within, men);
});

it("names a link by its text without its picture, badge, count or screen-reader text", () => {
    const entries = readMenu(menu());

    assert.deepEqual(entries.map((entry) => entry.link?.title), ['Men', 'Tops', 'Jackets', 'Pants', 'Bags', 'Shorts', 'Cargo']);
});
