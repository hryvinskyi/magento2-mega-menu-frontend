/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu: it turns what the visitor does into what the menu shows, through ports it owns. It never reads the
 * page itself; the view tells it what happened, already named by the ids of the elements concerned.
 *
 * Submenus that are not in the page are asked for once, on the first sign that the visitor heads for the menu
 * (the pointer over it, the focus in it, the drawer opening, another script asking) or once the browser is idle
 * after the page loaded. Until they arrive, a submenu asked to open waits and opens on arrival; a later intent
 * replaces it. A failed request is asked again on the next sign, once for that sign.
 */
import type { PhoneBehaviour, SubmenuAddress, Trigger } from '../domain/config.ts';
import { pointerLeft, pointerReached } from '../domain/hover.ts';
import type { HoverPlan } from '../domain/hover.ts';
import { backFrom, currentScreen, toggle } from '../domain/open-submenus.ts';
import type { OpenSubmenus, Presentation } from '../domain/open-submenus.ts';
import { readStored, storedValue } from '../domain/stored-submenus.ts';
import { tabAfterKey } from '../domain/tabs.ts';
import type { Clock, MenuHooks, MenuView, Scheduler, SubmenuSource, SubmenuStore } from './ports.ts';

export interface MenuSettings {
    readonly trigger: Trigger;
    readonly phone: PhoneBehaviour;
    readonly hoverDelay: number;
    /** Null when the submenus are written with the page. */
    readonly submenus: SubmenuAddress | null;
    /** Whether the menu has a button of its own for the drawer, and so opens and closes the drawer itself. */
    readonly ownDrawer: boolean;
}

export interface MenuStart {
    readonly isBar: boolean;
    /** The submenu of the item hovered or focused when the menu starts, taken as open at once. */
    readonly initiallyOpen: string | null;
}

export interface MenuPorts<Panel> {
    readonly view: MenuView<Panel>;
    readonly scheduler: Scheduler;
    readonly source: SubmenuSource;
    readonly store: SubmenuStore;
    readonly clock: Clock;
    readonly hooks: MenuHooks<Panel>;
}

/** What the visitor, the page and the scripts around the menu can do to it. */
export interface MenuIntents {
    /**
     * The pointer reached the item whose submenu is `submenu` (null: an item without one; undefined: a place of
     * the menu that is no item); `mouse` tells a mouse from a touch or a pen.
     */
    pointerOver(submenu: string | null | undefined, mouse: boolean): void;
    pointerLeave(mouse: boolean): void;
    /** The control of `submenu`, held by the submenus `holders` (outermost first), was used. */
    control(submenu: string, holders: readonly string[]): void;
    /** The way back of the screen of `submenu` was used. */
    back(submenu: string): void;
    escape(focusInside: boolean): void;
    /** A click or the focus landed outside the menu. */
    outside(): void;
    focusIn(): void;
    /** The menu's own drawer button was used. */
    burger(): void;
    /** The theme's own drawer opened or closed. */
    setDrawer(open: boolean): void;
    /**
     * The tab at `index` of `tabs` was pointed at or focused (`key` null), or `key` was pressed on it; answers
     * whether the menu handled it, so that a key it did not handle keeps its browser default.
     */
    tab(tabs: readonly string[], index: number, key: string | null): boolean;
    /** The screen became wide enough for the bar, or stopped being so. */
    screen(isBar: boolean): void;
    /** Another script asks for the submenus now. */
    load(): void;
    stop(): void;
}

type Loading = 'idle' | 'loading' | 'ready' | 'failed';

/** The prefix of the name received submenus are stored under, followed by their address. */
const STORED_UNDER = 'mega-menu:';

const nothing = (): void => undefined;

export function createMenu<Panel>(
    ports: MenuPorts<Panel>,
    settings: MenuSettings,
    start: MenuStart,
): MenuIntents {
    const { view, scheduler, source, store, clock, hooks } = ports;
    let isBar = start.isBar;
    let drawerOpen = false;
    let open: OpenSubmenus = [];
    /** What should be open once the submenus have arrived. */
    let waiting: OpenSubmenus | null = null;
    let loading: Loading = settings.submenus === null ? 'ready' : 'idle';
    let cancelHover = nothing;
    let cancelIdle = nothing;
    let request: { cancel(): void } | null = null;
    let stopped = false;

    const presentation = (): Presentation => (isBar ? 'bar' : settings.phone);
    const current = (): OpenSubmenus => waiting ?? open;
    const hovers = (): boolean => isBar && settings.trigger === 'hover';

    function apply(next: OpenSubmenus): void {
        waiting = null;
        if (loading !== 'ready' && next.some((submenu) => !open.includes(submenu))) {
            waiting = next;
            want();
            return;
        }
        open = next;
        view.show(open, currentScreen(presentation(), open));
    }

    function plan(hover: HoverPlan): void {
        cancelHover();
        cancelHover = nothing;
        if (hover === null) {
            return;
        }
        const target = hover.open;
        cancelHover = scheduler.after(hover.after, () => {
            cancelHover = nothing;
            apply(target === null ? [] : [target]);
        });
    }

    function arrived(html: string): void {
        loading = 'ready';
        const panels = view.insert(html);
        view.markCurrentPage();
        hooks.submenusInserted?.(panels);
        if (waiting !== null) {
            apply(waiting);
        }
    }

    function want(): void {
        const address = settings.submenus;
        if (stopped || address === null || loading === 'loading' || loading === 'ready') {
            return;
        }
        const name = STORED_UNDER + address.url;
        const stored = readStored(store.read(name), address.key, clock.now());
        if (stored !== null) {
            arrived(stored);
            return;
        }
        loading = 'loading';
        view.loading(true);
        const pending = source.fetch(address.url);
        request = pending;
        void pending.answer.then(
            (html) => {
                if (stopped) {
                    return;
                }
                request = null;
                view.loading(false);
                store.write(name, storedValue(address.key, clock.now(), html));
                arrived(html);
            },
            () => {
                if (stopped) {
                    return;
                }
                request = null;
                view.loading(false);
                loading = 'failed';
                waiting = null;
            },
        );
    }

    function drawerTo(next: boolean): void {
        if (next === drawerOpen) {
            return;
        }
        drawerOpen = next;
        view.drawer(next);
        if (next) {
            want();
        } else {
            apply([]);
        }
    }

    if (settings.submenus !== null) {
        cancelIdle = scheduler.whenIdle(want);
    }
    view.markCurrentPage();
    if (isBar && start.initiallyOpen !== null) {
        apply([start.initiallyOpen]);
    }

    return {
        pointerOver(submenu, mouse) {
            want();
            if (mouse && hovers()) {
                plan(pointerReached(submenu, current()[0] ?? null, settings.hoverDelay));
            }
        },
        pointerLeave(mouse) {
            if (mouse && hovers()) {
                waiting = null;
                plan(pointerLeft(open[0] ?? null));
            }
        },
        control(submenu, holders) {
            plan(null);
            const next = toggle(presentation(), current(), submenu, holders);
            apply(next);
            if (presentation() === 'drill' && open.includes(submenu)) {
                view.focusScreen(submenu);
            }
        },
        back(submenu) {
            if (isBar) {
                return;
            }
            apply(backFrom(current(), submenu));
            view.focusControl(submenu);
        },
        escape(focusInside) {
            plan(null);
            if (!isBar) {
                if (settings.ownDrawer && drawerOpen) {
                    drawerTo(false);
                    if (focusInside) {
                        view.focusBurger();
                    }
                }
                return;
            }
            const now = current();
            const closed = now.at(-1);
            if (closed === undefined) {
                return;
            }
            apply(now.slice(0, -1));
            if (focusInside) {
                view.focusControl(closed);
            }
        },
        outside() {
            plan(null);
            if (isBar) {
                if (current().length > 0) {
                    apply([]);
                }
                return;
            }
            if (settings.ownDrawer) {
                drawerTo(false);
            }
        },
        focusIn: want,
        burger() {
            drawerTo(!drawerOpen);
        },
        setDrawer: drawerTo,
        tab(tabs, index, key) {
            const target = key === null ? index : tabAfterKey(key, index, tabs.length);
            const tab = isBar && target !== null ? tabs[target] : undefined;
            if (tab === undefined) {
                return false;
            }
            view.selectTab(tab, key !== null);
            return true;
        },
        screen(bar) {
            if (bar === isBar) {
                return;
            }
            isBar = bar;
            plan(null);
            waiting = null;
            open = [];
            drawerOpen = false;
            view.drawer(false);
            view.show(open, null);
        },
        load: want,
        stop() {
            stopped = true;
            plan(null);
            cancelIdle();
            request?.cancel();
            request = null;
        },
    };
}
