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
 * replaces it. When the request fails, a submenu that waits opens with the head the page printed for it, wherever that
 * head shows and is of use: a screen of the drawer for its way back, and elsewhere, except on a bar that opens on
 * hover, for the link to its item's target. A failed request is asked again on the next sign, once for that sign; the
 * pointer over the menu is a sign again only some seconds later, and a focus the menu moved itself is none.
 *
 * Below the width of the bar the menu is a drawer: a dialog that a button of the page opens and that only its close
 * button, that button and Escape close.
 */
import type { PhoneBehaviour, SubmenuAddress, Trigger } from '../domain/config.ts';
import { pointerLeft, pointerReached } from '../domain/hover.ts';
import type { HoverPlan } from '../domain/hover.ts';
import { backFrom, currentScreen, toggle } from '../domain/open-submenus.ts';
import type { OpenSubmenus, Presentation } from '../domain/open-submenus.ts';
import { hasExpired, readStored, storedValue } from '../domain/stored-submenus.ts';
import { tabAfterKey } from '../domain/tabs.ts';
import type { Clock, MenuHooks, MenuView, Scheduler, SubmenuSource, SubmenuStore } from './ports.ts';

export interface MenuSettings {
    readonly trigger: Trigger;
    readonly phone: PhoneBehaviour;
    readonly hoverDelay: number;
    /** Null when the submenus are written with the page. */
    readonly submenus: SubmenuAddress | null;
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
     * The pointer reached an item: `path` is the submenus that hold it, outermost first, and its own when it has one
     * (undefined: a place of the menu that is no item); `mouse` tells a mouse from a touch or a pen.
     */
    pointerOver(path: OpenSubmenus | undefined, mouse: boolean): void;
    pointerLeave(mouse: boolean): void;
    /** The control of `submenu`, held by the submenus `holders` (outermost first), was used. */
    control(submenu: string, holders: readonly string[]): void;
    /** Show this path without toggling or taking keyboard focus from the editor. */
    reveal(path: OpenSubmenus): void;
    /** The way back of the screen of `submenu` was used. */
    back(submenu: string): void;
    escape(focusInside: boolean): void;
    /** A click or the focus landed outside the menu, which closes what is open on the bar; the drawer stays. */
    outside(): void;
    focusIn(): void;
    /** A person used a button of the page that opens and closes the drawer. */
    toggleDrawer(): void;
    /** A person used a close button of the drawer. */
    closeDrawer(): void;
    /** Opens or closes the drawer without moving the focus, as another script asks for it. */
    setDrawer(open: boolean): void;
    /** The pointer reached a tab, which selects it only where submenus open on hover. */
    tabPointed(tab: string, mouse: boolean): void;
    /**
     * The tab at `index` of `tabs` was clicked or focused (`key` null), or `key` was pressed on it; answers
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

/** How long, in milliseconds, the pointer over the menu asks for nothing after a request that failed. */
export const ASK_AGAIN_AFTER = 5_000;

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
    /** What should be open once the submenus have arrived, and whether a person asked for it. */
    let waiting: { readonly next: OpenSubmenus; readonly byPerson: boolean } | null = null;
    let loading: Loading = settings.submenus === null ? 'ready' : 'idle';
    let cancelHover = nothing;
    let cancelIdle = nothing;
    let failedAt = 0;
    /** What a person opened and sees without its content, which is on its way or could not be fetched. */
    let unfilled: OpenSubmenus = [];
    let movingFocus = false;
    let request: { cancel(): void } | null = null;
    let stopped = false;

    const presentation = (): Presentation => (isBar ? 'bar' : settings.phone);
    const current = (): OpenSubmenus => waiting?.next ?? open;
    const hovers = (): boolean => isBar && settings.trigger === 'hover';
    const resting = (): boolean => loading === 'failed' && clock.now() - failedAt < ASK_AGAIN_AFTER;

    /** Every focus the menu gives is given here, so that the focus entering the menu by it is told from a person's. */
    function moveFocus(move: () => void): void {
        movingFocus = true;
        move();
        movingFocus = false;
    }

    /** Every change of what is open is made here, now or when the submenus it needs have arrived. */
    function apply(next: OpenSubmenus, byPerson = true): void {
        waiting = null;
        const opened = next.filter((submenu) => !open.includes(submenu));
        if (loading !== 'ready' && opened.length > 0) {
            waiting = { next, byPerson };
            want();
            return;
        }
        show(next, opened, byPerson);
    }

    function show(next: OpenSubmenus, opened: OpenSubmenus, byPerson: boolean): void {
        open = next;
        unfilled = [];
        view.show(open, currentScreen(presentation(), open));
        const last = opened.at(-1);
        if (!byPerson || last === undefined) {
            return;
        }
        if (presentation() === 'drill') {
            moveFocus(() => view.focusScreen(last));
        }
        if (presentation() === 'accordion') {
            view.keepInSight(last);
        }
        if (loading === 'ready') {
            tellOpened(opened);
        } else {
            unfilled = opened;
        }
    }

    /** The one place that knows a person opened these submenus, outermost first, and that their content is shown. */
    function tellOpened(opened: OpenSubmenus): void {
        opened.forEach((submenu) => hooks.submenuOpened?.(submenu));
    }

    function plan(hover: HoverPlan): void {
        cancelHover();
        cancelHover = nothing;
        if (hover === null) {
            return;
        }
        cancelHover = scheduler.after(hover.after, () => {
            cancelHover = nothing;
            if (!resting()) {
                apply(hover.open);
            }
        });
    }

    function arrived(html: string): void {
        loading = 'ready';
        const panels = view.insert(html);
        view.markCurrentPage();
        view.rowsOpenWhole(!isBar);
        hooks.submenusInserted?.(panels);
        if (waiting !== null) {
            apply(waiting.next, waiting.byPerson);
            return;
        }
        tellOpened(unfilled);
        unfilled = [];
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
                store.prune(STORED_UNDER, (raw) => hasExpired(raw, clock.now()));
                store.write(name, storedValue(address.key, clock.now(), html));
                arrived(html);
            },
            () => {
                if (stopped) {
                    return;
                }
                request = null;
                view.loading(false);
                failed();
            },
        );
    }

    function failed(): void {
        const asked = waiting;
        loading = 'failed';
        failedAt = clock.now();
        waiting = null;
        if (asked === null || hovers()) {
            return;
        }
        const opened = asked.next.filter((submenu) => !open.includes(submenu));
        if (presentation() === 'drill' || opened.every((submenu) => view.leadsOn(submenu))) {
            show(asked.next, opened, asked.byPerson);
        }
    }

    function drawerTo(next: boolean): void {
        if (next === drawerOpen || (next && isBar)) {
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
    view.rowsOpenWhole(!isBar);
    view.markCurrentPage();
    if (isBar && start.initiallyOpen !== null) {
        apply([start.initiallyOpen]);
    }

    return {
        pointerOver(path, mouse) {
            if (!resting()) {
                want();
            }
            if (mouse && hovers()) {
                plan(pointerReached(path, current(), settings.hoverDelay));
            }
        },
        pointerLeave(mouse) {
            if (mouse && hovers()) {
                waiting = null;
                plan(pointerLeft(open));
            }
        },
        reveal(path) {
            plan(null);
            apply(path, false);
        },
        control(submenu, holders) {
            plan(null);
            apply(toggle(current(), submenu, holders));
        },
        back(submenu) {
            if (isBar) {
                return;
            }
            apply(backFrom(current(), submenu));
            moveFocus(() => view.focusControl(submenu));
        },
        escape(focusInside) {
            plan(null);
            if (!isBar) {
                if (drawerOpen) {
                    drawerTo(false);
                    if (focusInside) {
                        moveFocus(() => view.focusOpener());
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
                moveFocus(() => view.focusControl(closed));
            }
        },
        outside() {
            plan(null);
            if (isBar && current().length > 0) {
                apply([]);
            }
        },
        focusIn() {
            if (!movingFocus) {
                want();
            }
        },
        toggleDrawer() {
            drawerTo(!drawerOpen);
            if (drawerOpen) {
                moveFocus(() => view.focusDrawer());
            }
        },
        closeDrawer() {
            if (drawerOpen) {
                drawerTo(false);
                moveFocus(() => view.focusOpener());
            }
        },
        setDrawer: drawerTo,
        tabPointed(tab, mouse) {
            if (mouse && hovers()) {
                view.selectTab(tab, false);
            }
        },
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
            view.rowsOpenWhole(!isBar);
        },
        load: want,
        stop() {
            stopped = true;
            plan(null);
            cancelIdle();
            request?.cancel();
            request = null;
            view.drawer(false);
            view.rowsOpenWhole(false);
        },
    };
}
