/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The bottom bar of the menu a page shows: a `nav` of its own, outside the menu's. */
export const BOTTOM_BAR = 'nav[data-mm-bottom]';

/**
 * Puts the bottom bar of a draft in the place of the page's; null leaves the page with none. Answers what puts the
 * page's own back.
 */
export function swapBottomBar(page: Document, next: HTMLElement | null): () => void {
    const previous = page.querySelector<HTMLElement>(BOTTOM_BAR);
    const holder = previous?.parentElement ?? page.body;
    const after = previous?.nextSibling ?? null;
    previous?.remove();
    if (next) {
        holder.insertBefore(next, after);
    }
    return () => {
        next?.remove();
        if (previous) {
            holder.insertBefore(previous, after);
        }
    };
}
