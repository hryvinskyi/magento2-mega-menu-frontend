/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { MenuHandle } from '../main.ts';

/** Only the adapter that owns the outgoing nav follows it to its replacement. */
export function followMenu(initial: HTMLElement, mount: (nav: HTMLElement) => MenuHandle): MenuHandle {
    let current = initial;
    let handle = mount(current);
    const listening = new AbortController();
    initial.ownerDocument.addEventListener('mm:replace', (event) => {
        const detail: unknown = event instanceof CustomEvent ? event.detail : null;
        if (!detail || typeof detail !== 'object' || !('previous' in detail) || detail.previous !== current
            || !('nav' in detail) || !(detail.nav instanceof HTMLElement)) {
            return;
        }
        const open = current.hasAttribute('data-mm-drawer');
        handle.stop();
        current = detail.nav;
        handle = mount(current);
        if (open) {
            handle.setDrawer(true);
        }
    }, { signal: listening.signal });
    return {
        setDrawer: (open) => handle.setDrawer(open),
        stop() {
            listening.abort();
            handle.stop();
        },
    };
}
