/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { FromThePreview, ToThePreview } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import {
    carryPictures, editMode, fragmentSwaps, openedWith, scrolledLists, settingsIn, type EditNames, type Marking,
} from 'Hryvinskyi_StorefrontPreview/preview-frame';
import { swapBottomBar } from './bottom-bar.ts';
import { emptyPartsOf } from './empty-parts.ts';
import { figuresOver } from './figures.ts';
import { menuOf, showDraft, type Fragment, type MenuFragment } from './fragment.ts';
import { EDITOR_ORIGIN, hiddenParts, shownSubmenu, type EditorObeying, type Reports } from './reporting.ts';
import { phoneView, restore } from './rules.ts';
import { selectCategory, selectedCategory } from './tabs.ts';

interface Config {
    readonly fragmentAddress: string | null;
    readonly expired: boolean;
    readonly addBlock: string;
}

export function configOf(page: Document): Config | null {
    const settings = settingsIn(page, { origin: EDITOR_ORIGIN, settings: 'data-mm-preview' });
    const addBlock = settings?.own['addBlock'];

    return settings === null || typeof addBlock !== 'string'
        ? null
        : { fragmentAddress: settings.fragmentAddress, expired: settings.expired, addBlock };
}

const NAMES: EditNames = {
    part: 'data-mm-part',
    edit: 'data-mm-edit',
    try: 'data-mm-try',
    selected: 'data-mm-selected',
    label: 'data-mm-label',
};

/** The frame drawn around the link of a chosen item, in place of a label. */
const FRAME = 'data-mm-frame';

/** Every place a part is drawn at: a group of categories is drawn as one item for each of them. */
function placesOf(nav: HTMLElement, id: string | null): HTMLElement[] {
    return id === null ? [] : Array.from(nav.querySelectorAll<HTMLElement>(`[${NAMES.part}]`))
        .filter((part) => part.getAttribute(NAMES.part) === id && !part.closest('[role="tabpanel"][hidden]'));
}

const partOf = (nav: HTMLElement, id: string | null): HTMLElement | null => placesOf(nav, id)[0] ?? null;

function reveal(nav: HTMLElement, id: string | null): void {
    nav.dispatchEvent(new CustomEvent('mm:reveal', { detail: partOf(nav, id) }));
}

const itemLink = (part: HTMLElement): HTMLElement | null =>
    part.matches('.mm__item') ? part.querySelector<HTMLElement>(':scope > .mm__link') : null;

/**
 * The elements a chosen part is outlined at: an item at its link, wherever it is drawn, and any other part itself.
 * What a group draws under its own items is left out here, because a link does not hold the items under it.
 */
function outlinedAt(nav: HTMLElement, id: string): HTMLElement[] {
    const places = placesOf(nav, id);

    return places
        .filter((place) => !places.some((other) => other !== place && other.contains(place)))
        .map((place) => itemLink(place) ?? place);
}

function sign(target: HTMLElement, attribute: string, text: string): void {
    const drawn = target.ownerDocument.createElement('span');
    drawn.setAttribute(attribute, '');
    drawn.textContent = text;
    target.append(drawn);
}

/** Frames the link of an item, and draws any other part under its label, if it has one. */
const MARKING: Marking = {
    mark(place, label): void {
        place.setAttribute(NAMES.selected, '');
        if (!place.hasAttribute(NAMES.part)) {
            sign(place, FRAME, '');
            return;
        }
        if (label !== '') {
            sign(place, NAMES.label, label);
        }
    },
    clear(nav): void {
        nav.querySelectorAll(`[${NAMES.selected}]`).forEach((marked) => marked.removeAttribute(NAMES.selected));
        nav.querySelectorAll(`[${FRAME}], [${NAMES.label}]`).forEach((drawn) => drawn.remove());
    },
};

export function editing(view: Window, config: Config, reports: Reports): EditorObeying {
    const page = view.document;
    const menu = (): HTMLElement | null => menuOf(page);
    const switchedOff = (): boolean => page.querySelector('p[data-mm-preview="off"]') !== null;
    const empty = emptyPartsOf(page, config.addBlock);
    const figured = figuresOver(view, menu, reports.tell);
    const swapIn = fragmentSwaps(page);
    /** Whether the menu is shown under figures, which it then is for good: nobody edits it or walks it. */
    let underFigures = false;
    const edit = editMode(() => underFigures ? null : menu(), NAMES, { marking: MARKING, placesOf: outlinedAt });
    const inEdit = (): boolean => !underFigures && edit.inEdit();
    let selected: ToThePreview<'outline'> | null = null;
    let requested: string | null = null;
    /** What the phone's menu was last asked to show. */
    let onPhone: ToThePreview<'phone'> | null = null;
    let pendingCategory: number | undefined;
    /** The answer the menu on the screen was drawn from; none when the page brought the menu with it. */
    let written: string | undefined;
    /** The parts the visit is not shown in the menu on the screen. */
    let hidden = hiddenParts(page) ?? [];

    function applyCategory(nav: HTMLElement): void {
        if (!inEdit() || pendingCategory === undefined) {
            return;
        }
        const item = partOf(nav, requested);
        if (item) {
            selectCategory(nav, item, pendingCategory);
            pendingCategory = undefined;
        }
    }

    function drawFigures(nav: HTMLElement): void {
        empty.leaveOut(nav);
        nav.removeAttribute(NAMES.edit);
        nav.removeAttribute(NAMES.try);
        MARKING.clear(nav);
        figured.draw(nav);
    }

    /** Gives a menu what it is shown with. The empty parts go first: a label would make a column look filled. */
    function decorate(nav: HTMLElement): void {
        if (underFigures) {
            drawFigures(nav);
            return;
        }
        if (edit.inEdit()) {
            empty.offer(nav);
        } else {
            empty.leaveOut(nav);
        }
        edit.dress(nav);
    }

    /** Brings the chosen part into view once more, though it was seen before: choosing none forgets that it was. */
    function lookAgain(): void {
        if (selected) {
            edit.outline(null, '');
            edit.outline(selected.partId, selected.label);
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
            lookAgain();
        }
    }

    // The menu closes what is open when it turns from a bar into a drawer or back, and the frame may be told what to
    // show before it has its new width: what was asked for is shown again once the menu has turned.
    page.addEventListener('mm:screen', (event) => {
        const nav = menu();
        if (!nav || underFigures || !(event instanceof CustomEvent)) {
            return;
        }
        if (event.detail === false && onPhone) {
            showOnPhone(nav, onPhone);
            return;
        }
        if (event.detail === true && inEdit()) {
            reveal(nav, requested);
        }
    });

    const initial = menu();
    if (initial) {
        decorate(initial);
    }

    /** Puts a newer menu in the place of the one on the screen, open, scrolled and marked as that one was. */
    function replaceMenu(previous: HTMLElement, { nav, bottom, styles }: MenuFragment): boolean {
        const shown = shownSubmenu(page);
        const category = shown.partId === null ? selectedCategory(partOf(previous, requested)) : shown.tabCategoryId;
        const scrollBack = scrolledLists(previous, NAMES.part);
        const bottomBarBack = swapBottomBar(page, bottom);
        /** Tells the menu's script which menu took the place of which, and opens in it what was open. */
        const takeOver = (gone: HTMLElement, come: HTMLElement): void => {
            page.dispatchEvent(new CustomEvent('mm:replace', { detail: { previous: gone, nav: come } }));
            if (underFigures) {
                figured.open(come);
                return;
            }
            reveal(come, restore(inEdit() ? 'edit' : 'try', shown.partId, requested));
        };

        return swapIn({
            previous,
            next: nav,
            styles,
            prepare: () => carryPictures(previous, nav),
            settle() {
                const item = partOf(nav, shown.partId ?? requested);
                if (item && category !== undefined) {
                    selectCategory(nav, item, category);
                }
                applyCategory(nav);
                decorate(nav);
                takeOver(previous, nav);
                scrollBack(nav);
                edit.look();
                nav.querySelectorAll('[data-mm-open]').forEach((open) => open.setAttribute('data-mm-restored', ''));
                if (underFigures) {
                    figured.follow(previous, nav);
                }
            },
            putBack(stood) {
                bottomBarBack();
                if (stood) {
                    takeOver(nav, previous);
                }
            },
        });
    }

    /** Whether the page now shows the draft an answer holds. */
    function showFragment(fragment: Fragment): boolean {
        const previous = menu();
        if (fragment.nav === null) {
            return previous === null && switchedOff();
        }
        if (!previous || previous.getAttribute('data-mm') !== fragment.nav.getAttribute('data-mm')) {
            return false;
        }
        if (written === fragment.written) {
            return true;
        }
        if (!replaceMenu(previous, fragment)) {
            return false;
        }
        written = fragment.written;
        page.querySelector('style[data-mm-own]')?.remove();
        if (underFigures) {
            figured.wear();
        }

        return true;
    }

    /** Tells what became of a draft; one that is shown, after the parts its visit is not shown. */
    function tellDrawn(message: FromThePreview<'drawn'>): void {
        if (message.outcome === 'shown') {
            reports.replaced(hidden);
        }
        reports.tell(message);
    }

    const { show, cancel } = showDraft(view, config.fragmentAddress, tellDrawn, (fragment) => {
        const shown = showFragment(fragment);
        if (shown) {
            hidden = fragment.hidden;
        }

        return shown;
    }, {
        token: config.expired ? null : openedWith(page),
        stillShown: () => menu() !== null || switchedOff(),
    });

    return {
        show: ({ token }) => show(token),
        cancel,
        open({ partId, tabCategoryId }) {
            requested = partId;
            pendingCategory = tabCategoryId;
            const nav = menu();
            if (nav && inEdit()) {
                applyCategory(nav);
                reveal(nav, partId);
            }
        },
        tabChanged() {
            const nav = menu();
            if (nav && inEdit()) {
                edit.dress(nav);
            }
        },
        outline(message) {
            selected = message;
            edit.outline(message.partId, message.label);
        },
        mode(message) {
            const nav = menu();
            const toEdit = message.mode === 'edit';
            if (underFigures || !nav || toEdit === edit.inEdit()) {
                return;
            }
            if (toEdit) {
                empty.offer(nav);
                edit.turn('edit');
                applyCategory(nav);
                reveal(nav, requested);
            } else {
                reveal(nav, null);
                empty.leaveOut(nav);
                edit.turn('try');
            }
        },
        phone(message) {
            onPhone = message;
            const nav = menu();
            if (!underFigures && nav) {
                showOnPhone(nav, message);
            }
        },
        figures(message) {
            underFigures = true;
            figured.take(message);
            const nav = menu();
            if (nav) {
                decorate(nav);
                figured.open(nav);
            }
        },
    };
}
