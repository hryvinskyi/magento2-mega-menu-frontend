/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The tabs of a tabbed submenu while the menu is a bar: pointing at a tab or focusing it shows its panel, an arrow
 * key moves to the next tab with the focus, and every other key stays the browser's, so Enter follows the tab's
 * link. In the drawer the tabs are a plain list of links and none of this happens.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu } from '../../test/menu-fakes.ts';

const TABS = ['tab-satchels', 'tab-totes', 'tab-weekenders'];

describe('the tabs of a submenu', () => {
    it('select the tab pointed at or focused, leaving the focus where it is', () => {
        const menu = fakeMenu();

        assert.equal(menu.intents.tab(TABS, 1, null), true);

        assert.deepEqual(menu.view.selectedTabs, [{ tab: 'tab-totes', focus: false }]);
    });

    it('select the tab an arrow key leads to and move the focus onto it', () => {
        const menu = fakeMenu();

        assert.equal(menu.intents.tab(TABS, 0, 'ArrowRight'), true);

        assert.deepEqual(menu.view.selectedTabs, [{ tab: 'tab-totes', focus: true }]);
    });

    it('leave Enter to the browser, so the tab is followed as a link', () => {
        const menu = fakeMenu();

        assert.equal(menu.intents.tab(TABS, 0, 'Enter'), false);

        assert.deepEqual(menu.view.selectedTabs, []);
    });

    it('select nothing in the drawer, whether pointed at, focused or keyed', () => {
        const menu = fakeMenu({}, { isBar: false });

        assert.equal(menu.intents.tab(TABS, 1, null), false);
        assert.equal(menu.intents.tab(TABS, 0, 'ArrowRight'), false);

        assert.deepEqual(menu.view.selectedTabs, []);
    });
});
