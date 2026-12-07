/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { SubmenuSource } from '../application/ports.ts';

/** How long, in milliseconds, a request for submenus may take, its body included, before it is given up. */
export const DEADLINE = 8000;

export interface RequestWindow {
    fetch(url: string, init: RequestInit & { signal: AbortSignal }): Promise<Pick<Response, 'ok' | 'text'>>;
    setTimeout(run: () => void, ms: number): number;
    clearTimeout(timer: number): void;
}

/** Submenus asked from the page's own server with the visitor's cookies; a failed or late answer fails. */
export function fetchSource(window: RequestWindow): SubmenuSource {
    return {
        fetch(url) {
            const controller = new AbortController();
            const timer = window.setTimeout(() => controller.abort(), DEADLINE);
            const answer = window
                .fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html' }, signal: controller.signal })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(`The submenus at ${url} were answered with an error`);
                    }
                    return response.text();
                })
                .finally(() => window.clearTimeout(timer));
            return { answer, cancel: () => controller.abort() };
        },
    };
}
