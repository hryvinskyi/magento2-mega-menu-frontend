/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

const next = (index: number, count: number): number => (index + 1) % count;
const previous = (index: number, count: number): number => (index - 1 + count) % count;

/**
 * The keys that move between the tabs of a tabbed submenu, and where each one leads. The tabs stand one below
 * another, so Down and Up lead where the eye expects them; Right and Left lead the same way.
 */
const MOVES: Readonly<Record<string, (index: number, count: number) => number>> = Object.freeze({
    ArrowDown: next,
    ArrowUp: previous,
    ArrowRight: next,
    ArrowLeft: previous,
    Home: () => 0,
    End: (_index: number, count: number) => count - 1,
});

/** The index of the tab a key leads to from the tab at `index` of `count`; null for a key the tabs leave alone. */
export function tabAfterKey(key: string, index: number, count: number): number | null {
    const move = Object.hasOwn(MOVES, key) ? MOVES[key] : undefined;
    return move === undefined || count < 1 ? null : move(index, count);
}
