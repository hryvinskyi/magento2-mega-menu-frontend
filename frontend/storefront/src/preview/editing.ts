/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { drawn, type PreviewMode, type ToThePreview } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { barRoom } from './bar-room.ts';
import { swapBottomBar } from './bottom-bar.ts';
import { carryPictures, scrolledLists } from './carrying.ts';
import { emptyPartsOf } from './empty-parts.ts';
import { figuresOver } from './figures.ts';
import { menuOf, showDraft } from './fragment.ts';
import { bringIntoView } from './in-view.ts';
import { hiddenParts, shownSubmenu, type EditorObeying, type Reports } from './reporting.ts';
import { phoneView, restore } from './rules.ts';
import { selectCategory, selectedCategory } from './tabs.ts';

interface Config {
    readonly fragmentAddress: string | null;
    readonly expired: boolean;
    readonly addBlock: string;
}

export function configOf(page: Document): Config | null {
    const printed = page.querySelector('script[type="application/json"][data-mm-preview]')?.textContent;
    if (!printed) {
        return null;
    }
    try {
        const config: unknown = JSON.parse(printed);
        if (!config || typeof config !== 'object'
            || !('editorOrigin' in config) || typeof config.editorOrigin !== 'string'
            || config.editorOrigin !== page.querySelector('script[data-mm-editor]')?.getAttribute('data-mm-editor')
            || !('fragmentAddress' in config)
            || !(config.fragmentAddress === null || typeof config.fragmentAddress === 'string')
            || !('expired' in config) || typeof config.expired !== 'boolean'
            || !('addBlock' in config) || typeof config.addBlock !== 'string') {
            return null;
        }
        return { fragmentAddress: config.fragmentAddress, expired: config.expired, addBlock: config.addBlock };
    } catch {
        return null;
    }
}

/** Every place a part is drawn at: a group of categories is drawn as one item for each of them. */
function placesOf(nav: HTMLElement, id: string | null): HTMLElement[] {
    return id === null ? [] : Array.from(nav.querySelectorAll<HTMLElement>('[data-mm-part]'))
        .filter((part) => part.getAttribute('data-mm-part') === id && !part.closest('[role="tabpanel"][hidden]'));
}

const partOf = (nav: HTMLElement, id: string | null): HTMLElement | null => placesOf(nav, id)[0] ?? null;

function reveal(nav: HTMLElement, id: string | null): void {
    nav.dispatchEvent(new CustomEvent('mm:reveal', { detail: partOf(nav, id) }));
}

const FRAME = 'data-mm-frame';
const LABEL = 'data-mm-label';

function sign(target: Element, attribute: string, text: string): void {
    const drawn = target.ownerDocument.createElement('span');
    drawn.setAttribute(attribute, '');
    drawn.textContent = text;
    target.append(drawn);
}

/** The outermost places of a part: what a group draws under its own items is not marked again. */
const outermost = (places: readonly HTMLElement[]): HTMLElement[] =>
    places.filter((place) => !places.some((other) => other !== place && other.contains(place)));

/** Marks the chosen part: an item at its link, wherever it is drawn, and any other part under its label, if it has one. */
function mark(nav: HTMLElement, selection: ToThePreview<'outline'> | null): void {
    nav.querySelectorAll('[data-mm-selected]').forEach((marked) => marked.removeAttribute('data-mm-selected'));
    nav.querySelectorAll(`[${FRAME}], [${LABEL}]`).forEach((drawn) => drawn.remove());
    for (const part of outermost(placesOf(nav, selection?.partId ?? null))) {
        const link = part.matches('.mm__item') ? part.querySelector(':scope > .mm__link') : null;
        (link ?? part).setAttribute('data-mm-selected', '');
        if (link) {
            sign(link, FRAME, '');
        } else if (selection?.label) {
            sign(part, LABEL, selection.label);
        }
    }
}

export function editing(view: Window, config: Config, reports: Reports): EditorObeying {
    const page = view.document;
    const menu = (): HTMLElement | null => menuOf(page);
    const switchedOff = (): boolean => page.querySelector('p[data-mm-preview="off"]') !== null;
    const empty = emptyPartsOf(page, config.addBlock);
    const figured = figuresOver(view, menu, reports.tell);
    /** What the render is for: the menu worked on, walked as a visitor walks it, or shown under figures for good. */
    let mode: PreviewMode | 'figures' = 'edit';
    let selected: ToThePreview<'outline'> | null = null;
    /** Whether the chosen part is still to be brought into view: a new one is drawn only with the next draft. */
    let unseen = false;
    let requested: string | null = null;
    /** What the phone's menu was last asked to show. */
    let onPhone: ToThePreview<'phone'> | null = null;
    let pendingCategory: number | undefined;
    let sheet: CSSStyleSheet | undefined;
    /** The draft the page itself was drawn from, until another one takes its place. */
    let loadedWith = config.expired ? null : new URL(page.URL).searchParams.get('draft');
    /** The answer the menu on the screen was drawn from; none when the page brought the menu with it. */
    let written: string | undefined;

    function applyCategory(nav: HTMLElement): void {
        if (mode !== 'edit' || pendingCategory === undefined) {
            return;
        }
        const item = partOf(nav, requested);
        if (item) {
            selectCategory(nav, item, pendingCategory);
            pendingCategory = undefined;
        }
    }

    function decorate(nav: HTMLElement): void {
        nav.toggleAttribute('data-mm-try', mode === 'try');
        nav.toggleAttribute('data-mm-edit', mode === 'edit');
        if (mode === 'edit') {
            empty.offer(nav);
        } else {
            empty.leaveOut(nav);
        }
        mark(nav, mode === 'edit' ? selected : null);
        if (mode === 'figures') {
            figured.draw(nav);
        }
    }

    function look(nav: HTMLElement): void {
        const chosen = unseen && mode === 'edit' ? nav.querySelector('[data-mm-selected]') : null;
        if (chosen && bringIntoView(chosen)) {
            unseen = false;
        }
    }

    function showOnPhone(nav: HTMLElement, message: ToThePreview<'phone'>): void {
        const { drawer, part } = phoneView(message);
        nav.dispatchEvent(new CustomEvent('mm:drawer', { detail: drawer }));
        if (part !== undefined) {
            if (requested !== part) {
                pendingCategory = undefined;
            }
            requested = part;
            reveal(nav, part);
            unseen = true;
            look(nav);
        }
    }

    // The menu closes what is open when it turns from a bar into a drawer or back, and the frame may be told what to
    // show before it has its new width: what was asked for is shown again once the menu has turned.
    page.addEventListener('mm:screen', (event) => {
        const nav = menu();
        if (!nav || mode === 'figures' || !(event instanceof CustomEvent)) {
            return;
        }
        if (event.detail === false && onPhone) {
            showOnPhone(nav, onPhone);
        } else if (event.detail === true && mode === 'edit') {
            reveal(nav, requested);
        }
    });

    const initial = menu();
    if (initial) {
        decorate(initial);
    }
    const { show, cancel } = showDraft(view, config.fragmentAddress, reports.tell, (fragment) => {
        const previous = menu();
        const { hidden } = fragment;
        if (fragment.nav === null) {
            if (previous || !switchedOff()) {
                return false;
            }
            reports.replaced(hidden);
            return true;
        }
        const { nav, bottom, styles } = fragment;
        if (!previous || previous.getAttribute('data-mm') !== nav.getAttribute('data-mm')) {
            return false;
        }
        if (written === fragment.written) {
            reports.replaced(hidden);
            return true;
        }
        const shown = shownSubmenu(page);
        const reopen = (nav: HTMLElement): void => {
            if (mode === 'figures') {
                figured.open(nav);
                return;
            }
            reveal(nav, restore(mode, shown.partId, requested));
        };
        const category = shown.partId === null ? selectedCategory(partOf(previous, requested)) : shown.tabCategoryId;
        const before = [...page.adoptedStyleSheets];
        const scrollBack = scrolledLists(previous);
        page.adoptedStyleSheets = [...before, styles];
        const bottomBarBack = swapBottomBar(page, bottom);
        try {
            carryPictures(previous, nav);
            previous.replaceWith(nav);
            if (category !== undefined) {
                const item = partOf(nav, shown.partId ?? requested);
                if (item) {
                    selectCategory(nav, item, category);
                }
            }
            applyCategory(nav);
            decorate(nav);
            page.dispatchEvent(new CustomEvent('mm:replace', { detail: { previous, nav } }));
            reopen(nav);
            scrollBack(nav);
            look(nav);
            nav.querySelectorAll('[data-mm-open]').forEach((item) => item.setAttribute('data-mm-restored', ''));
            page.adoptedStyleSheets = [...before.filter((current) => current !== sheet), styles];
            page.querySelector('style[data-mm-own]')?.remove();
            if (mode === 'figures') {
                figured.follow(previous, nav);
            }
        } catch {
            page.adoptedStyleSheets = before;
            bottomBarBack();
            if (nav.isConnected) {
                nav.replaceWith(previous);
                page.dispatchEvent(new CustomEvent('mm:replace', { detail: { previous: nav, nav: previous } }));
                reopen(previous);
            }
            return false;
        }
        sheet = styles;
        written = fragment.written;
        loadedWith = null;
        reports.replaced(hidden);
        return true;
    });

    return {
        show({ token }) {
            if (token !== loadedWith || (menu() === null && !switchedOff())) {
                show(token);
                return;
            }
            cancel();
            reports.replaced(hiddenParts(page) ?? []);
            reports.tell(drawn(token, 'shown', barRoom(view, menu())));
        },
        cancel,
        open({ partId, tabCategoryId }) {
            requested = partId;
            pendingCategory = tabCategoryId;
            const nav = menu();
            if (nav && mode === 'edit') {
                applyCategory(nav);
                reveal(nav, partId);
            }
        },
        tabChanged() {
            const nav = menu();
            if (nav && selected && mode === 'edit') {
                mark(nav, selected);
            }
        },
        outline(message) {
            unseen = message.partId !== selected?.partId || unseen;
            selected = message;
            const nav = menu();
            if (nav && mode === 'edit') {
                mark(nav, message);
                look(nav);
            }
        },
        mode(message) {
            const nav = menu();
            if (mode === 'figures' || mode === message.mode || !nav) {
                return;
            }
            mode = message.mode;
            if (mode === 'edit') {
                decorate(nav);
                applyCategory(nav);
                reveal(nav, requested);
            } else {
                reveal(nav, null);
                decorate(nav);
            }
        },
        phone(message) {
            onPhone = message;
            const nav = menu();
            if (mode !== 'figures' && nav) {
                showOnPhone(nav, message);
            }
        },
        figures(message) {
            mode = 'figures';
            figured.take(message);
            const nav = menu();
            if (nav) {
                decorate(nav);
                figured.open(nav);
            }
        },
    };
}
