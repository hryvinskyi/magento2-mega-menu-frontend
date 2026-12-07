/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu's settings as the page prints them, parsed: the config block's JSON and the `nav`'s attributes. Nothing
 * the page prints can stop the menu from starting: a value that is missing or wrong gives way to its default, and
 * submenus are loaded only from an address the config names in full.
 */

/** How a submenu of the bar opens: on hover (its control opens it too) or on click only. */
export type Trigger = 'hover' | 'click';

/** How a submenu opens in the drawer: as a screen of its own, or unfolding in place. */
export type PhoneBehaviour = 'drill' | 'accordion';

/** Where the submenus that are not in the page are asked from, and the key their stored copy is valid for. */
export interface SubmenuAddress {
    readonly url: string;
    readonly key: string;
}

export interface MenuConfig {
    /** How long, in milliseconds, the pointer rests on an item before its submenu opens. */
    readonly hoverDelay: number;
    /** The width, in pixels, from which the menu is a bar; below it the menu is a drawer. */
    readonly barFrom: number;
    /** Null when the submenus are written with the page. */
    readonly submenus: SubmenuAddress | null;
}

const DEFAULTS: MenuConfig = Object.freeze({ hoverDelay: 150, barFrom: 768, submenus: null });

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/** A number of milliseconds or pixels: finite and not negative. */
const amount = (value: unknown, fallback: number): number =>
    typeof value === 'number' && Number.isFinite(value) && value >= 0 ? value : fallback;

const text = (value: unknown): string | null => (typeof value === 'string' && value !== '' ? value : null);

function submenuAddress(value: unknown): SubmenuAddress | null {
    if (!isRecord(value)) {
        return null;
    }
    const url = text(value['url']);
    const key = text(value['key']);
    return url === null || key === null ? null : { url, key };
}

function json(source: string | null | undefined): unknown {
    try {
        return JSON.parse(source ?? '');
    } catch {
        // A config that is not JSON starts the menu with its defaults, as a missing one does.
        return null;
    }
}

export function parseConfig(source: string | null | undefined): MenuConfig {
    const raw = json(source);
    if (!isRecord(raw)) {
        return DEFAULTS;
    }
    return {
        hoverDelay: amount(raw['hoverDelay'], DEFAULTS.hoverDelay),
        barFrom: amount(raw['barFrom'], DEFAULTS.barFrom),
        submenus: submenuAddress(raw['submenus']),
    };
}

export const parseTrigger = (value: string | undefined): Trigger => (value === 'click' ? 'click' : 'hover');

export const parsePhoneBehaviour = (value: string | undefined): PhoneBehaviour =>
    value === 'accordion' ? 'accordion' : 'drill';
