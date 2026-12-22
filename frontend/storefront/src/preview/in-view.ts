/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The room left around a part brought into view: its outline stands outside it, and its label over that. */
const ROOM = 40;

/** A list that scrolls, as a level of the drawer or a tall panel is, or else the page. */
function scrollerOf(part: Element): Element | null {
    const { scrollingElement, defaultView } = part.ownerDocument;
    for (let around = part.parentElement; around !== null && around !== scrollingElement; around = around.parentElement) {
        if (around.scrollHeight > around.clientHeight
            && /auto|scroll/.test(defaultView?.getComputedStyle(around).overflowY ?? '')) {
            return around;
        }
    }

    return scrollingElement;
}

/**
 * Scrolls a part into view, up and down only: whole when there is room for it, and from its top when there is not. A
 * part that is seen whole already leaves everything where it is, and one that is seen whole from the very top is shown
 * from there, with the bar it opens from.
 *
 * @returns whether the part is drawn at all; one that is not has no place to scroll to.
 */
export function bringIntoView(part: Element): boolean {
    const scroller = scrollerOf(part);
    if (scroller === null || part.getClientRects().length === 0) {
        return false;
    }
    const start = scroller === part.ownerDocument.scrollingElement ? 0 : scroller.getBoundingClientRect().top;
    const { top, bottom } = part.getBoundingClientRect();
    const above = top - ROOM - start;
    const below = bottom + ROOM - start - scroller.clientHeight;
    if (above < 0) {
        scroller.scrollTop = below + scroller.scrollTop <= 0 ? 0 : scroller.scrollTop + above;
    } else if (below > 0) {
        scroller.scrollTop += Math.min(above, below);
    }

    return true;
}
