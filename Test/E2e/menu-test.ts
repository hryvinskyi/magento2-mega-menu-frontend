import path from 'node:path';
import { test as base } from '@hryvinskyi/magento2-e2e';
import { MenuPage } from './menu-page';
import { SampleShop } from './sample-shop';
import type { SampleCustomer, SettingPath } from './sample-shop';

/** The settings one test changes, each given back when the test ends, whether it passed or not. */
export interface TestSettings {
    set(name: SettingPath, value: string): Promise<void>;
}

interface MenuFixtures {
    /** The storefront page with the sample menu in its header. */
    menu: MenuPage;
    settings: TestSettings;
    /** Makes a customer of a customer group; the shop forgets the customer when the file's tests are done. */
    customerOf: (groupId: number) => Promise<SampleCustomer>;
}

interface MenuWorkerFixtures {
    sampleShop: SampleShop;
}

/** The package's `test`, with the shop holding the sample menu and the menu's page. */
export const test = base.extend<MenuFixtures, MenuWorkerFixtures>({
    sampleShop: [
        async ({ magentoProject }, use) => {
            if (magentoProject === undefined) {
                throw new Error('The run names no Magento project, so no installation holds the sample menu.');
            }
            await use(new SampleShop(magentoProject.magentoRoot, path.join(__dirname, 'fixtures')));
        },
        { scope: 'worker' },
    ],
    menu: async ({ storefront }, use) => {
        await use(new MenuPage(storefront));
    },
    settings: async ({ sampleShop }, use) => {
        const changed = new Set<SettingPath>();

        await use({
            set: async (name, value) => {
                changed.add(name);
                await sampleShop.setSetting(name, value);
            },
        });
        for (const name of changed) {
            await sampleShop.restoreSetting(name);
        }
    },
    customerOf: async ({ sampleShop }, use) => {
        await use(groupId => sampleShop.makeCustomer(groupId));
    },
});

/**
 * Runs the tests of the calling file one after another on the shop that holds the sample menu: the shop is opened
 * before the first test and given back as it was after the last one. The tests share the shop's settings and its
 * menus, so no two files of them run at the same time, in this run or another one on this machine.
 */
export function onTheSampleShop(): void {
    test.describe.configure({ mode: 'default' });
    test.beforeAll(async ({ sampleShop }) => {
        // Waiting for another file's tests to give the shop back is part of opening it.
        test.setTimeout(660_000);
        await sampleShop.open();
    });
    test.afterAll(async ({ sampleShop }) => {
        test.setTimeout(120_000);
        await sampleShop.close();
    });
}
