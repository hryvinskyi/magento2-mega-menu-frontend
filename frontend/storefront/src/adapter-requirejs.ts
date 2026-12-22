/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The entry of the built adapter for the platform's module loader, `view/frontend/web/js/adapter/requirejs.js`: an
 * anonymous module that depends on the core by its module id, so the loader fetches the core once as a file of its
 * own. Its value is the function the platform's script library calls with an init block's config and the element
 * the block names; it starts the menu on that `nav`. Modules only some menus need are asked for from the page's loader
 * when they are needed.
 */
import type { Load } from './requirejs/customer-cart.ts';
import { type MenuCore, startOnTheme } from './requirejs/start-on-theme.ts';

const CORE = 'Hryvinskyi_MegaMenuFrontend/js/core';

const isCore = (value: unknown): value is MenuCore => typeof value === 'object'
    && value !== null
    && 'start' in value
    && typeof value.start === 'function';

const isLoader = (value: unknown): value is Load => typeof value === 'function';

if (typeof define === 'function' && define.amd !== undefined) {
    define([CORE], (core: unknown) => (_config: unknown, element: unknown): void => {
        if (!(element instanceof HTMLElement) || !isCore(core)) {
            return;
        }
        const loader: unknown = Reflect.get(globalThis, 'require');
        startOnTheme(element, core, isLoader(loader) ? loader : undefined);
    });
}
