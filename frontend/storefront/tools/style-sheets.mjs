/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The menu's style sheets for a table of breakpoints, worked out from plain CSS sources. It knows no theme family:
 * whoever calls it gives the table (breakpoint name → the smallest width it starts at, in pixels).
 *
 * It writes, as file name → CSS:
 * - `critical-<name>.css` for every breakpoint the bar may start at: the critical sources for a bar that starts
 *   there, the screens a part may be left off (`mm-hide-<name>`, every breakpoint of the table), and the phone
 *   screen of a menu whose bar starts there (`mm-hide-phone`, below that breakpoint);
 * - `menu.css`, one full stylesheet for every menu of the table: the full sources for each breakpoint the bar may
 *   start at, the grid (`mm-w-<n>`, and `mm-w-<name>-<n>` for every breakpoint), and the phone screen of every
 *   menu, each below the breakpoint its own bar starts at.
 *
 * The phone screen is every family's: below the width its bar starts at, a menu is a drawer, so a part left off
 * phones is hidden there inside its own menu, whatever bar another menu of the page has. No breakpoint may take its
 * name.
 *
 * In a source, `@media (--mm-bar) { … }` holds the rules of a menu while it is a bar and `@media (--mm-drawer) { … }`
 * those of a menu while it is a drawer; inside them, `.mm--bar` stands for the `nav` of a menu whose bar starts at
 * the breakpoint (the template prints `mm--bar-<name>`). Each such block becomes one media query per breakpoint, its
 * hook named for that breakpoint, so menus that start their bar at different breakpoints share one stylesheet and do
 * not disturb each other. The output is minified and depends on nothing but its input.
 */

/** A table the generator cannot write a grid for. */
export class StyleTableError extends Error {
    /**
     * @param {string} message
     */
    constructor(message) {
        super(message);
        this.name = 'StyleTableError';
    }
}

const COLUMNS = 12;
const NAME = /^[A-Za-z0-9][A-Za-z0-9_-]*$/;
const PHONE = 'phone';
const HOOK = /\.mm--bar(?![\w-])/g;
const BAR = '@media (--mm-bar){';
const DRAWER = '@media (--mm-drawer){';

/**
 * The style sheets of the menu for a table of breakpoints
 *
 * @param {Readonly<Record<string, number>>} breakpoints Breakpoint name → the smallest width it starts at, in pixels
 * @param {{ readonly critical: readonly string[], readonly full: readonly string[] }} sources The CSS of the critical
 *        style and of the full stylesheet, in the order they are written
 * @returns {Map<string, string>} File name → CSS
 * @throws {StyleTableError} when the table cannot give a grid: no breakpoint, a name a class cannot carry or the phone
 *         screen has, a width that is not a whole number of pixels from 1 up, two breakpoints of one width
 */
export function styleSheets(breakpoints, sources) {
    const table = ordered(breakpoints);
    const critical = minified(sources.critical.join('\n'));
    const full = minified(sources.full.join('\n'));
    const hidden = screens(table);

    /** @type {Map<string, string>} */
    const sheets = new Map();
    for (const breakpoint of table) {
        sheets.set(`critical-${breakpoint.name}.css`, expanded(critical, [breakpoint]) + hidden + phone([breakpoint]));
    }
    sheets.set('menu.css', expanded(full, table) + grid(table) + phone(table));

    return sheets;
}

/**
 * The table's breakpoints from the narrowest, each checked
 *
 * @param {Readonly<Record<string, number>>} breakpoints
 * @returns {{ name: string, width: number }[]}
 */
function ordered(breakpoints) {
    const table = Object.entries(breakpoints).map(([name, width]) => ({ name, width }));
    if (table.length === 0) {
        throw new StyleTableError('The table names no breakpoint.');
    }
    for (const { name, width } of table) {
        if (!NAME.test(name)) {
            throw new StyleTableError(`The breakpoint "${name}" cannot be part of a class name.`);
        }
        if (name === PHONE) {
            throw new StyleTableError(`A breakpoint cannot be named "${PHONE}", the screen below the bar.`);
        }
        if (!Number.isInteger(width) || width < 1) {
            throw new StyleTableError(`The breakpoint "${name}" starts at ${width}, not at a whole number of pixels from 1.`);
        }
    }
    table.sort((one, other) => one.width - other.width);
    table.forEach((breakpoint, index) => {
        const next = table[index + 1];
        if (next !== undefined && next.width === breakpoint.width) {
            throw new StyleTableError(`The breakpoints "${breakpoint.name}" and "${next.name}" start at one width.`);
        }
    });

    return table;
}

/**
 * The CSS with each bar block and drawer block written once for every breakpoint given
 *
 * @param {string} css Minified
 * @param {readonly { name: string, width: number }[]} breakpoints
 * @returns {string}
 */
function expanded(css, breakpoints) {
    let out = '';
    let at = 0;
    for (;;) {
        const bar = css.indexOf(BAR, at);
        const drawer = css.indexOf(DRAWER, at);
        const start = bar === -1 ? drawer : drawer === -1 ? bar : Math.min(bar, drawer);
        if (start === -1) {
            return out + outside(css.slice(at));
        }
        const opening = start === bar ? BAR : DRAWER;
        const end = closing(css, start + opening.length);
        const body = css.slice(start + opening.length, end);
        out += outside(css.slice(at, start));
        for (const { name, width } of breakpoints) {
            const query = opening === BAR ? `(min-width:${width}px)` : `(max-width:${below(width)}px)`;
            out += `@media ${query}{${body.replace(HOOK, `.mm--bar-${name}`)}}`;
        }
        at = end + 1;
    }
}

/**
 * CSS outside the bar and drawer blocks, which may not name a breakpoint's menu
 *
 * @param {string} css
 * @returns {string}
 */
function outside(css) {
    if (HOOK.test(css)) {
        HOOK.lastIndex = 0;
        throw new Error('A rule outside a bar or drawer block names `.mm--bar`, which only such a block can scope.');
    }

    return css;
}

/**
 * Where the block whose body starts at a position closes
 *
 * @param {string} css
 * @param {number} from
 * @returns {number} The position of its closing brace
 */
function closing(css, from) {
    let depth = 1;
    for (let at = from; at < css.length; at++) {
        depth += css[at] === '{' ? 1 : css[at] === '}' ? -1 : 0;
        if (depth === 0) {
            return at;
        }
    }
    throw new Error('A bar or drawer block of the sources is not closed.');
}

/**
 * The last width below a breakpoint, as a media query reads it
 *
 * @param {number} width
 * @returns {string}
 */
function below(width) {
    return (width - 0.02).toFixed(2);
}

/**
 * The classes of the screens a part is not shown on: from a breakpoint up to the next, the last one upwards
 *
 * @param {readonly { name: string, width: number }[]} table
 * @returns {string}
 */
function screens(table) {
    return table.map(({ name, width }, index) => {
        const next = table[index + 1];
        const query = `(min-width:${width}px)` + (next === undefined ? '' : ` and (max-width:${below(next.width)}px)`);
        return `@media ${query}{.mm-hide-${name}{display:none!important}}`;
    }).join('');
}

/**
 * The phone screen of the menus whose bar starts at each breakpoint given: below that breakpoint, inside such a menu
 *
 * @param {readonly { name: string, width: number }[]} breakpoints
 * @returns {string}
 */
function phone(breakpoints) {
    return breakpoints.map(({ name, width }) => `@media (max-width:${below(width)}px)`
        + `{.mm--bar-${name} .mm-hide-${PHONE}{display:none!important}}`).join('');
}

/**
 * The widths of the twelve-column grid: the base widths, then each breakpoint's from that breakpoint up, narrowest
 * first, so the widest breakpoint at or below the screen that names a width wins
 *
 * @param {readonly { name: string, width: number }[]} table
 * @returns {string}
 */
function grid(table) {
    const widths = (/** @type {string} */ prefix) => Array.from(
        { length: COLUMNS },
        (_, index) => `.${prefix}${index + 1}{grid-column:span ${index + 1}}`,
    ).join('');

    return widths('mm-w-') + table.map(({ name, width }) => `@media (min-width:${width}px){${widths(`mm-w-${name}-`)}}`).join('');
}

/**
 * CSS without comments and without the white space it does not need
 *
 * White space before a colon is kept, so a selector such as `.a :focus` keeps its meaning.
 *
 * @param {string} css
 * @returns {string}
 */
function minified(css) {
    return css
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .replace(/\s+/g, ' ')
        .replace(/\s*([{};,>])\s*/g, '$1')
        .replace(/:\s+/g, ':')
        .replace(/\s*!important/g, '!important')
        .replace(/;}/g, '}')
        .trim();
}
