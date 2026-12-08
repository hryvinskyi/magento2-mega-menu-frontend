/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a render of a draft has to say to the screen that shows it, as the messages the two documents exchange.
 *
 * The render and that screen are two documents: neither can call the other, so everything between them is a message
 * posted to the other's window. One shape carries every message, marked as this menu's so that a screen can tell it
 * from anything else posted to it, and each message says one of two things under its own name. The screen reads the
 * same shape and believes nothing else; neither document imports the other, so this shape is changed in both or in
 * neither.
 */

/** The mark every message of a render carries. */
export const PREVIEW_MESSAGE = 'hryvinskyi:mega-menu-preview';

/** What a render says: a part was clicked in it, or it is showing the submenu of a part. */
export type PreviewSaying = 'partClicked' | 'submenuShown';

export interface PreviewMessage {
    /** Marks the message as one of a render of a draft, and of nothing else. */
    readonly mega: typeof PREVIEW_MESSAGE;
    readonly says: PreviewSaying;
    /** The part the message is about; null when the menu shows no submenu at all. */
    readonly part: string | null;
}

/** A person clicked a part of the menu. */
export const partClicked = (part: string): PreviewMessage =>
    ({ mega: PREVIEW_MESSAGE, says: 'partClicked', part });

/** The menu is showing the submenu of a part, or none at all. */
export const submenuShown = (part: string | null): PreviewMessage =>
    ({ mega: PREVIEW_MESSAGE, says: 'submenuShown', part });
