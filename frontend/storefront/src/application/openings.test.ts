/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The script that started the menu is told when a person opened a submenu: once for each opening, when the submenu
 * is shown and not when it was asked for, and never for what the page itself shows.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu, SUBMENUS } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const BELTS = 'mm-main-menu-p-i_belts';

describe('a submenu opened by a person', () => {
    it('is told each time a control opens it, and closing it and going back to it tell nothing', () => {
        const menu = fakeMenu({ phone: 'drill' }, { isBar: false });

        menu.intents.control(BAGS, []);
        menu.intents.control(BELTS, [BAGS]);
        menu.intents.back(BELTS);
        menu.intents.back(BAGS);
        menu.intents.control(BAGS, []);

        assert.deepEqual(menu.openings, [BAGS, BELTS, BAGS]);
    });

    it('is told once the pointer has rested on its item, and not for moving on inside it', () => {
        const menu = fakeMenu({ hoverDelay: 150 });

        menu.intents.pointerOver([BAGS], true);
        const whileResting = [...menu.openings];
        menu.scheduler.advance(150);
        menu.intents.pointerOver([BAGS], true);
        menu.scheduler.advance(1000);

        assert.deepEqual([whileResting, menu.openings], [[], [BAGS]]);
    });

    it('is told when the menu starts with it hovered or focused', () => {
        const menu = fakeMenu({}, { initiallyOpen: BAGS });

        assert.deepEqual(menu.openings, [BAGS]);
    });

    it('is told only when its content has arrived, and not at all when the content could not be fetched', async () => {
        const arrives = fakeMenu({ submenus: SUBMENUS });
        const fails = fakeMenu({ submenus: SUBMENUS });
        arrives.intents.control(BAGS, []);
        fails.intents.control(BAGS, []);
        const whileWaiting = [...arrives.openings];

        await arrives.source.requests[0]?.answer('<div></div>');
        await fails.source.requests[0]?.fail();

        assert.deepEqual(
            { whileWaiting, arrived: arrives.openings, failed: fails.openings },
            { whileWaiting: [], arrived: [BAGS], failed: [] },
        );
    });

    it('is not told of one the page itself reveals', () => {
        const menu = fakeMenu();

        menu.intents.reveal([BAGS]);
        menu.intents.control(BELTS, [BAGS]);

        assert.deepEqual([menu.view.open, menu.openings], [[BAGS, BELTS], [BELTS]]);
    });
});
