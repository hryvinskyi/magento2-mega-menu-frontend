/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What an event landed on, and whether the page may answer it in the browser's place. */

export const elementOf = (target: EventTarget | null): Element | null => (target instanceof Element ? target : null);

/** A click that follows a link in this tab, as opposed to one for a new tab, a new window or a download. */
export const isPlain = (event: MouseEvent): boolean =>
    event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;

/** A key that presses a button. */
export const presses = (event: KeyboardEvent): boolean => event.key === 'Enter' || event.key === ' ';
