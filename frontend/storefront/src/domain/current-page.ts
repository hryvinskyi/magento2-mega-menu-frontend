/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

const placeOf = (address: string): string => address.split(/[?#]/, 1)[0] ?? address;

const withoutFragment = (address: string): string => address.split('#', 1)[0] ?? address;

/** Whether a link to `link` leads to the page at `page`; both are absolute, and a fragment does not count. */
export const leadsToPage = (link: string, page: string): boolean => withoutFragment(link) === withoutFragment(page);

/** Whether both addresses, absolute ones, name the same page, whatever they ask of it: origin and path count. */
export const leadsToPlace = (link: string, page: string): boolean => placeOf(link) === placeOf(page);

/**
 * Whether a link leads where a link the server marked as the current page leads. The server marks by what a link
 * leads to — its target, such as a category — and not by its address, so a link it would have marked in submenus
 * written with the page is told by the same target.
 */
export const leadsWhereMarked = (target: string | null, marked: ReadonlySet<string>): boolean =>
    target !== null && marked.has(target);
