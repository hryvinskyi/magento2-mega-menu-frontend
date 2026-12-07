/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The category crumbs of the platform's product breadcrumbs widget (`Magento_Catalog/js/product/breadcrumbs`, a
 * mixin of `Magento_Theme/js/view/breadcrumbs`), taken from this module's menu.
 *
 * The platform's widget looks the category up in the markup of the theme's own menu, which this module's menu takes
 * the place of. One method is replaced: the one that resolves the category crumbs. The address of the category is
 * still the widget's to find (its own method knows whether the shop puts category paths in product addresses); the
 * crumbs are the menu's trail to that address, in the shape of the platform's own crumbs, and the widget's options,
 * its template and its other methods stay as they are. With no menu of this module in the header, the platform's
 * method answers.
 *
 * When the trail is not among the links in the page and some of the menu's submenus are still to come, the menu is
 * asked for them; once they are in, the crumbs the widget appended after this method answered are taken back and the
 * widget renders again, so the category crumbs stand before the product's. Nothing is asked when the trail was
 * found, when there is no address to look for, or when every submenu is in the page.
 */
import { LOAD_EVENT, LOADED_EVENT } from '../adapters/dom-events.ts';
import { hasSubmenusToCome, headerMenu, readMenu } from './menu-reader.ts';
import { trailTo } from './trail.ts';

/** A category's crumb, in the shape the platform's breadcrumbs template renders: a link, its text escaped. */
export interface CategoryCrumb {
    readonly name: 'category';
    readonly label: string;
    readonly link: string;
    readonly title: string;
}

/** What is used of the platform's product breadcrumbs widget, as its widget factory runs a method of the extension. */
export interface CatalogBreadcrumbs {
    /** The method this one replaces, as the platform wrote it. */
    _super(): unknown;
    /** The address of the category the visitor came from; '' when there is none. */
    _resolveCategoryUrl(): unknown;
    /** Appends the catalogue's crumbs to the list and draws the list. */
    _render(): unknown;
}

/** The library's widget factory: extends the widget `base` with the methods of `prototype`, returns the result. */
export interface WidgetFactory {
    widget(name: string, base: unknown, prototype: object): unknown;
}

function crumbsTo(nav: HTMLElement, address: string): readonly CategoryCrumb[] {
    return trailTo(readMenu(nav), address).map((link) => ({ name: 'category', label: link.title, link: link.address, title: '' }));
}

/**
 * Asks the menu for its submenus and answers the crumbs to `address` when they arrived while they were asked for (a
 * copy the browser kept); otherwise none, and `drawAgain` runs once they arrive with a trail in them.
 */
function crumbsOnceLoaded(nav: HTMLElement, address: string, drawAgain: () => void): readonly CategoryCrumb[] {
    let asking = true;
    let arrivedWhileAsking = false;
    nav.addEventListener(LOADED_EVENT, () => {
        if (asking) {
            arrivedWhileAsking = true;
            return;
        }
        if (crumbsTo(nav, address).length > 0) {
            drawAgain();
        }
    }, { once: true });
    const view = nav.ownerDocument.defaultView;
    if (view !== null) {
        nav.dispatchEvent(new view.CustomEvent(LOAD_EVENT));
    }
    asking = false;
    return arrivedWhileAsking ? crumbsTo(nav, address) : [];
}

/**
 * The mixin of the platform's breadcrumbs widget: `crumbs` is the platform's list of crumbs, which the widget renders
 * and appends to.
 */
export function categoryCrumbsFromMenu(factory: WidgetFactory, crumbs: unknown[], document: Document): (widget: unknown) => unknown {
    return (widget) => factory.widget('mage.breadcrumbs', widget, {
        _resolveCategoryCrumbs(this: CatalogBreadcrumbs): unknown {
            const nav = headerMenu(document);
            if (nav === null) {
                return this._super();
            }
            const resolved = this._resolveCategoryUrl();
            const address = typeof resolved === 'string' ? resolved : '';
            const found = crumbsTo(nav, address);
            if (found.length > 0 || address === '' || !hasSubmenusToCome(nav)) {
                return found;
            }
            const appendedFrom = crumbs.length;
            return crumbsOnceLoaded(nav, address, () => {
                crumbs.splice(appendedFrom);
                this._render();
            });
        },
    });
}
