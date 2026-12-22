/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Starts the menu on a page of a theme built on the platform's own script library: the core opens and closes the
 * menu, and is told what is the theme's. When the menu stands in the theme's block of sections, that block is its
 * drawer and the theme's button opens it; any other menu of the page (one placed in the footer, say) has nothing to do
 * with them. The bottom bar takes the shop's cart data from the library and opens the theme's search field. Submenus
 * that arrive after the page get the library's `contentUpdated` event on each panel they filled, so the library starts
 * the components their markup names, as it does for markup that was in the page.
 */
import { mediaScreen } from '../adapters/media-screen.ts';
import { followMenu } from '../adapters/replacements.ts';
import { parseConfig } from '../domain/config.ts';
import type { MenuHandle, StartHooks } from '../main.ts';
import { type Load, watchCart } from './customer-cart.ts';
import { readableAsTheBar, themeDrawer } from './theme-drawer.ts';

/** The event the platform's script library answers by starting the components of the markup it reaches. */
export const CONTENT_UPDATED = 'contentUpdated';

/** The theme's search field; it shows itself when it gets the focus. */
const SEARCH_FIELD = 'search';

/** The core, as the module loader hands it over. */
export interface MenuCore {
    start(nav: HTMLElement, hooks: StartHooks): MenuHandle;
}

export interface ThemeMenu {
    /** Stops the core and puts back what was changed on the theme's elements. */
    stop(): void;
}

const nothing = (): void => undefined;

/** Starts the menu; `load` is the page's module loader, asked for the library's cart data when the menu shows it. */
export function startOnTheme(nav: HTMLElement, core: MenuCore, load?: Load): ThemeMenu {
    return followMenu(nav, (current) => mount(current, core, load));
}

function mount(nav: HTMLElement, core: MenuCore, load: Load | undefined): MenuHandle {
    const document = nav.ownerDocument;
    const window = document.defaultView;
    if (window === null) {
        return { stop: nothing, setDrawer: nothing };
    }
    const { barFrom } = parseConfig(nav.querySelector('script[data-mm-config]')?.textContent);
    const drawer = themeDrawer(nav);
    const menu = core.start(nav, {
        managesReplacement: true,
        submenusInserted(panels) {
            panels.forEach((panel) => panel.dispatchEvent(new window.CustomEvent(CONTENT_UPDATED, { bubbles: true })));
        },
        search: {
            exists: () => document.getElementById(SEARCH_FIELD) !== null,
            open: () => document.getElementById(SEARCH_FIELD)?.focus(),
        },
        ...(drawer === undefined ? {} : { drawer }),
        ...(load === undefined ? {} : { watchCart: (told: (cart: unknown) => void) => watchCart(load, told) }),
    });
    const stopReading = drawer === undefined ? nothing : readableAsTheBar(nav, mediaScreen(window, barFrom));

    return {
        stop() {
            menu.stop();
            stopReading();
        },
        setDrawer: menu.setDrawer,
    };
}
