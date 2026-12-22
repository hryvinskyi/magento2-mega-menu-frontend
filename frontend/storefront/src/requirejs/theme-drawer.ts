/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The phone drawer of a theme built on the platform's own script library: its block of sections, of which the menu is
 * one, and the button marked `data-action="toggle-nav"` in its header. The menu opens and closes that block as its own
 * drawer, so everything the theme keeps in the block is under the menu's list.
 *
 * The theme marks every section as hidden from assistive technology while nobody is reading it, and the mark stays on
 * once the screen is wide enough for the menu to be the bar everyone can see and use. While the menu is the bar, the
 * mark is therefore taken off the section that holds it, and put back as it was once the menu is the drawer again,
 * where a closed drawer is rightly hidden.
 */
import type { ThemeDrawer } from '../adapters/dom-drawer.ts';
import type { MediaScreen } from '../adapters/media-screen.ts';

/** The theme's drawer: its block of sections, by the class the theme prints on it. */
export const THEME_DRAWER = '.nav-sections';

/** One section of the block. */
const SECTION = '.nav-sections-item-content';

/** The theme's own button, by the attribute the theme prints on it. */
const BUTTON = '[data-action="toggle-nav"]';

/** The mark on a section, and on everything inside it, that hides it from assistive technology. */
const HIDDEN = '[aria-hidden="true"]';

/** The theme's drawer that holds the menu; undefined for a menu that stands elsewhere on the page. */
export function themeDrawer(nav: HTMLElement): ThemeDrawer | undefined {
    const box = nav.closest<HTMLElement>(THEME_DRAWER);
    return box === null ? undefined : { box, openers: BUTTON, sections: SECTION };
}

/** Lets assistive technology read the section that holds the menu while the menu is the bar; returns what stops it. */
export function readableAsTheBar(nav: HTMLElement, screen: MediaScreen): () => void {
    /** The section whose mark was taken off here, and only that one. */
    let unmarked: Element | null = null;

    function readable(isBar: boolean): void {
        if (!isBar) {
            unmarked?.setAttribute('aria-hidden', 'true');
            unmarked = null;
            return;
        }
        unmarked ??= nav.closest(HIDDEN);
        unmarked?.removeAttribute('aria-hidden');
    }

    readable(screen.isBar());
    const unwatch = screen.watch(readable);

    return () => {
        unwatch();
        readable(false);
    };
}
