/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The script that starts the menu on a theme built on the platform's own script library, in a browser's document:
 * for the menu that stands in the theme's drawer, the theme's own button opens and closes that drawer the way the
 * theme's menu script did (two classes on the root element, each after its own delay), Escape and the width at which
 * the menu becomes a bar close it, and the core is told each time; a menu elsewhere on the page is started by its core
 * alone. The library's content event reaches the panels filled later, and stopping takes everything back. The core
 * and the screen are fakes; the timers move only when a test moves them.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import type { MenuHooks } from '../src/application/ports.ts';
import { startOnTheme } from '../src/requirejs/start-on-theme.ts';
import { FakeScheduler } from './menu-fakes.ts';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** The core as the adapter starts it: records what it was started with and what it was told. */
class FakeCore {
    readonly started: { readonly nav: HTMLElement; readonly hooks: MenuHooks<HTMLElement> }[] = [];
    readonly drawer: boolean[] = [];
    stopped = 0;

    start(nav: HTMLElement, hooks: MenuHooks<HTMLElement> = {}): { stop(): void; setDrawer(open: boolean): void } {
        this.started.push({ nav, hooks });
        return {
            stop: () => {
                this.stopped += 1;
            },
            setDrawer: (open) => {
                this.drawer.push(open);
            },
        };
    }

    /** The hooks the adapter gave the core. */
    hooks(): MenuHooks<HTMLElement> {
        const [first] = this.started;
        assert.ok(first !== undefined, 'the core was started');
        return first.hooks;
    }
}

/** A screen whose width a test changes by hand; it remembers the widths it was asked to watch. */
class FakeScreen {
    readonly widths: number[] = [];
    private bar: boolean;
    private readonly listeners: ((isBar: boolean) => void)[] = [];

    constructor(bar = false) {
        this.bar = bar;
    }

    at(barFrom: number): { isBar(): boolean; watch(changed: (isBar: boolean) => void): () => void } {
        this.widths.push(barFrom);
        return {
            isBar: () => this.bar,
            watch: (changed) => {
                this.listeners.push(changed);
                return () => {
                    this.listeners.splice(this.listeners.indexOf(changed), 1);
                };
            },
        };
    }

    cross(isBar: boolean): void {
        this.bar = isBar;
        [...this.listeners].forEach((listener) => listener(isBar));
    }
}

/**
 * A page of such a theme: its header's button, its drawer of sections holding the main menu with a bar from 900
 * pixels, and a second menu printed in the footer, outside the drawer. Answers the menu asked for. The block that
 * holds the menu carries the theme's own marking of a section nobody is reading, as the theme prints it and its
 * collapsible widget leaves it on a wide screen.
 */
function themePage(menu: 'in the drawer' | 'in the footer' = 'in the drawer'): HTMLElement {
    GlobalRegistrator.register({ url: 'https://shop.test/', width: 400, height: 800 });
    document.body.innerHTML = `
      <header><span data-action="toggle-nav" class="action nav-toggle"><span>Toggle Nav</span></span></header>
      <div class="sections nav-sections"><div class="section-items nav-sections-items"><div
        class="section-item-content" id="store.menu" role="tabpanel" aria-hidden="true">
        <nav class="mm" aria-label="Main menu" data-mm="main-menu" data-mm-trigger="hover" data-mm-mobile="drill">
          <script type="application/json" data-mm-config>{"hoverDelay":150,"barFrom":900,"submenus":null}</script>
          <ul class="mm__bar" id="mm-main-menu-bar">
            <li class="mm__item" data-mm-key="i_bags"><div class="mm__panel" id="p-bags" data-mm-panel></div></li>
            <li class="mm__item" data-mm-key="i_sale"><div class="mm__panel" id="p-sale" data-mm-panel></div></li>
          </ul>
        </nav>
      </div></div></div>
      <footer>
        <nav class="mm" aria-label="Help" data-mm="help" data-mm-trigger="click" data-mm-mobile="accordion">
          <script type="application/json" data-mm-config>{"hoverDelay":150,"barFrom":900,"submenus":null}</script>
          <ul class="mm__bar" id="mm-help-bar">
            <li class="mm__item" data-mm-key="i_faq"><div class="mm__panel" id="p-faq" data-mm-panel></div></li>
          </ul>
        </nav>
      </footer>`;
    const nav = document.querySelector<HTMLElement>(menu === 'in the drawer' ? 'nav[data-mm="main-menu"]' : 'nav[data-mm="help"]');
    assert.ok(nav !== null);
    return nav;
}

function themeButton(): HTMLElement {
    const button = document.querySelector<HTMLElement>('[data-action="toggle-nav"]');
    assert.ok(button !== null);
    return button;
}

/** The drawer's classes on the root element, in the order a reader of the class list sees them. */
const drawerClasses = (): string[] => Array.from(document.documentElement.classList)
    .filter((name) => name === 'nav-before-open' || name === 'nav-open');

/** How the block that holds the menu is marked for assistive technology; null when it is not marked at all. */
const blockMarking = (): string | null => document.querySelector('.section-item-content')?.getAttribute('aria-hidden')
    ?? null;

function pressEscape(): void {
    document.body.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
}

/** The adapter started on a menu of a theme page, with the fakes it was given. */
function started(
    menu: 'in the drawer' | 'in the footer' = 'in the drawer',
    width: 'narrower than the bar' | 'as wide as the bar' = 'narrower than the bar',
): {
    core: FakeCore;
    timers: FakeScheduler;
    screen: FakeScreen;
    stop(): void;
} {
    const nav = themePage(menu);
    const core = new FakeCore();
    const timers = new FakeScheduler();
    const screen = new FakeScreen(width === 'as wide as the bar');
    const handle = startOnTheme(nav, core, { timers, screen: (barFrom) => screen.at(barFrom) });
    return { core, timers, screen, stop: () => handle.stop() };
}

describe("the theme's drawer, taken over from the theme's removed menu script", () => {
    it("opens on a click on the theme's button: the first class at once, the second 42 ms later, the core told", () => {
        const { core, timers } = started();

        themeButton().click();
        const atOnce = drawerClasses();
        timers.advance(41);
        const justBefore = drawerClasses();
        timers.advance(1);

        assert.deepEqual(
            { atOnce, justBefore, after: drawerClasses(), core: core.drawer },
            {
                atOnce: ['nav-before-open'],
                justBefore: ['nav-before-open'],
                after: ['nav-before-open', 'nav-open'],
                core: [true],
            },
        );
    });

    it('closes on a second click in the reverse order: the second class at once, the first 300 ms later', () => {
        const { core, timers } = started();
        themeButton().click();
        timers.advance(42);

        themeButton().click();
        const atOnce = drawerClasses();
        timers.advance(299);
        const justBefore = drawerClasses();
        timers.advance(1);

        assert.deepEqual(
            { atOnce, justBefore, after: drawerClasses(), core: core.drawer },
            { atOnce: ['nav-before-open'], justBefore: ['nav-before-open'], after: [], core: [true, false] },
        );
    });

    it('closed again before it finished opening, it is left with neither class', () => {
        const { core, timers } = started();

        themeButton().click();
        timers.advance(10);
        themeButton().click();
        timers.advance(1000);

        assert.deepEqual({ classes: drawerClasses(), core: core.drawer }, { classes: [], core: [true, false] });
    });

    it('closes on Escape', () => {
        const { core, timers } = started();
        themeButton().click();
        timers.advance(42);

        pressEscape();
        const atOnce = drawerClasses();
        timers.advance(300);

        assert.deepEqual(
            { atOnce, after: drawerClasses(), core: core.drawer },
            { atOnce: ['nav-before-open'], after: [], core: [true, false] },
        );
    });

    it("closes when the screen reaches the menu's own width for a bar", () => {
        const { core, timers, screen } = started();
        themeButton().click();
        timers.advance(42);

        screen.cross(true);
        timers.advance(300);

        assert.deepEqual(
            { watched: screen.widths, classes: drawerClasses(), core: core.drawer },
            { watched: [900], classes: [], core: [true, false] },
        );
    });

    it('leaves the block that holds the menu hidden from assistive technology only while the menu is the drawer', () => {
        const { screen } = started();

        const asTheDrawer = blockMarking();
        screen.cross(true);
        const asTheBar = blockMarking();
        screen.cross(false);

        assert.deepEqual(
            { asTheDrawer, asTheBar, asTheDrawerAgain: blockMarking() },
            { asTheDrawer: 'true', asTheBar: null, asTheDrawerAgain: 'true' },
        );
    });

    it('on a page that opens as wide as the bar, the block that holds the menu is reachable at once', () => {
        started('in the drawer', 'as wide as the bar');

        assert.equal(blockMarking(), null);
    });

    it("fires the library's content event once on each panel filled by submenus that arrived later", () => {
        const { core } = started();
        const reached: EventTarget[] = [];
        document.addEventListener('contentUpdated', (event) => reached.push(event.target ?? document));
        const panels = ['#p-bags', '#p-sale'].map((selector) => {
            const panel = document.querySelector<HTMLElement>(selector);
            assert.ok(panel !== null);
            return panel;
        });

        core.hooks().submenusInserted?.(panels);

        assert.deepEqual(reached, panels);
    });

    it('stopped, it stops the core and neither its listeners nor a timer it set act any more', () => {
        const { core, timers, screen, stop } = started();
        themeButton().click();

        stop();
        timers.advance(42);
        const afterTheDelay = drawerClasses();
        themeButton().click();
        pressEscape();
        screen.cross(true);
        timers.advance(1000);

        assert.deepEqual(
            {
                afterTheDelay,
                after: drawerClasses(),
                core: core.drawer,
                stopped: core.stopped,
                marking: blockMarking(),
            },
            {
                afterTheDelay: ['nav-before-open'],
                after: ['nav-before-open'],
                core: [true],
                stopped: 1,
                marking: 'true',
            },
        );
    });
});

describe('a menu outside the theme\'s drawer', () => {
    it("is started by its core alone: the theme's button changes nothing through it and its core is told nothing", () => {
        const { core, timers } = started('in the footer');

        themeButton().click();
        timers.advance(1000);
        pressEscape();

        assert.deepEqual({ classes: drawerClasses(), core: core.drawer }, { classes: [], core: [] });
    });

    it("still fires the library's content event on its panels filled later, and stopped, it stops its core", () => {
        const { core, stop } = started('in the footer');
        const reached: EventTarget[] = [];
        document.addEventListener('contentUpdated', (event) => reached.push(event.target ?? document));
        const panel = document.querySelector<HTMLElement>('#p-faq');
        assert.ok(panel !== null);

        core.hooks().submenusInserted?.([panel]);
        stop();

        assert.deepEqual({ reached, stopped: core.stopped }, { reached: [panel], stopped: 1 });
    });
});
