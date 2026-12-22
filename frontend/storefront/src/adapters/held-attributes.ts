/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Attributes a script sets on elements it does not own, such as the theme's, and puts back exactly as they were.
 */
export interface HeldAttributes {
    /** Sets the attribute, or takes it off when `value` is null. */
    set(element: Element, name: string, value: string | null): void;
    /** Puts back every attribute set since the last time, the last one first. */
    restore(): void;
}

function put(element: Element, name: string, value: string | null): void {
    if (value === null) {
        element.removeAttribute(name);
        return;
    }
    element.setAttribute(name, value);
}

export function heldAttributes(): HeldAttributes {
    let former: (() => void)[] = [];
    return {
        set(element, name, value) {
            const before = element.getAttribute(name);
            former.unshift(() => put(element, name, before));
            put(element, name, value);
        },
        restore() {
            const all = former;
            former = [];
            all.forEach((putBack) => putBack());
        },
    };
}
