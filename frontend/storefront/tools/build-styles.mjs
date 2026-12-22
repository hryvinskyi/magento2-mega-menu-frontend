/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Writes the menu's style sheets for a table of breakpoints into a directory:
 *
 *   node tools/build-styles.mjs --breakpoints xs=480,s=640,m=768 --out <directory>
 *       [--add-critical <file.css>]... [--add-full <file.css>]...
 *
 * `--breakpoints` names each breakpoint the bar may start at with the smallest width it starts at, in pixels. The
 * style sheets come from the sources in this workspace's `styles/` that `sources.mjs` lists; a family adds rules
 * of its own, such as those its theme's header needs, with `--add-critical` and `--add-full`, which are written after
 * the menu's own. The directory receives `critical-<name>.css` for each breakpoint and `menu.css` (see
 * style-sheets.mjs). It needs nothing installed: a module that serves another table of breakpoints runs it from its
 * own build.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { SOURCES } from './sources.mjs';
import { styleSheets } from './style-sheets.mjs';

const STYLES = new URL('../styles/', import.meta.url);

const { values } = parseArgs({
    options: {
        breakpoints: { type: 'string' },
        out: { type: 'string' },
        'add-critical': { type: 'string', multiple: true, default: [] },
        'add-full': { type: 'string', multiple: true, default: [] },
    },
});
if (values.breakpoints === undefined || values.out === undefined) {
    throw new Error('Usage: build-styles.mjs --breakpoints <name>=<px>,… --out <directory> '
        + '[--add-critical <file>]… [--add-full <file>]…');
}

/** @type {Record<string, number>} */
const breakpoints = {};
for (const pair of values.breakpoints.split(',')) {
    const [name = '', width = ''] = pair.split('=');
    breakpoints[name.trim()] = Number(width.trim());
}

const read = (/** @type {readonly string[]} */ paths) => Promise.all(paths.map((path) => readFile(path, 'utf8')));
const own = (/** @type {readonly string[]} */ files) => files.map((file) => fileURLToPath(new URL(file, STYLES)));
const sheets = styleSheets(breakpoints, {
    critical: await read([...own(SOURCES.critical), ...values['add-critical']]),
    full: await read([...own(SOURCES.full), ...values['add-full']]),
});

const out = resolve(values.out);
await mkdir(out, { recursive: true });
for (const [file, css] of sheets) {
    await writeFile(join(out, file), css);
}
process.stdout.write(`Wrote ${sheets.size} style sheet(s) into ${out}\n`);
