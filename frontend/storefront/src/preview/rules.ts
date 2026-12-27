/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { PhoneScreen, PreviewMode } from 'Hryvinskyi_MegaMenuApi/preview-protocol';

/** Only the category target printed on the tab identifies its category. */
export function tabCategory(target: string | null): number | undefined {
    if (!target || !/^c[1-9][0-9]*$/.test(target)) {
        return undefined;
    }
    const id = Number(target.slice(1));
    return Number.isSafeInteger(id) ? id : undefined;
}

/** Prefer what the visitor is looking at. An editor can request a part before it arrives. */
export function restore(mode: PreviewMode, shown: string | null, requested: string | null): string | null {
    return shown ?? (mode === 'edit' ? requested : null);
}

export function phoneView(screen: PhoneScreen): { readonly drawer: boolean; readonly part?: string | null } {
    if (screen.view === 'closed') {
        return { drawer: false };
    }
    return { drawer: true, part: screen.view === 'part' ? screen.partId : null };
}

/** How much of a row is shaded, in percent of its width: a figure that is drawn is never without a length to see. */
export function shadedLength(share: number): number {
    return Math.max(3, Math.round(100 * share));
}
