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
 * Exits non-zero when a project does not check clean.
 */
import { spawnSync } from 'node:child_process';
import { join } from 'node:path';
import { WORKSPACE } from './entries.mjs';

const TSC = join(WORKSPACE, 'node_modules', 'typescript', 'bin', 'tsc');
const PROJECTS = ['tsconfig.json', 'tsconfig.inner.json', 'tsconfig.scripts.json'];

let clean = true;
for (const project of PROJECTS) {
    const run = spawnSync(process.execPath, [TSC, '--noEmit', '-p', join(WORKSPACE, project)], { cwd: WORKSPACE, stdio: 'inherit' });
    process.stdout.write(`${project}: ${run.status === 0 ? 'clean' : 'failed'}\n`);
    clean = run.status === 0 && clean;
}
process.exitCode = clean ? 0 : 1;
