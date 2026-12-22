/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What the build produces from this workspace, in the module's view/frontend/web/:
 * - each script output: one self-contained classic script, built from its entry;
 * - each set of style sheets: the menu's styles for one theme family's table of breakpoints, written by
 *   tools/build-styles.mjs with the rules that family adds.
 * A script or a set of style sheets is added by adding it here; verify-build covers everything listed.
 */
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

/** This workspace's directory. */
export const WORKSPACE = resolve(dirname(fileURLToPath(import.meta.url)), '..');

/** Where the outputs are committed. */
export const OUT_DIR = resolve(WORKSPACE, '../../view/frontend/web');

/** Each script output, relative to OUT_DIR, and its entry, relative to the workspace. */
export const OUTPUTS = Object.freeze([
    Object.freeze({ file: 'js/core.js', entry: 'src/core.ts' }),
    Object.freeze({ file: 'js/adapter/requirejs.js', entry: 'src/adapter-requirejs.ts' }),
    Object.freeze({ file: 'js/breadcrumbs-mixin.js', entry: 'src/breadcrumbs-mixin.ts' }),
    Object.freeze({ file: 'js/preview.js', entry: 'src/preview.ts' }),
    Object.freeze({ file: 'js/search.js', entry: 'src/search.ts' }),
]);

/**
 * Each set of style sheets: its directory, relative to OUT_DIR; the table of breakpoints of the family it serves
 * (the widths the family's theme registration gives); the critical and the full rules the family adds, relative to
 * the workspace.
 */
export const STYLES = Object.freeze([
    Object.freeze({
        dir: 'css/standard',
        breakpoints: 'xs=480,s=640,m=768,l=1024,xl=1440',
        addCritical: Object.freeze(['styles/theme-header.css']),
        addFull: Object.freeze(['styles/theme-drawer.css']),
    }),
]);
