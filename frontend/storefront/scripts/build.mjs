/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Builds everything scripts/entries.mjs lists into the module's view/frontend/web/ (or `--out <dir>`).
 *
 * Each script output is one classic script, minified, for browsers that run ES2022: its entry and everything it
 * imports in one function scope, so the page loads it with no loader and no other file. An output that would still
 * import anything fails the build. Each set of style sheets is written by tools/build-styles.mjs, the command another
 * module runs for its own table of breakpoints. Every output is deterministic (no timestamps), so verify-build can
 * compare it byte for byte.
 */
import { execFileSync } from 'node:child_process';
import { build } from 'esbuild';
import { mkdir, writeFile } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { parseArgs } from 'node:util';
import { OUT_DIR, OUTPUTS, STYLES, WORKSPACE } from './entries.mjs';

const BANNER = '/*! Built from frontend/storefront by npm run build: edit the sources, not this file. */';

/**
 * One output, built in memory.
 *
 * @param {string} entry the entry, relative to the workspace
 * @returns {Promise<Uint8Array>}
 */
async function buildOne(entry) {
    const result = await build({
        entryPoints: [join(WORKSPACE, entry)],
        absWorkingDir: WORKSPACE,
        tsconfig: join(WORKSPACE, 'tsconfig.json'),
        bundle: true,
        format: 'iife',
        platform: 'browser',
        target: 'es2022',
        minify: true,
        legalComments: 'none',
        banner: { js: BANNER },
        charset: 'utf8',
        metafile: true,
        write: false,
        logLevel: 'warning',
    });
    const imports = Object.values(result.metafile.outputs).flatMap((output) => output.imports);
    if (imports.length > 0) {
        throw new Error(`${entry} still imports ${imports.map((item) => item.path).join(', ')}; an output is self-contained`);
    }
    const [file] = result.outputFiles;
    if (file === undefined || result.outputFiles.length !== 1) {
        throw new Error(`${entry}: expected exactly one output file`);
    }
    return file.contents;
}

const { values } = parseArgs({ options: { out: { type: 'string' } } });
const outDir = resolve(values.out ?? OUT_DIR);

for (const output of OUTPUTS) {
    const target = join(outDir, output.file);
    const contents = await buildOne(output.entry);
    await mkdir(dirname(target), { recursive: true });
    await writeFile(target, contents);
}
for (const styles of STYLES) {
    execFileSync(process.execPath, [
        join(WORKSPACE, 'tools/build-styles.mjs'),
        '--breakpoints', styles.breakpoints,
        '--out', join(outDir, styles.dir),
        ...styles.addCritical.flatMap((file) => ['--add-critical', join(WORKSPACE, file)]),
        ...styles.addFull.flatMap((file) => ['--add-full', join(WORKSPACE, file)]),
    ], { stdio: 'inherit' });
}
process.stdout.write(`Built ${OUTPUTS.length} script(s) and ${STYLES.length} set(s) of style sheets into ${outDir}\n`);
