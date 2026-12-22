/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How often a visitor opened the submenus of the bar on one page, and how often an opening led to a click inside the
 * submenu. What was told is forgotten, so a page that is left and shown again tells only what is new.
 */

/** One opening of a bar item's submenu. */
export interface Opening {
    /** The key of the bar's item. */
    readonly top: string;
    /** The version of the submenus the page shows. */
    readonly panel: string;
    /** Whether the menu was the drawer of a narrow screen. */
    readonly phone: boolean;
}

/** How often a submenu was opened, and how many of its openings were followed by a click inside it. */
export type Count = readonly [opens: number, followed: number];

/** What was counted on one kind of screen, by the key of the bar's item. */
export interface OpeningTally extends Omit<Opening, 'top'> {
    readonly openings: Readonly<Record<string, Count>>;
}

export interface OpeningCounter {
    opened(opening: Opening): void;
    /** A link inside the submenu of this item was used; only the first one after an opening counts. */
    followed(top: string): void;
    /** What was counted since it was last taken; a click may still follow an opening that was taken. */
    take(): readonly OpeningTally[];
    /** Forget the openings, those that a click could still follow among them. */
    drop(): void;
}

/** The menu a message speaks of, as the page names it. */
export interface CountedMenu {
    readonly menu: number;
    readonly store: number;
    readonly bar: string;
}

export type OpeningMessage = CountedMenu & OpeningTally;

/** The longest message the shop accepts. Keys and hashes are plain ASCII, so a character is a byte. */
const LONGEST_MESSAGE = 4096;

interface Screen extends Omit<Opening, 'top'> {
    readonly counts: Map<string, Count>;
}

export function openingCounter(): OpeningCounter {
    let screens = new Map<string, Screen>();
    const unfollowed = new Map<string, Opening>();

    function add({ top, panel, phone }: Opening, [opens, followed]: Count): void {
        const name = `${panel} ${phone}`;
        const screen = screens.get(name) ?? { panel, phone, counts: new Map<string, Count>() };
        const [openedBefore, followedBefore] = screen.counts.get(top) ?? [0, 0];
        screen.counts.set(top, [openedBefore + opens, followedBefore + followed]);
        screens.set(name, screen);
    }

    return {
        opened(opening) {
            unfollowed.set(opening.top, opening);
            add(opening, [1, 0]);
        },
        followed(top) {
            const opening = unfollowed.get(top);
            if (opening !== undefined) {
                unfollowed.delete(top);
                add(opening, [0, 1]);
            }
        },
        take() {
            const taken = [...screens.values()];
            screens = new Map();
            return taken.map(({ panel, phone, counts }) => ({ panel, phone, openings: Object.fromEntries(counts) }));
        },
        drop() {
            screens = new Map();
            unfollowed.clear();
        },
    };
}

/** The message that tells a tally; the items that came last are left out of one that would be too long. */
export function openingMessage(page: CountedMenu, { panel, phone, openings }: OpeningTally): OpeningMessage {
    const items = Object.entries(openings);
    const holding = (count: number): OpeningMessage =>
        ({ ...page, panel, phone, openings: Object.fromEntries(items.slice(0, count)) });
    let count = items.length;
    while (count > 0 && JSON.stringify(holding(count)).length > LONGEST_MESSAGE) {
        count -= 1;
    }
    return holding(count);
}
