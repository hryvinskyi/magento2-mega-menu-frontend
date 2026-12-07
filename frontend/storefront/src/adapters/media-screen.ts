/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

export interface MediaScreen {
    isBar(): boolean;
    /** Tells `changed` each time the screen crosses the width; returns the function that stops telling. */
    watch(changed: (isBar: boolean) => void): () => void;
}

/** Whether the screen is at least `barFrom` pixels wide, the width from which the menu is a bar. */
export function mediaScreen(window: Pick<Window, 'matchMedia'>, barFrom: number): MediaScreen {
    const query = window.matchMedia(`(min-width: ${barFrom}px)`);
    return {
        isBar: () => query.matches,
        watch(changed) {
            const listener = (event: MediaQueryListEvent): void => changed(event.matches);
            query.addEventListener('change', listener);
            return () => query.removeEventListener('change', listener);
        },
    };
}
