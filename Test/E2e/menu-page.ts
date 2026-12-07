import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Route, Storefront } from '@hryvinskyi/magento2-e2e';
import { SAMPLE_MENU } from './sample-shop';

/** A category page the sample menu links to, in its Tops dropdown, its Shop panel and its Men tabs. */
export const LINKED_CATEGORY = 'men/tops-men/jackets-men.html';

/** A category page with products in stock that the sample menu links nowhere. */
export const UNLINKED_CATEGORY = 'promotions/men-sale.html';

/** The menu's full stylesheet for themes built on the platform's own front-end library. */
export const MENU_STYLESHEET = /\/Hryvinskyi_MegaMenuFrontend\/css\/standard\/menu(\.min)?\.css(\?.*)?$/;

/** The script that starts the menu on such a theme. */
export const MENU_SCRIPT = /\/Hryvinskyi_MegaMenuFrontend\/js\/adapter\/requirejs(\.min)?\.js(\?.*)?$/;

/** The address the submenus are fetched from when they are not in the page. */
export const SUBMENUS_ADDRESS = /\/mega_menu\/submenus\/index\/?\?/;

/** Where the page keeps what the browser records of layout shifts. */
const SHIFTS_KEY = '__menuLayoutShifts';

/** One layout shift the browser recorded, with where each element that moved stood. */
export interface LayoutShift {
    readonly value: number;
    readonly sources: readonly {
        /** The element is the menu's `nav` or inside it. */
        readonly inMenu: boolean;
        /** The element is the page's main content, below the header, or inside it. */
        readonly inMainContent: boolean;
        readonly element: string;
    }[];
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

function parseShifts(raw: unknown): LayoutShift[] {
    if (!Array.isArray(raw)) {
        throw new Error('The page recorded no layout shifts: the recorder was not installed before it loaded.');
    }

    return raw.map((entry: unknown) => {
        if (!isRecord(entry) || typeof entry['value'] !== 'number' || !Array.isArray(entry['sources'])) {
            throw new Error(`Not a recorded layout shift: ${JSON.stringify(entry)}`);
        }

        return {
            value: entry['value'],
            sources: entry['sources'].map((source: unknown) => {
                if (!isRecord(source)) {
                    throw new Error(`Not a recorded source of a layout shift: ${JSON.stringify(source)}`);
                }

                return {
                    inMenu: source['inMenu'] === true,
                    inMainContent: source['inMainContent'] === true,
                    element: String(source['element']),
                };
            }),
        };
    });
}

/** A rectangle on the page, rounded to the pixel. */
export interface Box {
    readonly x: number;
    readonly y: number;
    readonly width: number;
    readonly height: number;
}

/** The responses of one address the test holds back until it lets them go. */
export class HeldResponses {
    private release: () => void = () => undefined;
    private readonly released: Promise<void>;
    private asked = 0;

    private constructor() {
        this.released = new Promise(resolve => {
            this.release = resolve;
        });
    }

    /** Holds back every response to an address `pattern` matches, from now on. */
    static async of(page: Page, pattern: RegExp): Promise<HeldResponses> {
        const held = new HeldResponses();

        await page.route(pattern, async (route: Route) => {
            held.asked += 1;
            await held.released;
            await route.continue();
        });

        return held;
    }

    /** How many requests for the address the page made so far. */
    get requests(): number {
        return this.asked;
    }

    letGo(): void {
        this.release();
    }
}

/** The storefront page with the sample menu in its header, and what a visitor and the browser see of it. */
export class MenuPage {
    readonly page: Page;
    private readonly storefront: Storefront;
    private readonly asked: string[] = [];

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
        this.page.on('request', request => {
            this.asked.push(request.url());
        });
    }

    /** Opens a page of the default store view. */
    async open(path = ''): Promise<void> {
        await this.storefront.open(path);
    }

    /** Starts opening a page of the default store view and answers as soon as its first bytes arrived. */
    async openWithoutWaiting(path: string): Promise<void> {
        await this.page.goto(this.storefront.url(path), { waitUntil: 'commit' });
    }

    /** Whether a stylesheet whose address `pattern` matches has arrived and applies to the page. */
    async stylesheetApplied(pattern: RegExp): Promise<boolean> {
        const loaded = await this.page.evaluate(
            () => [...document.styleSheets].map(sheet => sheet.href ?? '').filter(href => href !== ''),
        );

        return loaded.some(href => pattern.test(href));
    }

    /** Opens a page and waits until the menu's script has started and the page has stopped loading. */
    async openStarted(path = '', identifier: string = SAMPLE_MENU): Promise<void> {
        await this.open(path);
        await this.expectStarted(identifier);
        await this.settle();
    }

    /**
     * Waits until the page has loaded and the browser has had an idle moment twice over: what the page asks for
     * when it is idle (submenus loaded when first needed, the theme's own late work) has been asked for by then.
     */
    async settle(): Promise<void> {
        await this.page.waitForLoadState('load');
        for (let moment = 0; moment < 2; moment += 1) {
            await this.page.evaluate(() => new Promise<void>(resolve => {
                requestIdleCallback(() => resolve(), { timeout: 5_000 });
            }));
        }
    }

    async expectStarted(identifier: string = SAMPLE_MENU): Promise<void> {
        await expect(this.nav(identifier), 'the menu script has started').toHaveAttribute('data-mm-ready');
    }

    /** The header's menu. */
    nav(identifier: string = SAMPLE_MENU): Locator {
        return this.page.locator(`nav.mm[data-mm="${identifier}"]`);
    }

    /** An item of the menu by its key: an item of the bar, of a dropdown, or an entry of a category group. */
    item(key: string, identifier: string = SAMPLE_MENU): Locator {
        return this.nav(identifier).locator(`li.mm__item[data-mm-key="${key}"]`);
    }

    /** The link of an item: hovering it opens the item's submenu after the menu's delay. */
    link(key: string, identifier: string = SAMPLE_MENU): Locator {
        return this.item(key, identifier).locator(':scope > .mm__link');
    }

    /** The button that shows or hides an item's submenu. */
    toggle(key: string, identifier: string = SAMPLE_MENU): Locator {
        return this.item(key, identifier).locator(':scope > .mm__toggle');
    }

    /** The submenu of an item. */
    panel(key: string, identifier: string = SAMPLE_MENU): Locator {
        return this.item(key, identifier).locator(':scope > [data-mm-panel]');
    }

    /** Moves the pointer off the menu, to a corner of the page that reacts to nothing. */
    async pointAway(): Promise<void> {
        await this.page.mouse.move(1, 1);
    }

    /** The addresses of the pictures the menu's submenus hold, as the page names them. */
    async panelPictures(): Promise<string[]> {
        const sources = await this.nav().locator('.mm__panel img').evaluateAll(images => images.map(image => image.getAttribute('src') ?? ''));

        return sources.map(source => new URL(source, this.page.url()).href);
    }

    /** Every address the page asked for since this page object was made. */
    requests(): readonly string[] {
        return [...this.asked];
    }

    /** The box of an element, rounded to the pixel; the element must be drawn. */
    async box(locator: Locator): Promise<Box> {
        const box = await locator.boundingBox();

        if (box === null) {
            throw new Error(`${locator.toString()} takes no space on the page.`);
        }

        return { x: Math.round(box.x), y: Math.round(box.y), width: Math.round(box.width), height: Math.round(box.height) };
    }

    /** Where an element's top left corner is, rounded to the pixel; its size may grow as its pictures arrive. */
    async position(locator: Locator): Promise<{ x: number; y: number }> {
        const box = await this.box(locator);

        return { x: box.x, y: box.y };
    }

    /** Records every layout shift of the pages opened from now on, from the start of their loading. */
    async recordLayoutShifts(): Promise<void> {
        await this.page.addInitScript((key: string) => {
            const shifts: unknown[] = [];

            Object.defineProperty(window, key, { value: shifts });
            new PerformanceObserver(list => {
                const nav = document.querySelector('nav.mm');
                const main = document.getElementById('maincontent');

                for (const entry of list.getEntries()) {
                    const value: unknown = Reflect.get(entry, 'value');
                    const sources: unknown = Reflect.get(entry, 'sources');

                    shifts.push({
                        value,
                        sources: (Array.isArray(sources) ? sources : []).map((source: unknown) => {
                            const node: unknown = typeof source === 'object' && source !== null ? Reflect.get(source, 'node') : null;
                            const element = node instanceof Element ? node : null;

                            return {
                                inMenu: element !== null && nav !== null && nav.contains(element),
                                inMainContent: element !== null && main !== null && main.contains(element),
                                element: element === null
                                    ? 'an element no longer in the page'
                                    : `${element.tagName.toLowerCase()}${element.id === '' ? '' : `#${element.id}`}.${[...element.classList].join('.')}`,
                            };
                        }),
                    });
                }
            }).observe({ type: 'layout-shift', buffered: true });
        }, SHIFTS_KEY);
    }

    /** The layout shifts the page recorded so far. */
    async layoutShifts(): Promise<LayoutShift[]> {
        return parseShifts(await this.page.evaluate(key => Reflect.get(window, key), SHIFTS_KEY));
    }
}

/** The shifts that moved the menu or anything in the page's main content. */
export function shiftsOfMenuOrContent(shifts: readonly LayoutShift[]): LayoutShift[] {
    return shifts.filter(shift => shift.sources.some(source => source.inMenu || source.inMainContent));
}
