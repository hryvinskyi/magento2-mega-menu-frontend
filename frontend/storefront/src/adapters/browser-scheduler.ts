/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { Scheduler } from '../application/ports.ts';

/** How long after the page loaded a browser without idle callbacks is taken as idle, in milliseconds. */
export const IDLE_WITHOUT_CALLBACKS = 1000;

export interface TimerWindow {
    readonly document: { readonly readyState: string };
    addEventListener(type: 'load', run: () => void): void;
    removeEventListener(type: 'load', run: () => void): void;
    setTimeout(run: () => void, ms: number): number;
    clearTimeout(timer: number): void;
    requestIdleCallback?: (run: () => void) => number;
    cancelIdleCallback?: (handle: number) => void;
}

const nothing = (): void => undefined;

/** The browser's timers; "idle" waits for the page's load event first, then for an idle moment. */
export function browserScheduler(window: TimerWindow): Scheduler {
    function idleMoment(run: () => void): () => void {
        const { requestIdleCallback, cancelIdleCallback } = window;
        if (requestIdleCallback !== undefined && cancelIdleCallback !== undefined) {
            const handle = requestIdleCallback.call(window, run);
            return () => cancelIdleCallback.call(window, handle);
        }
        const timer = window.setTimeout(run, IDLE_WITHOUT_CALLBACKS);
        return () => window.clearTimeout(timer);
    }

    return {
        after(ms, run) {
            const timer = window.setTimeout(run, ms);
            return () => window.clearTimeout(timer);
        },
        whenIdle(run) {
            if (window.document.readyState === 'complete') {
                return idleMoment(run);
            }
            let cancel = nothing;
            const loaded = (): void => {
                cancel = idleMoment(run);
            };
            window.addEventListener('load', loaded);
            cancel = () => window.removeEventListener('load', loaded);
            return () => cancel();
        },
    };
}
