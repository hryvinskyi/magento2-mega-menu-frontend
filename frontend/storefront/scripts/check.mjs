/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The type check of every project of this workspace:
 * - tsconfig.json: all sources and tests, with the DOM;
 * - tsconfig.inner.json: the domain and the application alone, without the DOM or Node, so a rule that reached for
 *   the page, the browser or Node would not compile;
 * - tsconfig.scripts.json: these scripts.
 *
 * The workspace maps the specifiers of the sources it builds in from another package in its own tsconfig.json, one
 * candidate location per layout that package may be installed in. Before anything is compiled, each mapped specifier
 * must resolve to a file that exists; otherwise the check stops with a message naming the specifier and every place
 * tried, rather than the compiler's "cannot find module".
 *
 * Exits non-zero when a specifier resolves nowhere or a project does not check clean.
 */
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { WORKSPACE } from './entries.mjs';

const TSC = join(WORKSPACE, 'node_modules', 'typescript', 'bin', 'tsc');
const PROJECTS = ['tsconfig.json', 'tsconfig.inner.json', 'tsconfig.scripts.json'];

/**
 * The specifiers the workspace's tsconfig maps to another package's sources: the menu's preview protocol, and the
 * parts every storefront preview builds its frame script from.
 */
const PUBLISHED = Object.freeze([
    'Hryvinskyi_MegaMenuApi/preview-protocol',
    'Hryvinskyi_StorefrontPreview/preview-frame',
]);

/**
 * A parsed JSON object, or an empty one for anything else
 *
 * @param {unknown} value
 * @returns {Record<string, unknown>}
 */
function objectOf(value) {
    return typeof value === 'object' && value !== null && !Array.isArray(value) ? { ...value } : {};
}

/**
 * The places the workspace's tsconfig maps a specifier to, made absolute
 *
 * @param {string} specifier
 * @returns {string[]}
 */
function mappedPlaces(specifier) {
    /** @type {unknown} */
    const parsed = JSON.parse(readFileSync(join(WORKSPACE, 'tsconfig.json'), 'utf8'));
    const targets = objectOf(objectOf(objectOf(parsed)['compilerOptions'])['paths'])[specifier];

    return (Array.isArray(targets) ? targets : [])
        .filter(function (/** @type {unknown} */ target) {
            return typeof target === 'string';
        })
        .map(function (/** @type {string} */ target) {
            return resolve(WORKSPACE, target);
        });
}

let clean = true;
for (const specifier of PUBLISHED) {
    const places = mappedPlaces(specifier);
    const found = places.find(function (place) {
        return existsSync(place);
    });
    if (found === undefined) {
        process.stderr.write(`${specifier} resolves to no file: install the package that publishes it, or check it `
            + `out beside this module. Tried:\n  ${places.join('\n  ')}\n`);
        clean = false;
    } else {
        process.stdout.write(`${specifier}: ${found}\n`);
    }
}
for (const project of clean ? PROJECTS : []) {
    const run = spawnSync(process.execPath, [TSC, '--noEmit', '-p', join(WORKSPACE, project)], { cwd: WORKSPACE, stdio: 'inherit' });
    process.stdout.write(`${project}: ${run.status === 0 ? 'clean' : 'failed'}\n`);
    clean = run.status === 0 && clean;
}
process.exitCode = clean ? 0 : 1;
