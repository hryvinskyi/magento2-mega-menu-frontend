/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Starts the menu on a `nav` the server wrote: reads its config and attributes, builds the browser's side of each
 * port, and marks the `nav` ready, which hands opening and closing from the styles' fallback to the script.
 *
 * What an adapter that starts the core may use:
 * - `start(nav, hooks)` returns `{ stop, setDrawer }`; `stop()` removes every listener and timer, cancels a request
 *   in flight and takes the ready mark back;
 * - `setDrawer(open)` opens or closes the drawer without moving the focus, as does the event `mm:drawer` on the `nav`
 *   with a boolean `detail`;
 * - `hooks.drawer` names the drawer of a theme that keeps the menu among sections of its own; without it the drawer is
 *   the element `.mm-drawer` around the menu, or the `nav`;
 * - the hook `submenusInserted(panels)` is told of the panels filled by submenus that arrived after the page;
 * - the hook `submenuOpened(submenu)` is told of each submenu a person opens, once it is shown;
 * - the hooks `watchCart` and `search` give the bottom bar the shop's private cart data and its search field;
 * - any script may dispatch the event `mm:load` on the `nav` to have those submenus asked for now, and listen for
 *   `mm:loaded` on it, whose `detail.panels` are the panels filled;
 * - the `nav` tells `mm:screen`, which bubbles, once the menu has become a bar (`detail` true) or a drawer (false).
 */
import { createMenu } from './application/menu.ts';
import type { MenuHooks } from './application/ports.ts';
import { browserScheduler } from './adapters/browser-scheduler.ts';
import { listenForClicks } from './adapters/clicks.ts';
import { connectBottomBar } from './adapters/dom-bottom-bar.ts';
import type { BottomBarHooks } from './adapters/dom-bottom-bar.ts';
import { domDrawer } from './adapters/dom-drawer.ts';
import type { ThemeDrawer } from './adapters/dom-drawer.ts';
import { listen, LOADED_EVENT, SCREEN_EVENT } from './adapters/dom-events.ts';
import { openAtStart } from './adapters/dom-parts.ts';
import { domView } from './adapters/dom-view.ts';
import { fetchSource } from './adapters/fetch-source.ts';
import { mediaScreen } from './adapters/media-screen.ts';
import { reportOpenings } from './adapters/openings.ts';
import { followMenu } from './adapters/replacements.ts';
import { ofPageOrigin } from './adapters/same-origin.ts';
import { sessionStore } from './adapters/session-store.ts';
import { parseConfig, parsePhoneBehaviour, parseTrigger } from './domain/config.ts';

export interface MenuHandle {
    stop(): void;
    setDrawer(open: boolean): void;
}

const nothing = (): void => undefined;

export interface StartHooks extends MenuHooks<HTMLElement>, BottomBarHooks {
    /** A host that owns replacement starts each nav itself, along with its other bindings. */
    readonly managesReplacement?: boolean;
    readonly drawer?: ThemeDrawer;
}

export function start(nav: HTMLElement, hooks: StartHooks = {}): MenuHandle {
    return hooks.managesReplacement ? mount(nav, hooks) : followMenu(nav, (current) => mount(current, hooks));
}

function mount(nav: HTMLElement, hooks: StartHooks): MenuHandle {
    const window = nav.ownerDocument.defaultView;
    if (window === null) {
        return { stop: nothing, setDrawer: nothing };
    }
    const config = parseConfig(nav.querySelector('script[data-mm-config]')?.textContent);
    const trigger = parseTrigger(nav.dataset['mmTrigger']);
    const screen = mediaScreen(window, config.barFrom);
    const drawer = domDrawer(nav, hooks.drawer);
    const openings = reportOpenings(nav, window, screen.isBar);
    const menu = createMenu<HTMLElement>(
        {
            view: domView(nav, drawer),
            scheduler: browserScheduler(window),
            source: fetchSource(window),
            store: sessionStore(window),
            clock: { now: () => Date.now() },
            hooks: {
                submenusInserted(panels) {
                    hooks.submenusInserted?.(panels);
                    nav.dispatchEvent(new window.CustomEvent(LOADED_EVENT, { detail: { panels } }));
                },
                submenuOpened(submenu) {
                    openings.opened(submenu);
                    hooks.submenuOpened?.(submenu);
                },
            },
        },
        {
            trigger,
            phone: parsePhoneBehaviour(nav.dataset['mmMobile']),
            hoverDelay: config.hoverDelay,
            submenus: ofPageOrigin(config.submenus, window.location.href),
        },
        { isBar: screen.isBar(), initiallyOpen: openAtStart(nav, trigger === 'hover') },
    );
    const unlisten = listen(nav, menu, drawer.holdsFocus);
    const unlistenDrawer = drawer.listen(menu);
    const disconnectBottomBar = connectBottomBar(nav, menu, hooks);
    const stopClicks = listenForClicks(nav, window, screen.isBar, openings.followed);
    const unwatch = screen.watch((isBar) => {
        menu.screen(isBar);
        nav.dispatchEvent(new window.CustomEvent(SCREEN_EVENT, { detail: isBar, bubbles: true }));
    });
    nav.setAttribute('data-mm-ready', '');

    return {
        stop() {
            openings.stop();
            unlisten();
            unlistenDrawer();
            disconnectBottomBar();
            stopClicks();
            unwatch();
            menu.stop();
            drawer.stop();
            nav.removeAttribute('data-mm-ready');
        },
        setDrawer: (open) => menu.setDrawer(open),
    };
}
