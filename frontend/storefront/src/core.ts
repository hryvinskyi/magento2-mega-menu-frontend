/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The entry of the built core, `view/frontend/web/js/core.js`. Its value is `{ start }`: an anonymous module without
 * dependencies where a module loader is present, otherwise the one namespace `window.hryvinskyiMegaMenu`, for a
 * page that loads the core as a plain script.
 */
import { start } from './main.ts';

const core = Object.freeze({ start });

if (typeof define === 'function' && define.amd !== undefined) {
    define([], () => core);
} else {
    window.hryvinskyiMegaMenu = core;
}
