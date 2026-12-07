/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The keys that move between the tabs of a tabbed submenu, and where each one leads. */
const MOVES: Readonly<Record<string, (index: number, count: number) => number>> = Object.freeze({
    ArrowRight: (index: number, count: number) => (index + 1) % count,
    ArrowLeft: (index: number, count: number) => (index - 1 + count) % count,
    Home: () => 0,
    End: (_index: number, count: number) => count - 1,
});

/** The index of the tab a key leads to from the tab at `index` of `count`; null for a key the tabs leave alone. */
export function tabAfterKey(key: string, index: number, count: number): number | null {
    const move = Object.hasOwn(MOVES, key) ? MOVES[key] : undefined;
    return move === undefined || count < 1 ? null : move(index, count);
}
