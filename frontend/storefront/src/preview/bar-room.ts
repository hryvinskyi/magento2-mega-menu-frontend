/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { BarRoom } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { mediaScreen } from '../adapters/media-screen.ts';
import { parseConfig } from '../domain/config.ts';

/** Read the space left by the header once the replacement and its styles are in the document. */
export function barRoom(view: Window, nav: HTMLElement | null): BarRoom | undefined {
    try {
        if (!nav?.isConnected || nav.hasAttribute('data-mm-drawer')) {
            return undefined;
        }
        const { barFrom } = parseConfig(nav.querySelector('script[data-mm-config]')?.textContent);
        const bar = nav.querySelector<HTMLElement>(':scope > .mm__bar');
        if (!bar || !mediaScreen(view, barFrom).isBar()) {
            return undefined;
        }
        const style = view.getComputedStyle(bar);
        if ((style.display !== 'flex' && style.display !== 'inline-flex')
            || (style.flexDirection !== 'row' && style.flexDirection !== 'row-reverse')) {
            return undefined;
        }
        const items = bar.querySelectorAll(':scope > .mm__item:not([hidden])');
        const visible = { visibilityProperty: true, opacityProperty: true };
        if (!bar.checkVisibility(visible) || !Array.from(items).some((item) => item.checkVisibility(visible))) {
            return undefined;
        }
        // clientWidth already excludes borders and the scrollbar and is unaffected by preview scaling.
        const width = Math.floor(bar.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight));
        return width > 0 ? { viewport: view.innerWidth, width } : undefined;
    } catch {
        // An unavailable layout must never turn a successful swap into a missing acknowledgement.
        return undefined;
    }
}
