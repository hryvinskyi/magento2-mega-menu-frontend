/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Hovering, on a wide screen with a mouse and a menu that opens on hover: a submenu opens once the pointer has
 * rested on its item, sooner when another one is open already, and closes a little after the pointer left the menu,
 * so a pointer that only crosses the bar opens nothing.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const SHOES = 'mm-main-menu-p-i_shoes';

/** A menu with the submenu of Bags opened by hovering. */
function hoveredOpen(): ReturnType<typeof fakeMenu> {
    const menu = fakeMenu();
    menu.intents.pointerOver(BAGS, true);
    menu.scheduler.advance(150);
    assert.deepEqual(menu.view.open, [BAGS]);
    return menu;
}

describe('hovering over the bar', () => {
    it('opens the submenu of an item the pointer has rested on for the hover delay, and not before', () => {
        const menu = fakeMenu();

        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(149);
        assert.deepEqual(menu.view.open, []);
        menu.scheduler.advance(1);

        assert.deepEqual(menu.view.open, [BAGS]);
    });

    it('opens nothing when the pointer crosses an item onto the bar between items', () => {
        const menu = fakeMenu();

        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(100);
        menu.intents.pointerOver(undefined, true);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, []);
    });

    it('opens nothing when the pointer crosses an item and leaves the menu', () => {
        const menu = fakeMenu();

        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(100);
        menu.intents.pointerLeave(true);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, []);
    });

    it('opens the next submenu 70 ms after the pointer reached its item while another one is open', () => {
        const menu = hoveredOpen();

        menu.intents.pointerOver(SHOES, true);
        menu.scheduler.advance(69);
        assert.deepEqual(menu.view.open, [BAGS]);
        menu.scheduler.advance(1);

        assert.deepEqual(menu.view.open, [SHOES]);
    });

    it('closes the open submenu 70 ms after the pointer reached an item without one', () => {
        const menu = hoveredOpen();

        menu.intents.pointerOver(null, true);
        menu.scheduler.advance(69);
        assert.deepEqual(menu.view.open, [BAGS]);
        menu.scheduler.advance(1);

        assert.deepEqual(menu.view.open, []);
    });

    it('closes the open submenu 320 ms after the pointer left the menu', () => {
        const menu = hoveredOpen();

        menu.intents.pointerLeave(true);
        menu.scheduler.advance(319);
        assert.deepEqual(menu.view.open, [BAGS]);
        menu.scheduler.advance(1);

        assert.deepEqual(menu.view.open, []);
    });

    it('keeps the submenu open when the pointer comes back before it closed', () => {
        const menu = hoveredOpen();

        menu.intents.pointerLeave(true);
        menu.scheduler.advance(200);
        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, [BAGS]);
    });

    it('opens nothing by hovering when submenus open on click', () => {
        const menu = fakeMenu({ trigger: 'click' });

        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, []);
    });

    it('opens nothing by hovering with a touch pointer', () => {
        const menu = fakeMenu();

        menu.intents.pointerOver(BAGS, false);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, []);
    });

    it('opens nothing by hovering while the menu is a drawer', () => {
        const menu = fakeMenu({}, { isBar: false });

        menu.intents.pointerOver(BAGS, true);
        menu.scheduler.advance(1000);

        assert.deepEqual(menu.view.open, []);
    });

    it('takes an item hovered or focused when the menu starts as open at once', () => {
        const menu = fakeMenu({}, { initiallyOpen: BAGS });

        assert.deepEqual(menu.view.open, [BAGS]);
    });
});
