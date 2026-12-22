/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Fakes of the menu's ports for the tests of its rules: a view that records what it was asked to show, a scheduler
 * whose clock moves only when a test moves it, a source of submenus whose answers a test gives by hand, a store in
 * memory and a clock. A panel is a string here: the rules never look inside one.
 */
import { createMenu } from '../src/application/menu.ts';
import type { MenuIntents, MenuSettings, MenuStart } from '../src/application/menu.ts';
import type { MenuView, Scheduler, SubmenuSource, SubmenuStore } from '../src/application/ports.ts';

export class FakeView implements MenuView<string> {
    /** What the menu is told of the focus entering it, as a browser tells it when the menu moves the focus there. */
    entered: () => void = () => undefined;
    /** The submenus whose head links to its item's target; every one unless a test says which. */
    linked: readonly string[] | null = null;
    open: readonly string[] = [];
    screen: string | null = null;
    drawerOpen = false;
    wholeRows = false;
    loadingShown = false;
    readonly focused: string[] = [];
    readonly keptInSight: string[] = [];
    readonly selectedTabs: { readonly tab: string; readonly focus: boolean }[] = [];
    readonly inserted: string[] = [];
    pageMarks = 0;

    show(open: readonly string[], screen: string | null): void {
        this.open = [...open];
        this.screen = screen;
    }

    drawer(open: boolean): void {
        this.drawerOpen = open;
    }

    focusControl(submenu: string): void {
        this.focused.push(`control:${submenu}`);
        this.entered();
    }

    focusScreen(submenu: string): void {
        this.focused.push(`screen:${submenu}`);
        this.entered();
    }

    focusDrawer(): void {
        this.focused.push('drawer');
        this.entered();
    }

    focusOpener(): void {
        this.focused.push('opener');
    }

    rowsOpenWhole(on: boolean): void {
        this.wholeRows = on;
    }

    leadsOn(submenu: string): boolean {
        return this.linked === null || this.linked.includes(submenu);
    }

    keepInSight(submenu: string): void {
        this.keptInSight.push(submenu);
    }

    selectTab(tab: string, focus: boolean): void {
        this.selectedTabs.push({ tab, focus });
    }

    loading(on: boolean): void {
        this.loadingShown = on;
    }

    insert(html: string): readonly string[] {
        this.inserted.push(html);
        return [`panel filled from ${html}`];
    }

    markCurrentPage(): void {
        this.pageMarks += 1;
    }
}

export class FakeScheduler implements Scheduler {
    private now = 0;
    private timers: { readonly due: number; readonly run: () => void; cancelled: boolean }[] = [];
    private idle: { readonly run: () => void; cancelled: boolean }[] = [];

    after(ms: number, run: () => void): () => void {
        const timer = { due: this.now + ms, run, cancelled: false };
        this.timers.push(timer);
        return () => {
            timer.cancelled = true;
        };
    }

    whenIdle(run: () => void): () => void {
        const entry = { run, cancelled: false };
        this.idle.push(entry);
        return () => {
            entry.cancelled = true;
        };
    }

    /** Moves the clock on, running every timer that falls due on the way, in order. */
    advance(ms: number): void {
        const until = this.now + ms;
        for (;;) {
            const next = this.timers
                .filter((timer) => !timer.cancelled && timer.due <= until)
                .sort((a, b) => a.due - b.due)[0];
            if (next === undefined) {
                break;
            }
            this.now = next.due;
            next.cancelled = true;
            next.run();
        }
        this.now = until;
    }

    /** The browser has nothing else to do. */
    becomeIdle(): void {
        const waiting = this.idle;
        this.idle = [];
        for (const entry of waiting) {
            if (!entry.cancelled) {
                entry.run();
            }
        }
    }
}

export interface FakeRequest {
    readonly url: string;
    cancelled: boolean;
    answer(html: string): Promise<void>;
    fail(): Promise<void>;
}

export class FakeSource implements SubmenuSource {
    readonly requests: FakeRequest[] = [];

    fetch(url: string): { readonly answer: Promise<string>; cancel(): void } {
        let resolve: (html: string) => void = () => undefined;
        let reject: (error: Error) => void = () => undefined;
        const answer = new Promise<string>((ok, no) => {
            resolve = ok;
            reject = no;
        });
        const request: FakeRequest = {
            url,
            cancelled: false,
            answer: async (html) => {
                resolve(html);
                await settled();
            },
            fail: async () => {
                reject(new Error('the submenus could not be fetched'));
                await settled();
            },
        };
        this.requests.push(request);
        return {
            answer,
            cancel: () => {
                request.cancelled = true;
                reject(new Error('cancelled'));
            },
        };
    }
}

export class FakeStore implements SubmenuStore {
    readonly values = new Map<string, string>();

    read(name: string): string | null {
        return this.values.get(name) ?? null;
    }

    write(name: string, value: string): void {
        this.values.set(name, value);
    }

    prune(under: string, isStale: (raw: string | null) => boolean): void {
        for (const [name, raw] of Array.from(this.values)) {
            if (name.startsWith(under) && isStale(raw)) {
                this.values.delete(name);
            }
        }
    }
}

/** Lets every promise callback that is due run. */
export function settled(): Promise<void> {
    return new Promise((resolve) => {
        setImmediate(resolve);
    });
}

export const SUBMENUS = Object.freeze({ url: '/mega-menu/submenus?menu=main-menu', key: 'k1' });

export interface FakeMenu {
    readonly intents: MenuIntents;
    readonly view: FakeView;
    readonly scheduler: FakeScheduler;
    readonly source: FakeSource;
    readonly store: FakeStore;
    readonly clock: { now: number };
    readonly inserted: (readonly string[])[];
    /** The submenus the menu told a person opened. */
    readonly openings: string[];
}

/**
 * A menu over fresh fakes, wide and opening on hover after 150 ms with its submenus in the page unless the test
 * says otherwise; a store and a clock may be shared with another menu, as the pages of one tab share them.
 */
export function fakeMenu(
    settings: Partial<MenuSettings> = {},
    start: Partial<MenuStart> = {},
    shared: { readonly store?: FakeStore; readonly clock?: { now: number } } = {},
): FakeMenu {
    const view = new FakeView();
    const scheduler = new FakeScheduler();
    const source = new FakeSource();
    const store = shared.store ?? new FakeStore();
    const clock = shared.clock ?? { now: 1_000_000 };
    const inserted: (readonly string[])[] = [];
    const openings: string[] = [];
    const intents = createMenu<string>(
        {
            view,
            scheduler,
            source,
            store,
            clock: { now: () => clock.now },
            hooks: {
                submenusInserted: (panels) => {
                    inserted.push(panels);
                },
                submenuOpened: (submenu) => {
                    openings.push(submenu);
                },
            },
        },
        { trigger: 'hover', phone: 'drill', hoverDelay: 150, submenus: null, ...settings },
        { isBar: true, initiallyOpen: null, ...start },
    );
    view.entered = () => intents.focusIn();
    return { intents, view, scheduler, source, store, clock, inserted, openings };
}
