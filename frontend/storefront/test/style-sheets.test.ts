/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The style generator, run on the workspace's own sources for a table of three breakpoints, and what its sheets do
 * to a document in a browser window of a given width: the grid, the screens a part is not shown on, the closed
 * panels of the first paint, and each menu laid out by its own breakpoint. The table is not this module's: the
 * generator knows no family.
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { describe, it } from 'node:test';
import { Window } from 'happy-dom';
import { SOURCES as FILES } from '../tools/sources.mjs';
import { StyleTableError, styleSheets } from '../tools/style-sheets.mjs';

const TABLE = Object.freeze({ wider: 1100, narrow: 500, wide: 800 });
const BREAKPOINTS = ['narrow', 'wide', 'wider'] as const;
const WIDTHS: Readonly<Record<(typeof BREAKPOINTS)[number], number>> = TABLE;

async function source(name: string): Promise<string> {
    return readFile(new URL(`../styles/${name}`, import.meta.url), 'utf8');
}

const SOURCES = Object.freeze({
    critical: Object.freeze(await Promise.all(FILES.critical.map(source))),
    full: Object.freeze(await Promise.all(FILES.full.map(source))),
});
const SHEETS = styleSheets(TABLE, SOURCES);

function sheet(name: string): string {
    const css = SHEETS.get(name);
    if (css === undefined) {
        throw new Error(`The generator wrote no ${name}`);
    }
    return css;
}

/** Every critical style and the full stylesheet, as a page that holds menus of every breakpoint has them. */
const ALL = [...BREAKPOINTS.map((name) => sheet(`critical-${name}.css`)), sheet('menu.css')];

/** A document of a window of the given width, styled by the given sheets, holding the given body. */
function page(width: number, sheets: readonly string[], body: string): Window {
    const window = new Window({ width, height: 900 });
    window.document.head.innerHTML = sheets.map((css) => `<style>${css}</style>`).join('');
    window.document.body.innerHTML = body;
    return window;
}

function computed(window: Window, selector: string, property: string): string {
    const element = window.document.querySelector(selector);
    if (element === null) {
        throw new Error(`The page holds no ${selector}`);
    }
    return window.getComputedStyle(element).getPropertyValue(property);
}

/** A menu whose bar starts at a breakpoint, with one item whose panel is open. */
function menu(id: string, barFrom: string): string {
    return `<nav class="mm mm--align-center mm--bar-${barFrom}" id="${id}" data-mm-ready data-mm-mobile="drill">`
        + '<ul class="mm__bar"><li class="mm__item" data-mm-open>'
        + '<a class="mm__link" href="/bags.html">Bags</a>'
        + '<div class="mm__panel mm__panel--mega" data-mm-panel><div class="mm__cols"></div></div>'
        + '</li></ul></nav>';
}

/** A menu that is a bar, with an open panel holding the given content. */
function panel(content: string, ready = true): string {
    return `<nav class="mm mm--bar-wide mm--caps"${ready ? ' data-mm-ready' : ''}><ul class="mm__bar">`
        + '<li class="mm__item" data-mm-open><a class="mm__link" id="title" href="/bags.html">Bags</a>'
        + `<div class="mm__panel mm__panel--mega" data-mm-panel>${content}</div></li></ul></nav>`;
}

describe('what a panel looks like', () => {
    it('underlines the link to the page being viewed, in the bar and in a panel', () => {
        const window = page(
            900,
            ALL,
            panel('<div class="mm__links"><a class="mm__link" id="here" aria-current="page" href="/t">Totes</a>'
                + '<a class="mm__link" id="other" href="/c">Clutches</a></div>')
                .replace('id="title"', 'id="title" aria-current="page"'),
        );

        assert.deepEqual(
            ['#title', '#here', '#other'].map((link) => computed(window, link, 'text-decoration')),
            ['underline', 'underline', 'none'],
        );
    });

    it('prints a badge in the ink on the ground of its panel, and one in the bar in the accent, as typed', () => {
        const badge = (id: string): string => `<span class="mm__badge" id="${id}">New</span>`;
        const window = page(900, ALL, panel(badge('in-panel')).replace('>Bags</a>', `>Bags${badge('in-bar')}</a>`));
        const described = (id: string): readonly string[] =>
            ['background-color', 'color', 'text-transform'].map((property) => computed(window, `#${id}`, property));

        assert.deepEqual(
            { panel: described('in-panel'), bar: described('in-bar') },
            { panel: ['#333', '#fff', 'uppercase'], bar: ['#c4281c', '#fff', 'none'] },
        );
    });

    it('sets a special price in the accent and strikes the price it replaces through', () => {
        const window = page(900, ALL, panel('<div class="mm__price"><span class="special-price"><span class="price" id="now">€176</span></span>'
            + '<span class="old-price"><span class="price" id="before">€235</span></span></div>'));

        assert.deepEqual(
            [computed(window, '#now', 'color'), computed(window, '#before', 'text-decoration')],
            ['#c4281c', 'line-through'],
        );
    });

    it('shows the panel of every tab until the script has started, and then the selected one alone', () => {
        const tabs = '<div class="mm__tabpanel" id="one">One</div><div class="mm__tabpanel" id="two" hidden>Two</div>';
        const shown = (ready: boolean): boolean =>
            computed(page(900, ALL, panel(tabs, ready)), '#two', 'display') !== 'none';

        assert.deepEqual({ before: shown(false), after: shown(true) }, { before: true, after: false });
    });

    it('gives a picture the same square beside every title, larger above it, whatever its own shape', () => {
        const link = (id: string, modifier: string): string =>
            `<a class="mm__link${modifier}" href="/x"><img class="mm__pic" id="${id}" width="22" height="30" alt="">Bags</a>`;
        const window = page(900, ['img { height: auto }', ...ALL], '<nav class="mm mm--bar-wide" data-mm-ready>'
            + `<ul class="mm__bar"><li class="mm__item">${link('before', '')}</li>`
            + `<li class="mm__item">${link('above', ' mm__link--above')}</li></ul></nav>`);
        const box = (id: string): string => `${computed(window, `#${id}`, 'width')} ${computed(window, `#${id}`, 'height')}`;

        assert.deepEqual([box('before'), box('above')], ['22px 22px', '44px 44px']);
    });

    it('draws an icon larger above a title than before it, and larger in the bar than in a dropdown', () => {
        const link = (id: string, modifier: string): string =>
            `<a class="mm__link${modifier}" href="/x"><svg class="mm__icon" id="${id}"></svg>Bags</a>`;
        const item = (inner: string): string => `<li class="mm__item">${inner}</li>`;
        const window = page(900, ALL, '<nav class="mm mm--bar-wide" data-mm-ready><ul class="mm__bar">'
            + item(link('bar-before', '')) + item(link('bar-above', ' mm__link--above'))
            + '<li class="mm__item" data-mm-open><div class="mm__panel mm__panel--drop"><ul class="mm__list">'
            + item(link('drop-before', '')) + item(link('drop-above', ' mm__link--above'))
            + '</ul></div></li></ul></nav>');

        assert.deepEqual(
            ['bar-before', 'bar-above', 'drop-before', 'drop-above'].map((id) => computed(window, `#${id}`, 'width')),
            ['20px', '30px', '18px', '24px'],
        );
    });
});

describe('a menu on a phone', () => {
    const list = (opener: string): string => '<nav class="mm mm--bar-wide" data-mm-mobile="drill">'
        + `<button class="mm__burger" id="burger"></button>${opener}<ul class="mm__bar"><li class="mm__item">`
        + '<a class="mm__link" href="/bags.html">Bags</a><button class="mm__toggle" id="toggle"></button>'
        + '<div class="mm__panel" data-mm-panel><a href="/totes.html">Totes</a></div></li></ul></nav>';
    const shown = (window: Window, selector: string): boolean => computed(window, selector, 'display') !== 'none';

    it('shows the list with every submenu once it is opened with no script, and neither before', () => {
        const seen = (state: string): object => {
            const window = page(400, ALL, list(`<details class="mm__open"${state}><summary>Menu</summary></details>`));
            return { list: shown(window, '.mm__bar'), submenu: shown(window, '.mm__panel'), burger: shown(window, '#burger') };
        };

        assert.deepEqual(
            { closed: seen(''), opened: seen(' open') },
            {
                closed: { list: false, submenu: false, burger: false },
                opened: { list: true, submenu: true, burger: false },
            },
        );
    });

    it('stays closed until its script opens it, with the critical style alone', () => {
        const window = page(400, [sheet('critical-wide.css')], list(''));

        assert.deepEqual([shown(window, '.mm__bar'), shown(window, '#burger')], [false, true]);
    });

    it('leaves room for the bottom bar at the foot of the page, and none where the menu is a bar', () => {
        const room = (width: number): string =>
            computed(page(width, ALL, '<nav class="mm mm__bottom mm--bar-wide"></nav>'), 'body', 'padding-bottom');

        assert.match(room(799), /62px/);
        assert.equal(room(800), '');
    });
});

describe('the style generator', () => {
    it('writes a critical style for every breakpoint the bar may start at, and one full stylesheet', () => {
        assert.deepEqual(
            [...SHEETS.keys()].sort(),
            ['critical-narrow.css', 'critical-wide.css', 'critical-wider.css', 'menu.css'],
        );
    });

    it('has a width class for every breakpoint and every column count, from that breakpoint up', () => {
        const wrong: string[] = [];
        for (const name of BREAKPOINTS) {
            for (let columns = 1; columns <= 12; columns++) {
                const at = `mm-w-${name}-${columns}`;
                const window = page(WIDTHS[name], ALL, `<div class="mm__cols"><div class="mm__col mm-w-1 ${at}"></div></div>`);
                if (computed(window, '.mm__col', 'grid-column') !== `span ${columns}`) {
                    wrong.push(at);
                }
            }
        }

        assert.deepEqual(wrong, []);
    });

    it('gives a column the width of the largest breakpoint at or below the screen that names one', () => {
        const column = '<div class="mm__cols"><div class="mm__col mm-w-6 mm-w-narrow-4 mm-w-wider-3"></div></div>';

        assert.deepEqual(
            [499, 500, 1099, 1100].map((width) => computed(page(width, ALL, column), '.mm__col', 'grid-column')),
            ['span 6', 'span 4', 'span 4', 'span 3'],
        );
    });

    it('hides a part on the screen it names: from its breakpoint up to the next one, and the last one upwards', () => {
        const parts = '<div class="mm-hide-wide" id="wide"></div><div class="mm-hide-wider" id="wider"></div>';
        const shown = (width: number, id: string): boolean => computed(page(width, ALL, parts), `#${id}`, 'display') !== 'none';

        assert.deepEqual(
            {
                'wide, below it': shown(799, 'wide'),
                'wide, at it': shown(800, 'wide'),
                'wide, at its last pixel': shown(1099, 'wide'),
                'wide, at the next breakpoint': shown(1100, 'wide'),
                'wider, far above it': shown(3000, 'wider'),
            },
            {
                'wide, below it': true,
                'wide, at it': false,
                'wide, at its last pixel': false,
                'wide, at the next breakpoint': true,
                'wider, far above it': false,
            },
        );
    });

    it('hides a part left off phones below the width its menu becomes a bar at, with the critical style alone', () => {
        const part = '<nav class="mm mm--bar-wide"><div class="mm-hide-phone" id="part"></div></nav>';
        const shown = (width: number): boolean => computed(
            page(width, [sheet('critical-wide.css')], part),
            '#part',
            'display',
        ) !== 'none';

        assert.deepEqual(
            { 'the last pixel below the bar': shown(799), 'the first pixel of the bar': shown(800) },
            { 'the last pixel below the bar': false, 'the first pixel of the bar': true },
        );
    });

    it('hides a part left off phones by its own menu\'s bar in the full stylesheet, whatever bars other menus have', () => {
        const window = page(
            900,
            [sheet('menu.css')],
            '<nav class="mm mm--bar-wide"><div class="mm-hide-phone" id="bar"></div></nav>'
                + '<nav class="mm mm--bar-wider"><div class="mm-hide-phone" id="drawer"></div></nav>',
        );

        assert.deepEqual(
            {
                'in a menu that is a bar from 800': computed(window, '#bar', 'display') !== 'none',
                'in a menu that is a drawer up to 1100': computed(window, '#drawer', 'display') !== 'none',
            },
            { 'in a menu that is a bar from 800': true, 'in a menu that is a drawer up to 1100': false },
        );
    });

    it('keeps a closed panel out of layout with the critical style alone', () => {
        const window = page(
            1200,
            [sheet('critical-wide.css')],
            '<nav class="mm mm--bar-wide"><ul class="mm__bar"><li class="mm__item">'
                + '<a class="mm__link" href="/bags.html">Bags</a>'
                + '<div class="mm__panel mm__panel--mega" data-mm-panel>Bags</div></li></ul></nav>',
        );

        assert.equal(computed(window, '.mm__panel', 'display'), 'none');
    });

    it('lays out each menu by its own breakpoint, so menus of two breakpoints share the full stylesheet', () => {
        const window = page(900, ALL, menu('bar', 'wide') + menu('drawer', 'wider'));
        const liesOverThePage = (id: string): boolean => computed(window, `#${id} .mm__panel`, 'position') === 'absolute';

        assert.deepEqual(
            {
                'the open panel of a menu whose bar starts at 800 lies over the page': liesOverThePage('bar'),
                'the open panel of a menu whose bar starts at 1100 lies over the page': liesOverThePage('drawer'),
            },
            {
                'the open panel of a menu whose bar starts at 800 lies over the page': true,
                'the open panel of a menu whose bar starts at 1100 lies over the page': false,
            },
        );
    });

    it('scopes the critical style of a breakpoint to the menus whose bar starts there', () => {
        const window = page(
            900,
            [sheet('critical-wide.css')],
            '<nav class="mm mm--bar-wide" id="wide"><ul class="mm__bar"></ul></nav>'
                + '<nav class="mm mm--bar-wider" id="wider"><ul class="mm__bar"></ul></nav>',
        );

        assert.deepEqual(
            [computed(window, '#wide .mm__bar', 'display'), computed(window, '#wider .mm__bar', 'display')],
            ['flex', 'block'],
        );
    });

    describe('refuses a table it cannot write a grid for', () => {
        const tables: Readonly<Record<string, Readonly<Record<string, number>>>> = {
            'no breakpoint': {},
            'a name that cannot be part of a class': { 'mid size': 768 },
            'a width that is not a whole number of pixels': { m: 767.5 },
            'a width below one pixel': { m: 0 },
            'two breakpoints of one width': { m: 768, md: 768 },
            'a breakpoint named as the phone screen every family has below its bar': { phone: 480, m: 768 },
        };
        for (const [label, table] of Object.entries(tables)) {
            it(label, () => {
                assert.throws(() => styleSheets(table, SOURCES), StyleTableError);
            });
        }
    });
});
