/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The extension of the platform's breadcrumbs widget on a product page, as the module loader hands it over: with a
 * menu of this module in the page's header, the category crumbs are the menu's trail to the category the platform's
 * widget resolved, in the shape of the platform's own crumbs; without one, the platform's own method answers. When
 * the trail is not among the links in the page and the menu's submenus are still to come, the menu is asked for them
 * and, once they are in, the crumbs are put before the product's and the list is drawn again.
 *
 * The platform's widget is a fake that renders the way the catalogue's widget does (its category crumbs, then the
 * product's, then the list is drawn); the widget factory is a fake that gives each method its parent as `_super`;
 * the menu's core is a fake that answers the request for submenus when a test says so.
 */
import assert from 'node:assert/strict';
import { afterEach, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';

interface Crumb {
    readonly name: string;
    readonly label: string;
    readonly link: string;
    readonly title: string;
}

let factory: unknown;
globalThis.define = Object.assign((_dependencies: readonly string[], made: (...modules: unknown[]) => unknown) => {
    factory = made;
}, { amd: {} });
await import('../src/breadcrumbs-mixin.ts');

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

const HOME: Crumb = { name: 'home', label: 'Home', link: 'https://shop.test/', title: 'Go to Home Page' };
const PRODUCT: Crumb = { name: 'product', label: 'Storm Jacket', link: '', title: '' };
const THEME_MENU_CRUMB: Crumb = { name: 'category', label: "from the theme's menu", link: 'https://shop.test/theme', title: '' };

/** What each submenu holds, by its panel's id. */
const SUBMENUS: Readonly<Record<string, string>> = {
    'mm-main-p-men': `<ul class="mm__list"><li class="mm__item"><a class="mm__link" href="/men/tops.html" data-mm-target="c12">Tops</a>
        <div class="mm__panel mm__panel--drop" id="mm-main-p-tops" data-mm-panel><ul class="mm__list">
          <li class="mm__item"><a class="mm__link" href="/men/tops/jackets.html" data-mm-target="c14">Jackets</a></li>
        </ul></div></li></ul>`,
    'mm-main-p-gear': '<ul class="mm__list"><li class="mm__item"><a class="mm__link" href="/gear/bags.html" data-mm-target="c4">Bags</a></li></ul>',
};

/**
 * A product page with the menu in the theme's header (its block of sections) or placed in the footer; the submenus
 * named in `toCome` are printed empty, for the core to fill.
 */
function productPage(placed: 'in the header' | 'in the footer', toCome: readonly string[] = []): HTMLElement {
    GlobalRegistrator.register({ url: 'https://shop.test/storm-jacket.html', width: 1280, height: 800 });
    const panel = (id: string): string => (toCome.includes(id)
        ? `<div class="mm__panel mm__panel--drop" id="${id}" data-mm-panel data-mm-empty></div>`
        : `<div class="mm__panel mm__panel--drop" id="${id}" data-mm-panel>${SUBMENUS[id] ?? ''}</div>`);
    const nav = `<nav class="mm" aria-label="Main menu" data-mm="main" data-mm-trigger="hover" data-mm-mobile="drill" data-mm-ready>
        <ul class="mm__bar" id="mm-main-bar">
          <li class="mm__item"><a class="mm__link" href="/men.html" data-mm-target="c11">Men</a>${panel('mm-main-p-men')}</li>
          <li class="mm__item"><a class="mm__link" href="/gear.html" data-mm-target="c3">Gear</a>${panel('mm-main-p-gear')}</li>
        </ul>
      </nav>`;
    document.body.innerHTML = placed === 'in the header'
        ? `<header class="page-header"></header><div class="sections nav-sections">${nav}</div><div class="breadcrumbs"></div>`
        : `<header class="page-header"></header><div class="sections nav-sections"></div><div class="breadcrumbs"></div><footer>${nav}</footer>`;
    const found = document.querySelector<HTMLElement>('nav[data-mm]');
    assert.ok(found !== null);
    return found;
}

/** The menu's core: counts the requests for submenus and fills the empty panels when told, or at once. */
function fakeCore(nav: HTMLElement, answers: 'when told' | 'at once'): { asked(): number; answer(): void } {
    let asked = 0;
    const answer = (): void => {
        const panels = Array.from(nav.querySelectorAll<HTMLElement>('[data-mm-panel][data-mm-empty]'));
        panels.forEach((panel) => {
            panel.innerHTML = SUBMENUS[panel.id] ?? '';
            panel.removeAttribute('data-mm-empty');
        });
        nav.dispatchEvent(new CustomEvent('mm:loaded', { detail: { panels } }));
    };
    nav.addEventListener('mm:load', () => {
        asked += 1;
        if (answers === 'at once') {
            answer();
        }
    });
    return { asked: () => asked, answer };
}

/** The platform's product breadcrumbs, as the loader hands the widget to its mixins; with the extension applied. */
function breadcrumbs(): { list: Crumb[]; drawn: string[][]; render(address: string): void } {
    const list: Crumb[] = [HOME];
    const drawn: string[][] = [];

    class PlatformBreadcrumbs {
        address = '';

        _render(): void {
            this._appendCatalogCrumbs();
            drawn.push(list.map((crumb) => crumb.label));
        }

        _appendCatalogCrumbs(): void {
            const crumbs = this._resolveCategoryCrumbs();
            assert.ok(Array.isArray(crumbs));
            list.push(...(crumbs as Crumb[]), PRODUCT);
        }

        _resolveCategoryCrumbs(): unknown {
            return [THEME_MENU_CRUMB];
        }

        _resolveCategoryUrl(): unknown {
            return this.address;
        }
    }

    const jquery = Object.assign(() => undefined, {
        mage: {} as Record<string, unknown>,
        widget(name: string, base: unknown, prototype: Record<string, unknown>): unknown {
            assert.equal(base, PlatformBreadcrumbs);
            class Extended extends PlatformBreadcrumbs {}
            for (const [key, method] of Object.entries(prototype)) {
                if (typeof method !== 'function') {
                    continue;
                }
                const parent: unknown = Reflect.get(PlatformBreadcrumbs.prototype, key);
                Reflect.set(Extended.prototype, key, function wrapped(this: object, ...args: unknown[]): unknown {
                    const saved: unknown = Reflect.get(this, '_super');
                    Reflect.set(this, '_super', (...more: unknown[]): unknown => (typeof parent === 'function' ? parent.apply(this, more) : undefined));
                    try {
                        const result: unknown = method.apply(this, args);
                        return result;
                    } finally {
                        Reflect.set(this, '_super', saved);
                    }
                });
            }
            jquery.mage[name.replace('mage.', '')] = Extended;
            return Extended;
        },
    });

    assert.equal(typeof factory, 'function');
    const mixin: unknown = typeof factory === 'function' ? factory(jquery, list) : undefined;
    const widget: unknown = typeof mixin === 'function' ? mixin(PlatformBreadcrumbs) : undefined;
    assert.equal(typeof widget, 'function');
    const Widget = widget as typeof PlatformBreadcrumbs;

    return {
        list,
        drawn,
        render(address) {
            const instance = new Widget();
            instance.address = address;
            instance._render();
        },
    };
}

it("takes the category crumbs from the header menu's trail to the address the platform resolved, in the platform's shape, asking nothing", () => {
    const nav = productPage('in the header', ['mm-main-p-gear']);
    const core = fakeCore(nav, 'when told');
    const { list, drawn, render } = breadcrumbs();

    render('https://shop.test/men/tops/jackets.html');

    assert.deepEqual({ list, drawn: drawn.length, asked: core.asked() }, {
        list: [
            HOME,
            { name: 'category', label: 'Men', link: 'https://shop.test/men.html', title: '' },
            { name: 'category', label: 'Tops', link: 'https://shop.test/men/tops.html', title: '' },
            { name: 'category', label: 'Jackets', link: 'https://shop.test/men/tops/jackets.html', title: '' },
            PRODUCT,
        ],
        drawn: 1,
        asked: 0,
    });
});

it("reads only the menu in the header: placed anywhere else, it leaves the crumbs to the platform's own method", async () => {
    const drawnOn: string[][][] = [];
    for (const placed of ['in the header', 'in the footer'] as const) {
        productPage(placed);
        const { drawn, render } = breadcrumbs();
        render('https://shop.test/men/tops/jackets.html');
        drawnOn.push(drawn);
        await GlobalRegistrator.unregister();
    }

    assert.deepEqual(drawnOn, [
        [['Home', 'Men', 'Tops', 'Jackets', 'Storm Jacket']],
        [['Home', "from the theme's menu", 'Storm Jacket']],
    ]);
});

it('shows Home and the product when the menu does not link the category, asking nothing when every submenu is in the page', () => {
    const nav = productPage('in the header');
    const core = fakeCore(nav, 'when told');
    const { drawn, render } = breadcrumbs();

    render('https://shop.test/women.html');

    assert.deepEqual({ drawn, asked: core.asked() }, { drawn: [['Home', 'Storm Jacket']], asked: 0 });
});

it('with the submenus still to come, asks for them once and, when they are in, draws the trail before the product', () => {
    const nav = productPage('in the header', ['mm-main-p-men', 'mm-main-p-gear']);
    const core = fakeCore(nav, 'when told');
    const { drawn, render } = breadcrumbs();

    render('https://shop.test/men/tops/jackets.html');
    const before = drawn.map((labels) => [...labels]);
    core.answer();

    assert.deepEqual({ before, after: drawn, asked: core.asked() }, {
        before: [['Home', 'Storm Jacket']],
        after: [['Home', 'Storm Jacket'], ['Home', 'Men', 'Tops', 'Jackets', 'Storm Jacket']],
        asked: 1,
    });
});

it('draws the trail once when the submenus arrive while they are asked for (a copy the browser kept)', () => {
    const nav = productPage('in the header', ['mm-main-p-men', 'mm-main-p-gear']);
    const core = fakeCore(nav, 'at once');
    const { drawn, render } = breadcrumbs();

    render('https://shop.test/men/tops/jackets.html');

    assert.deepEqual({ drawn, asked: core.asked() }, { drawn: [['Home', 'Men', 'Tops', 'Jackets', 'Storm Jacket']], asked: 1 });
});

it('asks for no submenus when the platform resolved no category address (a product page reached directly)', () => {
    const nav = productPage('in the header', ['mm-main-p-men', 'mm-main-p-gear']);
    const core = fakeCore(nav, 'when told');
    const { drawn, render } = breadcrumbs();

    render('');

    assert.deepEqual({ drawn, asked: core.asked() }, { drawn: [['Home', 'Storm Jacket']], asked: 0 });
});
