/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Starts the menu on a page of a theme built on the platform's own script library: the core opens and closes the
 * menu. When the menu stands inside the theme's phone drawer, the drawer is driven here and told to the menu's core;
 * any other menu of the page (one placed in the footer, say) is started by its core alone, so the theme's button
 * drives the drawer once and tells only the menu the drawer holds. Submenus that arrive after the page get the
 * library's `contentUpdated` event on each panel they filled, so the library starts the components their markup
 * names, as it does for markup that was in the page.
 */
import type { MenuHooks, Scheduler } from '../application/ports.ts';
import { parseConfig } from '../domain/config.ts';
import { type BarWidth, connectThemeDrawer, THEME_DRAWER } from './theme-drawer.ts';

/** The event the platform's script library answers by starting the components of the markup it reaches. */
export const CONTENT_UPDATED = 'contentUpdated';

/** The core, as the module loader hands it over. */
export interface MenuCore {
    start(nav: HTMLElement, hooks: MenuHooks<HTMLElement>): { stop(): void; setDrawer(open: boolean): void };
}

export interface ThemePorts {
    readonly timers: Pick<Scheduler, 'after'>;
    /** Whether the screen is at least `barFrom` pixels wide, the width from which the menu is a bar. */
    screen(barFrom: number): BarWidth;
}

export interface ThemeMenu {
    /** Stops the core and removes every listener and timer the drawer added. */
    stop(): void;
}

const nothing = (): void => undefined;

export function startOnTheme(nav: HTMLElement, core: MenuCore, ports: ThemePorts): ThemeMenu {
    const window = nav.ownerDocument.defaultView;
    if (window === null) {
        return { stop: nothing };
    }
    const { barFrom } = parseConfig(nav.querySelector('script[data-mm-config]')?.textContent);
    const menu = core.start(nav, {
        submenusInserted(panels) {
            panels.forEach((panel) => panel.dispatchEvent(new window.CustomEvent(CONTENT_UPDATED, { bubbles: true })));
        },
    });
    const disconnect = nav.closest(THEME_DRAWER) === null
        ? nothing
        : connectThemeDrawer(nav, { timers: ports.timers, barWidth: ports.screen(barFrom) }, menu);

    return {
        stop() {
            disconnect();
            menu.stop();
        },
    };
}
