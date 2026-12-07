/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the menu needs from the page and the browser, owned by the menu. A submenu, a tab and a screen are named by
 * the id of their element; `Panel` is whatever the view hands back for a filled panel, passed on untouched.
 */

/** The menu as the visitor sees it. */
export interface MenuView<Panel> {
    /** Shows exactly `open` as open, and `screen` as the drawer's current screen. */
    show(open: readonly string[], screen: string | null): void;
    drawer(open: boolean): void;
    focusControl(submenu: string): void;
    /** Moves the focus into the screen of `submenu`, onto its way back. */
    focusScreen(submenu: string): void;
    focusBurger(): void;
    selectTab(tab: string, focus: boolean): void;
    /** Says whether submenus are being fetched. */
    loading(on: boolean): void;
    /** Moves the submenus of an answer into their panels; returns the panels it filled. */
    insert(html: string): readonly Panel[];
    /** Marks the link to the page being viewed, unless a link is marked already. */
    markCurrentPage(): void;
}

/** Time, as the menu waits for it. Each call returns the function that cancels what it scheduled. */
export interface Scheduler {
    after(ms: number, run: () => void): () => void;
    /** Runs `run` once the page has loaded and the browser has nothing else to do. */
    whenIdle(run: () => void): () => void;
}

/** Where submenus that are not in the page come from. The answer is their HTML; it fails on any failure. */
export interface SubmenuSource {
    fetch(url: string): { readonly answer: Promise<string>; cancel(): void };
}

/** The store that keeps received submenus for the next pages of the tab; it never throws. */
export interface SubmenuStore {
    read(name: string): string | null;
    write(name: string, value: string): void;
}

export interface Clock {
    /** Milliseconds since the epoch. */
    now(): number;
}

/** What the script that started the menu may ask to be told. */
export interface MenuHooks<Panel> {
    /** Submenus that arrived after the page were moved into these panels; called once. */
    submenusInserted?(panels: readonly Panel[]): void;
}
