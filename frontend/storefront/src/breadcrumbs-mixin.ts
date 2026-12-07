/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The entry of the built mixin of the platform's breadcrumbs widget, `view/frontend/web/js/breadcrumbs-mixin.js`:
 * an anonymous module whose dependencies are the library's jQuery (its widget factory) and the platform's list of
 * crumbs. Its value is the function the module loader calls with the widget, applied after the catalogue's mixin,
 * which takes the product page's category crumbs from this module's menu. When either dependency is not what the
 * mixin uses, the widget is handed back unchanged.
 */
import { categoryCrumbsFromMenu, type WidgetFactory } from './breadcrumbs/category-crumbs.ts';

const isWidgetFactory = (value: unknown): value is WidgetFactory => typeof value === 'function'
    && 'widget' in value
    && typeof value.widget === 'function';

const unchanged = (widget: unknown): unknown => widget;

if (typeof define === 'function' && define.amd !== undefined) {
    define(['jquery', 'Magento_Theme/js/model/breadcrumb-list'], (jquery: unknown, list: unknown) => {
        if (!isWidgetFactory(jquery) || !Array.isArray(list)) {
            return unchanged;
        }
        const crumbs: unknown[] = list;
        return categoryCrumbsFromMenu(jquery, crumbs, document);
    });
}
