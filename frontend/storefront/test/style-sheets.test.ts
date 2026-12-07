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
import { StyleTableError, styleSheets } from '../tools/style-sheets.mjs';

const TABLE = Object.freeze({ wider: 1100, narrow: 500, wide: 800 });
const BREAKPOINTS = ['narrow', 'wide', 'wider'] as const;
const WIDTHS: Readonly<Record<(typeof BREAKPOINTS)[number], number>> = TABLE;

async function source(name: string): Promise<string> {
    return readFile(new URL(`../styles/${name}`, import.meta.url), 'utf8');
}

const SOURCES = Object.freeze({
    critical: Object.freeze([await source('critical.css')]),
    full: Object.freeze([await source('menu.css')]),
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
        };
        for (const [label, table] of Object.entries(tables)) {
            it(label, () => {
                assert.throws(() => styleSheets(table, SOURCES), StyleTableError);
            });
        }
    });
});
