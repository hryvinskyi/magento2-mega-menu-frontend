/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The parts of the render that only the person editing the menu sees: a block with nothing to show, which says so, and
 * a column that holds no block yet, with a button that adds its first.
 *
 * A visitor is shown neither, so a menu that is tried, or shown under figures, goes without them: a panel left with
 * nothing goes too, and its item is the plain link it is in the shop.
 */
import { CONTROL } from '../adapters/dom-parts.ts';

const COLUMN = '.mm__col[data-mm-part]';
const NOTHING = '.mm__block--nothing';
const BUTTON = '[data-mm-add]';
const TITLE_CONTROL = 'mm__link--toggle';

type Undo = () => void;

const emptyColumns = (nav: HTMLElement): Element[] =>
    Array.from(nav.querySelectorAll(COLUMN)).filter((column) => column.childElementCount === 0);

/** Takes a part off the page, leaving a mark where it stood. */
function lift(part: Element): Undo {
    const place = part.ownerDocument.createComment('');
    part.replaceWith(place);

    return () => place.replaceWith(part);
}

/** Makes the title that opens a submenu on a click a title alone. */
function still(title: Element): Undo {
    const held = ['aria-expanded', 'aria-controls'].map((name) => [name, title.getAttribute(name)] as const);
    held.forEach(([name]) => title.removeAttribute(name));
    title.classList.remove(TITLE_CONTROL);

    return () => {
        held.forEach(([name, value]) => value !== null && title.setAttribute(name, value));
        title.classList.add(TITLE_CONTROL);
    };
}

/** Takes a panel without a column off its item, with whatever opens it. */
function withoutPanel(panel: Element): Undo[] {
    const control = Array.from(panel.parentElement?.children ?? []).find((child) => child.matches(CONTROL));

    return [
        ...(control ? [control.classList.contains(TITLE_CONTROL) ? still(control) : lift(control)] : []),
        lift(panel),
    ];
}

function takeOut(nav: HTMLElement): Undo {
    const undone = Array.from(nav.querySelectorAll(NOTHING), lift);
    for (const column of emptyColumns(nav)) {
        const panel = column.closest('[data-mm-panel]');
        const columns = column.parentElement;
        undone.unshift(lift(column));
        if (panel && columns?.parentElement === panel && columns.childElementCount === 0) {
            undone.unshift(...withoutPanel(panel).reverse());
        }
    }

    return () => undone.forEach((undo) => undo());
}

export interface EmptyParts {
    /** Shows them, each empty column with the button that adds its first block. */
    offer(nav: HTMLElement): void;
    /** Shows the menu without them, until they are offered again. */
    leaveOut(nav: HTMLElement): void;
}

/** The empty parts of each menu the page draws, under the wording of the button. */
export function emptyPartsOf(page: Document, wording: string): EmptyParts {
    const taken = new WeakMap<HTMLElement, Undo>();
    const glyph = page.querySelector<HTMLTemplateElement>('template[data-mm-glyph="add"]');

    return {
        offer(nav) {
            taken.get(nav)?.();
            taken.delete(nav);
            for (const column of emptyColumns(nav)) {
                const button = page.createElement('button');
                button.type = 'button';
                button.setAttribute('data-mm-add', '');
                if (glyph) {
                    button.append(glyph.content.cloneNode(true));
                }
                button.append(wording);
                column.append(button);
            }
        },
        leaveOut(nav) {
            if (taken.has(nav)) {
                return;
            }
            nav.querySelectorAll(BUTTON).forEach((button) => button.remove());
            taken.set(nav, takeOut(nav));
        },
    };
}
