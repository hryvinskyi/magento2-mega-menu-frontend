/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { SubmenuStore } from '../application/ports.ts';

export interface StorageWindow {
    readonly sessionStorage: Pick<Storage, 'getItem' | 'setItem'>;
}

/**
 * The tab's session storage as the store of received submenus. A browser may refuse the storage outright (privacy
 * settings) or refuse a write (a full quota); either way the menu goes on without the copy and asks the address
 * again, so the refusal is not passed on.
 */
export function sessionStore(window: StorageWindow): SubmenuStore {
    return {
        read(name) {
            try {
                return window.sessionStorage.getItem(name);
            } catch {
                return null;
            }
        },
        write(name, value) {
            try {
                window.sessionStorage.setItem(name, value);
            } catch {
                // Not kept: the next page asks for the submenus again.
            }
        },
    };
}
