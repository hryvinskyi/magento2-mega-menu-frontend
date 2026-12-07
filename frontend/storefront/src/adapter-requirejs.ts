/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The entry of the built adapter for the platform's module loader, `view/frontend/web/js/adapter/requirejs.js`: an
 * anonymous module that depends on the core by its module id, so the loader fetches the core once as a file of its
 * own. Its value is the function the platform's script library calls with an init block's config and the element
 * the block names; it starts the menu on that `nav` with the browser's timers and screen.
 */
import { mediaScreen } from './adapters/media-screen.ts';
import { type MenuCore, startOnTheme } from './requirejs/start-on-theme.ts';

const CORE = 'Hryvinskyi_MegaMenuFrontend/js/core';

const isCore = (value: unknown): value is MenuCore => typeof value === 'object'
    && value !== null
    && 'start' in value
    && typeof value.start === 'function';

if (typeof define === 'function' && define.amd !== undefined) {
    define([CORE], (core: unknown) => (_config: unknown, element: unknown): void => {
        if (!(element instanceof HTMLElement) || !isCore(core)) {
            return;
        }
        const window = element.ownerDocument.defaultView;
        if (window === null) {
            return;
        }
        startOnTheme(element, core, {
            timers: {
                after(ms, run) {
                    const timer = window.setTimeout(run, ms);
                    return () => window.clearTimeout(timer);
                },
            },
            screen: (barFrom) => mediaScreen(window, barFrom),
        });
    });
}
