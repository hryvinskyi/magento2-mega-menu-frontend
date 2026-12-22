/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The entry of the built script of a render of a draft, `view/frontend/web/js/preview.js`: it tells the screen that
 * shows the render what a person did in the menu, hears what that screen tells it, and keeps the render a render by
 * letting no link of it lead anywhere.
 *
 * Only the render of a draft loads it — the layout of that page alone asks for it — so no page of the shop listens
 * to anything, posts anything or carries a byte of this. It reads the origin of that screen from the attribute the
 * page prints on its own script element rather than from the browser's idea of who framed it, and it posts to that
 * origin and to no other: the browser then delivers nothing when the page is framed by anyone else, or by nobody.
 */
import { configOf, editing } from './preview/editing.ts';
import { startReporting } from './preview/reporting.ts';

const config = configOf(document);
if (config) {
    startReporting(document, window.parent, (reports) => editing(window, config, reports), config.expired);
}
