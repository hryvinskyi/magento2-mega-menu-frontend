/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Proves the committed scripts and style sheets are exactly what the sources build to: rebuilds everything
 * scripts/entries.mjs lists into a temporary directory and compares each file byte for byte with its committed copy
 * in view/frontend/web/. A script output that differs or is not committed fails the check (exit code 1), and so does
 * a style sheet that differs, is not committed, or is committed in a set's directory without being built. Only what
 * is listed is compared: web/ may hold files this workspace does not build.
 */
import { execFileSync } from 'node:child_process';
import { mkdtemp, readdir, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { OUT_DIR, OUTPUTS, STYLES, WORKSPACE } from './entries.mjs';

/**
 * A file's bytes; null when it does not exist.
 *
 * @param {string} path
 * @returns {Promise<Buffer | null>}
 */
async function bytesOf(path) {
    try {
        return await readFile(path);
    } catch (error) {
        if (error instanceof Error && 'code' in error && error.code === 'ENOENT') {
            return null;
        }
        throw error;
    }
}

/**
 * The names of the files in a directory; none when it does not exist.
 *
 * @param {string} path
 * @returns {Promise<string[]>}
 */
async function filesOf(path) {
    try {
        return (await readdir(path, { withFileTypes: true })).filter((entry) => entry.isFile()).map((entry) => entry.name);
    } catch (error) {
        if (error instanceof Error && 'code' in error && error.code === 'ENOENT') {
            return [];
        }
        throw error;
    }
}

/**
 * What is wrong with one committed file against its rebuilt copy, if anything.
 *
 * @param {string} rebuiltPath
 * @param {string} committedPath
 * @returns {Promise<string | null>}
 */
async function compare(rebuiltPath, committedPath) {
    const [rebuilt, kept] = await Promise.all([bytesOf(rebuiltPath), bytesOf(committedPath)]);
    if (kept === null) {
        return `missing: ${committedPath} is built but not committed`;
    }
    if (rebuilt === null) {
        return `not built: ${committedPath} is committed but its sources do not build it`;
    }
    return rebuilt.equals(kept) ? null : `differs: ${committedPath} does not match what its sources build to`;
}

const scratch = await mkdtemp(join(tmpdir(), 'mega-menu-storefront-build-'));
/** @type {(string | null)[]} */
const results = [];
try {
    execFileSync(process.execPath, [join(WORKSPACE, 'scripts/build.mjs'), '--out', scratch], { stdio: 'inherit' });
    for (const output of OUTPUTS) {
        results.push(await compare(join(scratch, output.file), join(OUT_DIR, output.file)));
    }
    for (const styles of STYLES) {
        const files = new Set([...await filesOf(join(scratch, styles.dir)), ...await filesOf(join(OUT_DIR, styles.dir))]);
        for (const file of [...files].sort()) {
            results.push(await compare(join(scratch, styles.dir, file), join(OUT_DIR, styles.dir, file)));
        }
    }
} finally {
    await rm(scratch, { recursive: true, force: true });
}

const problems = results.filter((problem) => problem !== null);
if (problems.length > 0) {
    process.stderr.write(`The committed build is out of date. Run npm run build.\n  ${problems.join('\n  ')}\n`);
    process.exit(1);
}
process.stdout.write(`The committed build in ${OUT_DIR} matches its sources.\n`);
