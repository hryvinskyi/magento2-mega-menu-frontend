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
 * - `setDrawer(open)` tells the core that the theme's own drawer, holding the menu, opened or closed;
 * - the hook `submenusInserted(panels)` is told of the panels filled by submenus that arrived after the page;
 * - any script may dispatch the event `mm:load` on the `nav` to have those submenus asked for now, and listen for
 *   `mm:loaded` on it, whose `detail.panels` are the panels filled.
 */
import { createMenu } from './application/menu.ts';
import type { MenuHooks } from './application/ports.ts';
import { browserScheduler } from './adapters/browser-scheduler.ts';
import { listen, LOADED_EVENT } from './adapters/dom-events.ts';
import { openAtStart } from './adapters/dom-parts.ts';
import { domView } from './adapters/dom-view.ts';
import { fetchSource } from './adapters/fetch-source.ts';
import { mediaScreen } from './adapters/media-screen.ts';
import { ofPageOrigin } from './adapters/same-origin.ts';
import { sessionStore } from './adapters/session-store.ts';
import { parseConfig, parsePhoneBehaviour, parseTrigger } from './domain/config.ts';

export interface MenuHandle {
    stop(): void;
    setDrawer(open: boolean): void;
}

const nothing = (): void => undefined;

export function start(nav: HTMLElement, hooks: MenuHooks<HTMLElement> = {}): MenuHandle {
    const window = nav.ownerDocument.defaultView;
    if (window === null) {
        return { stop: nothing, setDrawer: nothing };
    }
    const config = parseConfig(nav.querySelector('script[data-mm-config]')?.textContent);
    const trigger = parseTrigger(nav.dataset['mmTrigger']);
    const screen = mediaScreen(window, config.barFrom);
    const menu = createMenu<HTMLElement>(
        {
            view: domView(nav),
            scheduler: browserScheduler(window),
            source: fetchSource(window),
            store: sessionStore(window),
            clock: { now: () => Date.now() },
            hooks: {
                submenusInserted(panels) {
                    hooks.submenusInserted?.(panels);
                    nav.dispatchEvent(new window.CustomEvent(LOADED_EVENT, { detail: { panels } }));
                },
            },
        },
        {
            trigger,
            phone: parsePhoneBehaviour(nav.dataset['mmMobile']),
            hoverDelay: config.hoverDelay,
            submenus: ofPageOrigin(config.submenus, window.location.href),
            ownDrawer: nav.querySelector('.mm__burger') !== null,
        },
        { isBar: screen.isBar(), initiallyOpen: openAtStart(nav, trigger === 'hover') },
    );
    const unlisten = listen(nav, menu);
    const unwatch = screen.watch((isBar) => menu.screen(isBar));
    nav.setAttribute('data-mm-ready', '');

    return {
        stop() {
            unlisten();
            unwatch();
            menu.stop();
            nav.removeAttribute('data-mm-ready');
        },
        setDrawer: (open) => menu.setDrawer(open),
    };
}
