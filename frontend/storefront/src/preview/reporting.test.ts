/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the render of a draft tells the screen that shows it, in a browser's document: that it is ready once its menu
 * has started, which parts its visit hid, which part of the menu a person reached for, which submenu the menu is
 * showing, and the one origin every message goes to. What that screen tells it is heard only from that origin and
 * from the window that frames it.
 *
 * The render is a menu to be worked on rather than a shop to be walked, so nothing in it leads anywhere: neither the
 * menu's own links nor the addresses of the shop's header around it. A click that would lead nowhere is left exactly
 * as it was, and the menu's own script goes on seeing every click, so a submenu still opens.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import {
    open,
    partClicked,
    partsHidden,
    ready,
    submenuShown,
    type ToThePreview,
} from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { startReporting, type EditorObeying } from './reporting.ts';

/** The origin of the screen that frames the render, as the signed address of the render names it. */
const EDITOR = 'https://admin.test';

afterEach(async () => {
    if (GlobalRegistrator.isRegistered) {
        await GlobalRegistrator.unregister();
    }
});

/** One message the render posted. */
interface Told {
    readonly message: unknown;
    readonly origin: string;
}

interface Render {
    /** Every message the render posted, in order. */
    readonly told: readonly Told[];
    /** Every message of the screen the render obeyed, in order. */
    readonly obeyed: readonly ToThePreview[];
    /** The screen that frames the render, as the render posts to it and hears it. */
    readonly editor: { postMessage(message: unknown, targetOrigin: string): void };
    /** A message posted to the render's window from `source`, with `origin` as the browser names it. */
    posts(data: unknown, origin: string, source: unknown): void;
    /** The menu's script marks the menu started, or takes the mark back as it stops. */
    starts(started: boolean): Promise<void>;
    /** The class of each element the menu's own script saw a click on. */
    readonly seenByTheMenu: readonly string[];
    /** Clicks what the selector matches; answers whether the browser would still do what the click asks. */
    click(selector: string): boolean;
    /** Sends the form the selector matches, as the browser sends one; answers whether the browser would send it. */
    sends(selector: string): boolean;
    /** The menu's script opens the submenu of a part, or closes it, as it marks one open. */
    opens(part: string, open: boolean): Promise<void>;
}

/** The panel of Bags: a column, a block of links, and an item of that block with a submenu of its own. */
const PANEL = `
    <div class="mm__panel mm__panel--mega" id="p_bags" data-mm-panel>
      <div class="mm__cols">
        <div class="mm__col" data-mm-part="c_left" data-mm-key="k_left">
          <div class="mm__block" data-mm-part="b_links" data-mm-key="k_links">
            <ul class="mm__list">
              <li class="mm__item" data-mm-part="i_totes" data-mm-key="k_totes">
                <a class="mm__link" href="/totes.html">Totes</a>
                <div class="mm__panel" id="p_totes" data-mm-panel></div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>`;

/** An element the page must hold. */
function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found !== null, `the page holds ${selector}`);

    return found;
}

/** Lets everything the browser had queued run. */
const settled = async (): Promise<void> => {
    await new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
};

/** The shop's own header around the draft, with the addresses a page of the shop carries: a logo and a search. */
const HEADER = `
      <header class="shop">
        <a class="shop__logo" href="/">The shop</a>
        <form class="shop__search" action="/search/result/" method="get">
          <input type="search" name="q" value="bags">
          <button type="submit">Search</button>
        </form>
      </header>`;

/**
 * A browser page holding the render of a draft, reporting to the screen whose origin the render names; a render
 * told no origin names none. The parts its visit hid are printed when given, as the server prints them.
 */
function rendered(origin: string = EDITOR, hidden: readonly string[] | null = null): Render {
    GlobalRegistrator.register({ url: 'https://shop.test/mega_menu/preview/index/', width: 1280, height: 800 });
    document.body.innerHTML = `
      ${HEADER}
      <nav class="mm mm--bar" aria-label="Main menu" data-mm="main-menu" data-mm-trigger="hover">
        <ul class="mm__bar">
          <li class="mm__item" data-mm-part="i_bags" data-mm-key="k_bags">
            <a class="mm__link" href="/bags.html">Bags</a>
            <button type="button" class="mm__toggle" aria-expanded="false" aria-controls="p_bags"></button>
            ${PANEL}
          </li>
        </ul>
      </nav>
      ${hidden === null ? '' : `<script type="application/json" data-mm-hidden>${JSON.stringify(hidden)}</script>`}
      ${origin === '' ? '' : `<script data-mm-editor="${origin}"></script>`}`;
    const told: Told[] = [];
    const obeyed: ToThePreview[] = [];
    const seenByTheMenu: string[] = [];
    element('nav').addEventListener('click', (event) => {
        seenByTheMenu.push(event.target instanceof Element ? event.target.className : '');
    });
    const editor = {
        postMessage: (message: unknown, targetOrigin: string): void => void told.push({ message, origin: targetOrigin }),
    };
    const obey = (message: ToThePreview): void => void obeyed.push(message);
    const obeying: EditorObeying = {
        show: obey, cancel: obey, open: obey, outline: obey, mode: obey, phone: obey,
        figures: obey,
    };
    startReporting(document, editor, obeying);

    return {
        told,
        obeyed,
        editor,
        seenByTheMenu,
        posts(data: unknown, origin: string, source: unknown): void {
            const event = new MessageEvent('message', { data, origin });
            // The browser names the window a message was posted from; this one is the screen's, or another's.
            Object.defineProperty(event, 'source', { value: source });
            window.dispatchEvent(event);
        },
        async starts(started: boolean): Promise<void> {
            if (started) {
                element('nav').setAttribute('data-mm-ready', '');
            } else {
                element('nav').removeAttribute('data-mm-ready');
            }
            await settled();
        },
        click: (selector: string): boolean =>
            element(selector).dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true })),
        sends: (selector: string): boolean =>
            element(selector).dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })),
        async opens(part: string, open: boolean): Promise<void> {
            const item = element(`[data-mm-part="${part}"]`);
            if (open) {
                item.setAttribute('data-mm-open', '');
            } else {
                item.removeAttribute('data-mm-open');
            }
            await settled();
        },
    };
}

describe('what the render tells the screen', () => {
    it('names the parts its visit hid, once, to the screen’s origin', () => {
        const preview = rendered(EDITOR, ['i_trade', 'b_sale']);

        assert.deepEqual(preview.told, [{ origin: EDITOR, message: partsHidden(['i_trade', 'b_sale']) }]);
    });

    it('names the part the person reached for: the one the server marked around what they clicked', () => {
        const preview = rendered();

        preview.click('a[href="/totes.html"]');

        assert.deepEqual(preview.told, [{ origin: EDITOR, message: partClicked('i_totes') }]);
    });

    it('says whose submenu the menu is showing, and that it shows none once that one closes', async () => {
        const preview = rendered();

        await preview.opens('i_bags', true);
        await preview.opens('i_bags', false);

        assert.deepEqual(preview.told.map((told) => told.message), [submenuShown('i_bags'), submenuShown(null)]);
    });

    it('says the innermost open submenu, which is the one a person is looking at', async () => {
        const preview = rendered();

        await preview.opens('i_bags', true);
        await preview.opens('i_totes', true);

        assert.deepEqual(preview.told.map((told) => told.message), [submenuShown('i_bags'), submenuShown('i_totes')]);
    });

    it('says it is ready once its menu has started, and only once however often the menu starts again', async () => {
        const preview = rendered();
        assert.deepEqual(preview.told, [], 'a menu not yet started is not ready to be told what to show');

        await preview.starts(true);
        await preview.starts(false);
        await preview.starts(true);

        assert.deepEqual(preview.told, [{ origin: EDITOR, message: ready() }]);
    });

    it('tells nothing and touches nothing when it is told no origin to tell', () => {
        const preview = rendered('', ['i_trade']);

        const done = preview.click('a[href="/totes.html"]');

        assert.deepEqual(preview.told, []);
        assert.equal(done, true, 'the page is left exactly as it was');
    });
});

describe('a click in the render', () => {
    it('does not open the link it is on, and is seen by the menu’s own script all the same', () => {
        const preview = rendered();

        const done = preview.click('a[href="/bags.html"]');

        assert.equal(done, false, 'the browser does not follow the link');
        assert.deepEqual(preview.seenByTheMenu, ['mm__link']);
    });

    it('tells nothing when it is in no part of the menu, and is left to run', () => {
        const preview = rendered();

        const done = preview.click('.mm__bar');

        assert.deepEqual(preview.told, []);
        assert.equal(done, true, 'a click that leads nowhere is left to do what it would do, so a menu or a header '
            + 'that opens on what the browser does with a click still opens');
    });

    it('is none of the render’s business outside the menu, and leads nowhere all the same', () => {
        const preview = rendered();

        const done = preview.click('.shop__logo');

        assert.deepEqual(preview.told, []);
        assert.equal(done, false, 'the frame keeps the render instead of loading the page the logo addresses');
    });

    it('does not send the shop’s search form', () => {
        const preview = rendered();

        const sent = preview.sends('.shop__search');

        assert.equal(sent, false, 'the frame keeps the render instead of loading a page of results');
    });
});

describe('a message posted to the render', () => {
    /**
     * A message the render must not obey, posted from where; the screen then posts one from its own window and origin,
     * which is the one obeyed.
     */
    const refused: readonly (readonly [string, unknown, string, 'editor' | 'another'])[] = [
        ['when posted from another window, though from the screen’s origin', open('i_sale'), EDITOR, 'another'],
        ['when posted from another origin, though from the screen’s window', open('i_sale'), 'https://elsewhere.test', 'editor'],
        ['when the protocol cannot read it', { ...open('i_sale'), partId: 7 }, EDITOR, 'editor'],
    ];

    for (const [what, data, origin, from] of refused) {
        it(`is not obeyed ${what}, while the screen that frames the render is`, () => {
            const preview = rendered();

            preview.posts(data, origin, from === 'editor' ? preview.editor : { name: 'another window' });
            preview.posts(open('i_bags'), EDITOR, preview.editor);

            assert.deepEqual(preview.obeyed, [open('i_bags')]);
        });
    }
});
