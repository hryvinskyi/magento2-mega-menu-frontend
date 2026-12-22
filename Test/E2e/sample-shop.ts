import { randomUUID } from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { freeing, givingBack, headersIn, shopHeaders } from './shop-headers';
import type { ShopHeaders } from './shop-headers';
import { CLEAN_CACHES, READ_SETTINGS_AGAIN, php, runInShop, shellWord } from './shop-shell';

/** The identifier of the sample menu that slides a submenu to a screen of its own on a phone. */
export const SAMPLE_MENU = 'browser-sample';

/** The identifier of the same menu, but unfolding a submenu in place on a phone. */
export const SAMPLE_MENU_IN_PLACE = 'browser-sample-in-place';

/** The customer group the sample menu's "Trade prices" item is shown to (Wholesale in the sample data). */
export const TRADE_GROUP_ID = 2;

/** The settings a test of the storefront menu changes, by their configuration paths. */
export const SETTING = {
    enabled: 'hryvinskyi_mega_menu/general/enabled',
    openAndCloseWith: 'hryvinskyi_mega_menu/general/adapter',
    pictures: 'hryvinskyi_mega_menu/loading/images',
    submenus: 'hryvinskyi_mega_menu/loading/submenus',
} as const;

export type SettingPath = (typeof SETTING)[keyof typeof SETTING];

/** A customer the tests made, who can sign in. */
export interface SampleCustomer {
    readonly email: string;
    readonly password: string;
}

/** What a run changed in the shop, kept on disk so a run that died is undone by the next one. */
interface Changes {
    pid: number;
    /** The value each changed setting had before, `null` where the shop held none of its own. */
    settings: Record<string, string | null>;
    customers: string[];
    /** The menus the shop's headers showed before the run, which it gives back. */
    headers: ShopHeaders;
}

const CHANGES_FILE = path.join(os.tmpdir(), 'magento-mega-menu-browser-sample.json');
const SETTING_PATH = /^[a-z0-9_]+\/[a-z0-9_]+\/[a-z0-9_]+$/;
const SETTING_VALUE = /^[A-Za-z0-9_-]*$/;
const EMAIL = /^[a-z0-9.-]+@example\.com$/;
const LOCK_WAIT_MS = 600_000;

const sleep = (ms: number): Promise<void> => new Promise(resolve => setTimeout(resolve, ms));

function isAlive(pid: number): boolean {
    try {
        process.kill(pid, 0);

        return true;
    } catch {
        return false;
    }
}

function readChanges(): Changes | null {
    let text: string;

    try {
        text = fs.readFileSync(CHANGES_FILE, 'utf8');
    } catch {
        return null;
    }
    const parsed: unknown = JSON.parse(text);

    if (typeof parsed !== 'object' || parsed === null || !('pid' in parsed) || typeof parsed.pid !== 'number') {
        throw new Error(`${CHANGES_FILE} does not hold what a run of the menu's browser tests writes; remove it.`);
    }
    const settings: Record<string, string | null> = {};
    const customers: string[] = [];

    if ('settings' in parsed && typeof parsed.settings === 'object' && parsed.settings !== null) {
        for (const [name, value] of Object.entries(parsed.settings)) {
            if (SETTING_PATH.test(name) && (value === null || (typeof value === 'string' && SETTING_VALUE.test(value)))) {
                settings[name] = value;
            }
        }
    }
    if ('customers' in parsed && Array.isArray(parsed.customers)) {
        for (const email of parsed.customers) {
            if (typeof email === 'string' && EMAIL.test(email)) {
                customers.push(email);
            }
        }
    }

    return { pid: parsed.pid, settings, customers, headers: headersIn('headers' in parsed ? parsed.headers : undefined) };
}

/**
 * The shop as the storefront menu's browser tests use it: the sample menu imported from the export file beside this
 * module, placed in the default store view's header and published, and every setting and customer a test changes or
 * makes. One run at a time holds it — a lock file on this machine, released when the tests of a file are done — and
 * whatever a run changed is undone when it lets go, or by the next run when it died holding it.
 */
export class SampleShop {
    private readonly magentoRoot: string;
    private readonly fixtures: string;
    private changes: Changes | null = null;

    /**
     * @param magentoRoot The directory of the installation, which holds `app/etc`
     * @param fixtures The directory that holds the sample menu's export file and its banner picture
     */
    constructor(magentoRoot: string, fixtures: string) {
        this.magentoRoot = magentoRoot;
        this.fixtures = fixtures;
    }

    /** Waits until no other run holds the shop, then puts the sample menu in place of the menus the headers show. */
    async open(): Promise<void> {
        await this.lock();
        await this.removeSample();
        const changes = this.held();

        changes.headers = await shopHeaders(this.magentoRoot);
        this.save();
        await runInShop(this.magentoRoot, freeing(changes.headers));
        await this.seed();
    }

    /** Undoes every change of this run and lets the next run in. */
    async close(): Promise<void> {
        const changes = this.changes;

        if (changes === null) {
            return;
        }
        try {
            await this.undo(changes);
        } finally {
            this.changes = null;
            fs.rmSync(CHANGES_FILE, { force: true });
        }
    }

    /** Gives a setting a value for the default scope, remembering the one it had. */
    async setSetting(name: SettingPath, value: string): Promise<void> {
        const changes = this.held();

        if (!SETTING_VALUE.test(value)) {
            throw new Error(`Not a value a test gives a setting: ${value}`);
        }
        if (!(name in changes.settings)) {
            changes.settings[name] = await this.storedValue(name);
            this.save();
        }
        await runInShop(this.magentoRoot, [
            `bin/magento config:set ${shellWord(name)} ${shellWord(value)} < /dev/null > /dev/null`,
            php(READ_SETTINGS_AGAIN),
            CLEAN_CACHES,
        ].join('\n'));
    }

    /** Gives a setting back the value it had before this run changed it. */
    async restoreSetting(name: SettingPath): Promise<void> {
        const changes = this.held();

        if (!(name in changes.settings)) {
            return;
        }
        await runInShop(this.magentoRoot, `${this.restoring({ [name]: changes.settings[name] ?? null })}\n${CLEAN_CACHES}`);
        delete changes.settings[name];
        this.save();
    }

    /** Puts one of the two sample menus in the default store view's header in place of the other. */
    async placeInHeader(identifier: typeof SAMPLE_MENU | typeof SAMPLE_MENU_IN_PLACE): Promise<void> {
        this.held();
        await runInShop(this.magentoRoot, [
            `bin/magento hryvinskyi:mega-menu:place ${shellWord(identifier)} --store=default < /dev/null > /dev/null`,
            CLEAN_CACHES,
        ].join('\n'));
    }

    /** Makes a customer of the default website in a customer group, who signs in with the password answered. */
    async makeCustomer(groupId: number): Promise<SampleCustomer> {
        const changes = this.held();
        const email = `mega-menu-browser-${randomUUID().slice(0, 8)}@example.com`;
        const password = `Mm-${randomUUID()}-9a`;

        changes.customers.push(email);
        this.save();
        await runInShop(this.magentoRoot, php([
            '$store = $objects->get(\\Magento\\Store\\Model\\StoreManagerInterface::class)->getDefaultStoreView();',
            '$customer = $objects->get(\\Magento\\Customer\\Api\\Data\\CustomerInterfaceFactory::class)->create();',
            `$customer->setEmail(${JSON.stringify(email)})->setFirstname('Menu')->setLastname('Visitor')`,
            `    ->setGroupId(${String(Math.trunc(groupId))})->setWebsiteId((int)$store->getWebsiteId())->setStoreId((int)$store->getId());`,
            '$hash = $objects->get(\\Magento\\Framework\\Encryption\\EncryptorInterface::class)',
            `    ->getHash(${JSON.stringify(password)}, true);`,
            '$objects->get(\\Magento\\Customer\\Api\\CustomerRepositoryInterface::class)->save($customer, $hash);',
        ].join('\n')));

        return { email, password };
    }

    private held(): Changes {
        if (this.changes === null) {
            throw new Error('The sample shop is not open: a file of tests opens it before its first test.');
        }

        return this.changes;
    }

    private save(): void {
        fs.writeFileSync(CHANGES_FILE, JSON.stringify(this.held()));
    }

    private async lock(): Promise<void> {
        const until = Date.now() + LOCK_WAIT_MS;
        const mine: Changes = { pid: process.pid, settings: {}, customers: [], headers: {} };

        for (;;) {
            try {
                fs.writeFileSync(CHANGES_FILE, JSON.stringify(mine), { flag: 'wx' });
                this.changes = mine;

                return;
            } catch (error) {
                if (!(error instanceof Error && 'code' in error && error.code === 'EEXIST')) {
                    throw error;
                }
            }
            const other = readChanges();

            if (other !== null && !isAlive(other.pid)) {
                // A run that died holding the shop: undo what it recorded, then take its place.
                await this.undo(other);
                fs.rmSync(CHANGES_FILE, { force: true });
                continue;
            }
            if (Date.now() > until) {
                throw new Error(`Another run (process ${String(other?.pid)}) has held the sample shop for ten minutes.`);
            }
            await sleep(1_000);
        }
    }

    private async undo(changes: Changes): Promise<void> {
        const removals = changes.customers.map(email => [
            `try { $repository->deleteById((int)$repository->get(${JSON.stringify(email)}, $websiteId)->getId()); }`,
            'catch (\\Magento\\Framework\\Exception\\NoSuchEntityException $gone) { }',
        ].join(' '));

        await runInShop(this.magentoRoot, [
            this.restoring(changes.settings),
            removals.length === 0 ? '' : php([
                '$objects->get(\\Magento\\Framework\\Registry::class)->register(\'isSecureArea\', true);',
                '$repository = $objects->get(\\Magento\\Customer\\Api\\CustomerRepositoryInterface::class);',
                '$websiteId = (int)$objects->get(\\Magento\\Store\\Model\\StoreManagerInterface::class)',
                '    ->getDefaultStoreView()->getWebsiteId();',
                ...removals,
            ].join('\n')),
        ].join('\n'));
        await this.removeSample();
        await runInShop(this.magentoRoot, [givingBack(changes.headers), CLEAN_CACHES].join('\n'));
    }

    /** The script that gives each setting the value it had: its own value again, or none of its own. */
    private restoring(settings: Readonly<Record<string, string | null>>): string {
        const lines = Object.entries(settings).map(([name, value]) => (value === null
            ? `$writer->delete(${JSON.stringify(name)});`
            : `$writer->save(${JSON.stringify(name)}, ${JSON.stringify(value)});`));

        return lines.length === 0 ? '' : php([
            '$writer = $objects->get(\\Magento\\Framework\\App\\Config\\Storage\\WriterInterface::class);',
            ...lines,
            READ_SETTINGS_AGAIN,
        ].join('\n'));
    }

    private async storedValue(name: SettingPath): Promise<string | null> {
        const printed = await runInShop(this.magentoRoot, php([
            '$connection = $objects->get(\\Magento\\Framework\\App\\ResourceConnection::class)->getConnection();',
            '$select = $connection->select()->from($connection->getTableName(\'core_config_data\'), [\'value\'])',
            `    ->where('path = ?', ${JSON.stringify(name)})->where('scope = ?', 'default')->where('scope_id = ?', 0);`,
            '$value = $connection->fetchOne($select);',
            'echo json_encode([\'value\' => $value === false ? null : $value]);',
        ].join('\n')));
        const parsed: unknown = JSON.parse(printed.trim());

        if (typeof parsed !== 'object' || parsed === null || !('value' in parsed)) {
            throw new Error(`The shop answered no stored value for ${name}: ${printed}`);
        }
        const value = parsed.value;

        if (value !== null && !(typeof value === 'string' && SETTING_VALUE.test(value))) {
            throw new Error(`${name} holds a value a test cannot give back: ${String(value)}`);
        }

        return value;
    }

    /** Imports both sample menus, publishes them and places the one that slides in the header. */
    private async seed(): Promise<void> {
        const menu = fs.readFileSync(path.join(this.fixtures, 'sample-menu.json'), 'utf8');
        const banner = fs.readFileSync(path.join(this.fixtures, 'banner.png')).toString('base64');
        const printed = await runInShop(this.magentoRoot, [
            'files=$(mktemp -d)',
            "cat > \"$files/sample-menu.json\" <<'MEGA_MENU_SAMPLE'",
            menu.trimEnd(),
            'MEGA_MENU_SAMPLE',
            "base64 -d > \"$files/banner.png\" <<'MEGA_MENU_BANNER'",
            banner,
            'MEGA_MENU_BANNER',
            'if [ ! -d pub/media/mega_menu ]; then mkdir -p pub/media/mega_menu; touch pub/media/mega_menu/.browser-sample; fi',
            'mkdir -p pub/media/mega_menu/browser-sample',
            // Every copy the shop makes of a picture while the sample is in place is newer than this mark.
            'touch pub/media/mega_menu/browser-sample/.placed',
            'cp "$files/banner.png" pub/media/mega_menu/browser-sample/banner.png',
            'bin/magento hryvinskyi:mega-menu:import "$files/sample-menu.json" < /dev/null',
            `bin/magento hryvinskyi:mega-menu:publish ${SAMPLE_MENU} < /dev/null > /dev/null`,
            `bin/magento hryvinskyi:mega-menu:publish ${SAMPLE_MENU_IN_PLACE} < /dev/null > /dev/null`,
            `bin/magento hryvinskyi:mega-menu:place ${SAMPLE_MENU} --store=default < /dev/null > /dev/null`,
            CLEAN_CACHES,
            'rm -rf "$files"',
        ].join('\n'));

        if (!printed.includes(`(${SAMPLE_MENU})`) || !printed.includes(`(${SAMPLE_MENU_IN_PLACE})`)) {
            throw new Error(`The sample menus did not arrive under their own identifiers: ${printed}`);
        }
    }

    /**
     * Deletes both sample menus, their picture and every copy of a menu picture the shop made while they were in
     * place, and every page and block that printed them. A media folder of menus that did not exist before the sample
     * goes as a whole.
     */
    private async removeSample(): Promise<void> {
        await runInShop(this.magentoRoot, [
            php([
                '$menus = $objects->get(\\Hryvinskyi\\MegaMenuApi\\Api\\MenuManagementInterface::class);',
                'foreach ($objects->get(\\Hryvinskyi\\MegaMenuApi\\Api\\MenuRepositoryInterface::class)->getList() as $menu) {',
                `    if (in_array($menu->getCode(), [${JSON.stringify(SAMPLE_MENU)}, ${JSON.stringify(SAMPLE_MENU_IN_PLACE)}], true)) {`,
                '        $menus->delete($menu->getId(), \'browser tests\');',
                '    }',
                '}',
                // A changed setting leaves the written menus marked for writing again; the engine's own pass does
                // that and clears the mark, as the shop's scheduler would.
                '$objects->get(\\Hryvinskyi\\MegaMenu\\Cron\\FollowChanges::class)->execute();',
            ].join('\n')),
            [
                'if [ -f pub/media/mega_menu/.browser-sample ]; then rm -rf pub/media/mega_menu;',
                'elif [ -f pub/media/mega_menu/browser-sample/.placed ]; then',
                '  find pub/media/mega_menu/cache -type f -newer pub/media/mega_menu/browser-sample/.placed -delete 2> /dev/null || true;',
                '  rm -rf pub/media/mega_menu/browser-sample;',
                'fi',
            ].join(' '),
            CLEAN_CACHES,
        ].join('\n'));
    }
}
