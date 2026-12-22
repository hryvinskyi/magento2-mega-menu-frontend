/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a menu hands on to the one that takes its place, so the change of a word is seen as the change of a word:
 * the pictures that are already on the screen, and where its lists are scrolled to.
 *
 * A picture written the same is the same picture. The element itself moves, because a new one with the same address
 * is empty until the browser has drawn it, even when the file is at hand.
 */

const elementsByName = <T extends Element>(elements: Iterable<T>, nameOf: (element: T) => string): Map<string, T[]> => {
    const named = new Map<string, T[]>();
    for (const element of elements) {
        const name = nameOf(element);
        named.set(name, [...(named.get(name) ?? []), element]);
    }

    return named;
};

/** Two elements change places; both menus stay whole, whichever of them the page goes on showing. */
function exchange(one: Element, other: Element): void {
    const place = one.ownerDocument.createComment('');
    one.replaceWith(place);
    other.replaceWith(one);
    place.replaceWith(other);
}

/** Moves each picture of `previous` to where `next` has the same one. */
export function carryPictures(previous: Element, next: Element): void {
    const written = (picture: Element): string => picture.outerHTML;
    const drawn = elementsByName(previous.querySelectorAll('img'), written);
    for (const picture of next.querySelectorAll('img')) {
        const same = drawn.get(written(picture))?.shift();
        if (same) {
            exchange(same, picture);
        }
    }
}

/** A list by the part it stands in and its place in the markup's own terms, which a newer menu writes the same. */
const placeOf = (element: Element): string =>
    `${element.closest('[data-mm-part]')?.getAttribute('data-mm-part') ?? ''} ${element.classList[0] ?? ''}`;

/** Notes where the lists of `previous` are scrolled to; the function returned scrolls those of `next` there. */
export function scrolledLists(previous: Element): (next: Element) => void {
    const scrolled = [previous, ...previous.querySelectorAll('*')]
        .filter(({ scrollTop, scrollLeft }) => scrollTop !== 0 || scrollLeft !== 0)
        .map((element) => ({ place: placeOf(element), top: element.scrollTop, left: element.scrollLeft }));

    return (next) => {
        if (scrolled.length === 0) {
            return;
        }
        const lists = elementsByName([next, ...next.querySelectorAll('*')], placeOf);
        for (const { place, top, left } of scrolled) {
            const list = lists.get(place)?.[0];
            if (list) {
                list.scrollTop = top;
                list.scrollLeft = left;
            }
        }
    };
}
