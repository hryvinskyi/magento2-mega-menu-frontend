# Mega menu storefront for Magento

The storefront half of the mega menu. It takes the theme's top menu out of the header of a store view whose header shows a published menu, prints that menu in its place, and prints a menu placed by hand wherever a widget or a layout block names it. It prints the menu as accessible HTML, styles it for themes built on the platform's own front-end library, and starts a small script that opens and closes it. Submenus can come with the page or arrive in one cached request when a visitor first heads for the menu. It adds no menu and no admin page: `hryvinskyi/magento2-mega-menu` holds the menus, and an admin module is where they are created and edited. It also draws a menu's saved draft at a signed address, so that the admin's editor can frame the storefront's own render of it.

## What the customer sees

- **The bar.** Each item of the menu is a link and, when it opens a submenu, a button named **Show ‹title› submenu** (**Hide ‹title› submenu** while it is open) that carries `aria-expanded` and names the panel it controls. No element has a menu role. A link to the page being viewed carries `aria-current="page"`. A link that leads outside the shop is marked as external (`rel="external noopener"`).
- **Dropdowns, panels and tabs.** An item opens a dropdown, a panel of columns on a twelve-column grid (columns and blocks can be hidden or narrowed at a breakpoint), or tabs: one tab for each subcategory, each with its product count, and one panel for each tab, the first one open. A panel holds blocks: a category group, links, filter links, products, a banner and a CMS block.
- **Opening.** On a wide screen a submenu opens when the pointer rests on its item for the delay set in **Hover Opens After** (150 ms by default), and the next one opens after 70 ms while another is open. It closes 320 ms after the pointer leaves the menu. Enter or Space on the button opens it, Escape closes it and returns the focus to the button, and a click outside closes it. A menu whose Design sets it to open on click uses the item's title as the button and puts the link to the category first inside the panel as **All ‹title›**. Visitors who ask their device for less motion get no animation.
- **Narrow screens.** Below the width at which the menu becomes a bar the menu is a list in a drawer. It either slides to a screen of its own for each submenu, with a way back and a first link **All ‹title›**, or unfolds in place. A tabbed submenu is a plain list of links to the subcategories, each with its count.
- **Pictures.** With **Pictures in a Panel** set to **Load when the panel first opens**, no picture of a panel is requested until its panel opens.
- **Product pages.** On a theme of the standard family (see below) the breadcrumbs of a product page reached from a category the menu links to show Home, the categories of the menu that lead to that category, and the product. When the menu does not link to that category they show Home and the product.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.x with a theme built on the platform's own front-end library (its admin label is **Luma-based**). The family is built and tested on 2.4.9. A theme that is not built on that library needs a package of its own that registers its theme family and its script adapter (see *Extension points*): without one, the family of every other theme claims the store view and the script is never started.
- PHP 8.1 to 8.5.
- `hryvinskyi/magento2-mega-menu` and `hryvinskyi/magento2-mega-menu-api`, each `^1.0`, and `hryvinskyi/magento2-theme-assets` `^1.0.1`.
- The platform's Catalog, Catalog Inventory, CMS, Customer, Store, Theme and Widget modules.
- The platform's cron, every minute: the engine writes the menus again after a change from cron.

## Installation

Run from the Magento root. `hryvinskyi/magento2-mega-menu-pack` installs this package with the rest of the mega menu.

```bash
composer require hryvinskyi/magento2-mega-menu-frontend
bin/magento module:enable Hryvinskyi_MegaMenuApi Hryvinskyi_MegaMenu Hryvinskyi_ThemeAssets Hryvinskyi_MegaMenuFrontend
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

The command names this package's module and the three modules this package declares itself (`composer.json` and `etc/module.xml`). Composer installs those packages and everything they require in turn, and `setup:upgrade` enables every module the installation does not list yet. Magento refuses to enable a module while one it requires is disabled, and says which one: add that module to the command and run it again.

Verify: with a menu published in the header of a store view (`bin/magento hryvinskyi:mega-menu:publish <identifier>`), open a page of that store view. The theme's own top menu is gone and `nav.mm[data-mm="<identifier>"]` stands in the header. With no menu in that header, or with the module switched off for it, the theme's own menu prints as before.

## What this release does not have

- **No versions page, no scheduled publish from the admin, no overview and no checks, no click totals, no suggestions.** A menu is created and edited in the admin and published, placed and imported from the console; the engine's README says how.
- **A banner's picture is a file in the shop's media folder.** It does not travel in an export file; copy it to the other shop by hand.

## Configuration

The package has no settings of its own. These settings of the engine (**Stores** > **Settings** > **Configuration** > **Hryvinskyi Extensions** > **Mega Menu**) decide what it prints. The engine's README has the whole table.

| Setting | Path | Effect here |
|---|---|---|
| **Enabled** | `hryvinskyi_mega_menu/general/enabled` | **No** puts the theme's own menu back in the scope and prints nothing for a menu placed by hand. |
| **Open and Close With** | `hryvinskyi_mega_menu/general/adapter` | `auto` takes the default script adapter of the store view's theme family. |
| **Pictures in a Panel** | `hryvinskyi_mega_menu/loading/images` | `open` or `page`. |
| **Submenus** | `hryvinskyi_mega_menu/loading/submenus` | `page` or `needed`. See *Loading submenus*. |
| **Hover Opens After** | `hryvinskyi_mega_menu/loading/hover_delay` | Milliseconds, 0 to 1000, printed into the menu's configuration for the script. |

`bin/magento config:set` cleans no cached page. After it, flush the page cache (`bin/magento cache:clean full_page`). A setting saved in the admin cleans the pages of its scope.

## Placing a menu

**In the header.** A menu placed in the header of a store view (`bin/magento hryvinskyi:mega-menu:place <identifier> --store=<store view code>`, or the store views ticked when it was created) takes the place of the theme's menu on its first publish. The observer `Observer\PlaceHeaderMenu` adds the layout handle `hryvinskyi_mega_menu_header` on every page of a store view whose header has a live menu and where the module is on. The handle removes the block `catalog.topnav` from the layout, so the theme's category tree is never loaded, and puts `Hryvinskyi\MegaMenuFrontend\Block\Menu` first in the block `store.menu`. Every page also carries the store view's header cache tag, with or without a menu (`Block\HeaderTag`, which prints nothing).

**By hand.** A menu placed with `--manual`, or created as **Where I put it**, is printed where a block or a widget names its identifier. The theme's own menu stays where it is. The data is `menu_code`.

A layout block, in a layout file of your theme or module:

```xml
<referenceContainer name="footer">
    <block class="Hryvinskyi\MegaMenuFrontend\Block\Menu" name="service.links">
        <arguments>
            <argument name="menu_code" xsi:type="string">service-links</argument>
        </arguments>
    </block>
</referenceContainer>
```

A widget, in a CMS page or block, or in **Content** > **Elements** > **Widgets** (**Mega Menu**, parameter **Menu**):

```
{{widget type="Hryvinskyi\MegaMenuFrontend\Block\Menu" menu_code="service-links"}}
```

Both print the menu named by `menu_code`, and only when it is live and the module is on in the store view; otherwise they print nothing. The menu's element ids carry the block's name, so one menu can be printed twice on a page (`--<block name>`, with characters outside `A-Za-z0-9_-` turned into `-`).

## The markup

`menu.phtml` prints, for a menu `main-menu` on a theme of the standard family, this `nav`. Right before it comes the critical style (`<style>`), and right after it the link to the full stylesheet when this print links it itself, and what starts the script adapter.

```html
<nav class="mm mm--align-center mm--caps mm--bar-m" aria-label="Main menu" data-mm="main-menu"
     data-mm-trigger="hover" data-mm-mobile="drill" data-mm-anim="fade">
  <script type="application/json" data-mm-config>{"hoverDelay":150,"barFrom":768,"submenus":null}</script>
  <ul class="mm__bar" id="mm-main-menu-bar">
    <li class="mm__item" data-mm-part="i_women" data-mm-key="i_women">
      <a class="mm__link" href="…" data-mm-target="c2">Women</a>
      <button type="button" class="mm__toggle" aria-expanded="false" aria-controls="mm-main-menu-p-i_women">
        <span class="mm__sr" data-mm-show="Show Women submenu" data-mm-hide="Hide Women submenu">Show Women submenu</span>
      </button>
      <div class="mm__panel mm__panel--mega" id="mm-main-menu-p-i_women" data-mm-panel>…</div>
    </li>
  </ul>
</nav>
```

- Everything a person typed (a title, a badge, a heading) is escaped; it is text, never markup. The one value printed as it is, is a CMS block's content: it is HTML by design, the shop has already put it through the CMS filter that resolves its directives and widgets, and only someone allowed to edit CMS blocks can put anything in it.
- Each item of the bar, each column and each block carries `data-mm-part`, the identifier of the part of the tree it was written from (the entries a category group yields share the group's), and `data-mm-key`, the key that is unique to it in the written menu. The render of a draft reads `data-mm-part` to tell the editor what was clicked.
- A link names what it leads to in `data-mm-target` (`c<category id>` or `p<CMS page identifier>`), so the link to the page being viewed can be marked in a copy printed once for every page.
- The classes are, for the shape of the menu: `mm` (with `mm--align-left` or `mm--align-center`, and `mm--caps`), `mm__bar`, `mm__item` (`--hl` for a highlighted item), `mm__link` (`--toggle` when the item's title is its own control, `--ext` for a link that leads outside the shop), `mm__toggle`, `mm__sr`, `mm__panel` (`--drop`, `--mega`, `--full`, `--tabs`), `mm__head`, `mm__list`, `mm__cols`, `mm__col`, `mm__tabs`, `mm__tabitem`, `mm__tab`, `mm__tabpanel`, `mm__count`, `mm__badge`, `mm__all` (`--self`), `mm__back`, `mm__more`, and `mm__burger` for the menu's own button, printed only for a theme family whose presentation brings no drawer of its own; and inside a block: `mm__block` (`--cats`, `--links`, `--banner`, `--cms`, `--filter`, `--products`), `mm__heading`, `mm__title`, `mm__links`, `mm__tiles`, `mm__swatch`, `mm__banner`, `mm__kicker`, `mm__cta`, `mm__cms`, `mm__products`, `mm__product`, `mm__card`, `mm__name`, `mm__price`. A column carries `mm-w-<n>` and `mm-w-<breakpoint>-<n>`, and a column, a block or an item carries `mm-hide-<breakpoint>`, named with the breakpoints of the store view's theme family. `mm--bar-<breakpoint>` on the `nav` names the breakpoint the bar starts at.
- Every closed panel is `display: none`, so a picture marked for lazy loading is not requested until its panel opens and an opening moves nothing on the page.
- A picture is `<img src srcset="… 2x" width height alt loading="lazy" decoding="async">`; `loading="lazy"` follows **Pictures in a Panel**.
- A product's price is printed by the platform's own price renderer, so it agrees with the rest of the shop. The product card's picture is the image id `hryvinskyi_mega_menu_product` (`etc/view.xml`, 240 × 300 of `small_image`), which a theme changes as it changes any product image.
- A theme that overrides `menu.phtml` reads two things from the menu's block: `getNav()` (`ViewModel\MenuNav`), the `nav` itself — its classes, name, Design attributes, the script's config, the styles and what starts the script — and `getEntries()` (`ViewModel\MenuEntries`), which prints one entry of the bar with everything inside it. The block that answers the submenus asked for apart offers `getEntries()` alone, and `submenus.phtml` prints each entry's panel content with it. Each of them is null when there is nothing to print, and the template returns.

## Loading submenus

**With the page** (the default). Every link of every submenu is in the page's HTML. The first opening is instant and every page is heavier.

**When first needed.** The page holds the bar. The panels are printed empty (`data-mm-panel data-mm-empty`), and the menu's configuration names the address the submenus are asked from. The submenus arrive in one cached answer when the pointer first enters the bar, or the focus enters it, or the menu button is pressed, or the page has been idle after it loaded.

- **The links of a submenu are not in the page's HTML.** A visitor whose browser runs no script, and a search engine that runs none, get the links of the bar only. This is the price of the lighter page.
- **The address** is `mega_menu/submenus/index/` (`?menu=<identifier>`, plus `print=<name>` for a menu placed by hand and `type`, `category` and `cms` for a menu whose display rules ask about the page), and `sig`, the signature of exactly those values. It answers GET only, with `X-Robots-Tag: noindex`; an unknown menu, a menu not written for the store view and a store view with the module off get a bare 404 that is not cached. Any other method never reaches the action: the platform refuses it and forwards to `noroute`, so the visitor gets the storefront's own themed "not found" page. Asking for it writes no menu and cleans no page. A parameter the address does not know is not read and changes nothing in the answer.
- **Only an address a page of the shop wrote is answered.** The page signs the menu, the print and the page facts with the shop's encryption key (`EncryptorInterface::hash()`), and the answer checks the signature before it looks for a menu: an address whose values were changed afterwards, or whose signature is missing, is the same bare 404 as an unknown menu, and costs one hash. Without that, anyone could ask for an endless number of addresses that each differ only in the print name or the category id, and each would get a render of its own and a copy of its own in the block cache. The signature covers the five facts the address knows and nothing else, so an address that carries an extra, unknown parameter still verifies: the answer ignores the parameter, but the page cache, whose identifier holds the whole query, keeps a copy of its own for it. The signature protects the render and the block cache, not the page cache.
- **After the shop's encryption key is changed** (`bin/magento encryption:key:change`), the addresses on pages that were printed before it no longer verify. Flush the page cache and the block cache (`bin/magento cache:flush`) after changing the key. Until the pages are printed again, a visitor who heads for the menu finds its panels staying empty: every item's own link still leads to its page, and nothing else on the page is affected.
- **The browser keeps the answer for five minutes** (in the tab's session storage), so a change inside a submenu can take that long to reach a visitor who already opened the menu. After five minutes, or for another customer group, the submenus are asked for again.
- **Which way is used.** A menu whose Design names its own way uses it whatever the setting says. Otherwise the setting decides. A menu with no submenu in its bar, and a store view whose script adapter starts no script (**None**), always get the submenus with the page.

## The render of a draft

The admin's editor frames the storefront's own render of a menu's saved draft, so that the preview is drawn with the store view's styles and script and not copied into the admin. This package owns the route and writes the address; `hryvinskyi/magento2-mega-menu-api` publishes the contract (`Api\Preview\PreviewAddressInterface::urlOf($menuId, $storeId, $editorOrigin)`), which `Model\Render\PreviewAddress` implements, so the admin depends on the contract and never on this package.

| Query member | Holds |
|---|---|
| `menu` | The menu's row id. |
| `store` | The store view's id. |
| `origin` | The origin of the page that frames the render: scheme, host and, where it is not the scheme's own, the port. |
| `until` | The instant after which the address is not answered, in seconds since the epoch. |
| `sig` | The signature of the four facts above. |

- **The route** is `mega_menu/preview/index` (GET, frontName `mega_menu`), under the layout handle `mega_menu_preview_index` on the `empty` layout. The address also names the store view the way the platform switches store views, so the request resolves to it and the render follows it in the catalogue's names and addresses, the theme family and the script adapter.
- **The signature is the whole permission.** It is an HMAC-SHA256 made with the installation's encryption key by `EncryptorInterface::hash()` over the four facts, compared with `hash_equals()` before anything is read. An address this installation did not sign, one whose `until` has passed, one signed for another store view and one with a malformed fact are answered with the bare 404 and no hint of which fact was wrong. An address lives 43,200 seconds (the `lifetime` argument of `PreviewAddress` in `etc/di.xml`). After `bin/magento encryption:key:change` every address written before it stops verifying, and the editor writes new ones each time its page opens.
- **What is answered.** The menu of the draft printed by the template that prints a published menu, and nothing else around it. It is read through `DraftMenuInterface` for the plainest visit there is: no page facts and the store view's default customer group, so a rule on the customer group or the date is judged for that visit, and a rule on a fact about the page is passed over and the part is shown. Nothing is stored, no stale mark is set and no cached page is thrown away. A store view where the module is switched off answers 200 with one sentence, *The mega menu is switched off in this store view.*, marked `data-mm-preview="off"`.
- **Nothing keeps a copy.** The blocks are not cacheable, and the answer carries `X-Robots-Tag: noindex`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store, no-cache, must-revalidate` and `Pragma: no-cache`, the 404 too.
- **Framing.** The platform sends `X-Frame-Options: SAMEORIGIN`, so the render is framed where the admin and the storefront share an origin.
- **What the render says to the page that frames it.** `js/preview.js` is loaded by this render alone, as a deferred external script whose attribute `data-mm-editor` carries the signed origin. It posts to `window.parent`, to that origin and to no other; a render that names no origin posts nothing. Every message is one object, `{"mega": "hryvinskyi:mega-menu-preview", "says": "partClicked" | "submenuShown", "part": <id> | null}`. `partClicked` names the `data-mm-part` of the nearest ancestor of what was clicked that carries one; the click is cancelled, so no link of the render leads anywhere, while the menu's own script still sees it and opens a submenu. `submenuShown` names the part of the innermost open item (`.mm__item[data-mm-open]`), or null when the last submenu closes. A receiver believes a message only when its origin is the one of the frame's own address, its source is that frame's window and its data has this shape.

## Caching

- **The printed menu** is kept in the block cache for one day, under a key made of the menu, the store view, the menu's revision, the visitor's variant (what display rules show them), the theme, how submenus are delivered, the pictures setting, the script adapter, the hover delay and the breakpoint. The visitor's vary string (customer group and currency) is added when the menu holds a block whose content depends on who is looking: a products block, which prints prices, and a CMS block, whose content can hold any widget, the shop's own product list among them. The suffix of the print's element ids is in the key too, so a second print of one menu on a page is a copy of its own and never takes the first print's ids from the cache.
- **Tags.** The bar carries `mgm_<menu id>` and the store view's `mgm_h_<store view id>`. With submenus printed with the page it also carries `mgm_s_<menu id>` and the cache tags of the blocks in them: a CMS block's, and, for a products block, `cat_p_<product id>` for each product shown and the bare `cat_p`. With **When first needed** the page carries the bar's tags only, and the submenus' answer carries the submenus' and the blocks' tags.
- **A menu with a products block** prints prices, so its cached copy is kept for each customer group and currency, and every page that prints the block carries the tags of the products shown: a change of one of them rebuilds those pages, and the tag `cat_p`, which the platform cleans when every product may have changed (a full price reindex, a catalogue price rule), rebuilds every page of the store view that prints the menu. **Under the built-in page cache, choose When first needed for such a menu**: only the submenus' own request carries those tags, not the pages, so a product change cleans no page.
- **Under Varnish** the header's menu, when none of its rules asks about the page, is a fragment of its own (one day, included by ESI): the page carries the include and none of the menu's tags, and a publish rebuilds the fragment and no page. A menu with a rule about the page is written into each page instead and the page carries the menu's tags.
- **What a print costs.** With the block cache on, a cold print of a menu with no CMS or products block reads two rows of this package's own tables (the head and the document) and no table of the catalogue, CMS, inventory or customers; a warm one reads the head. A products block adds five queries for the whole print and two for each product shown (the platform's price renderer); a CMS block adds three.

## The script and the styles

All files are in `view/frontend/web/`. Sizes are as they are on disk; gzipped with `gzip -9`.

| File | Bytes | Gzipped | What |
|---|---|---|---|
| `js/core.js` | 9,279 | 3,877 | The core: opens and closes the menu, loads submenus, handles the keyboard and the drawer. No dependency. |
| `js/adapter/requirejs.js` | 2,395 | 1,254 | Starts the core through RequireJS on a theme of the standard family, drives the theme's phone drawer, and keeps the block that holds the menu readable by a screen reader while the menu is a bar. |
| `js/breadcrumbs-mixin.js` | 2,423 | 1,279 | Fills the product page's category breadcrumbs from the menu. |
| `js/preview.js` | 1,065 | 631 | Loaded by the render of a draft alone: it tells the screen that shows the render which part was clicked and which submenu is open, and lets no link of that render lead anywhere. No page of the shop asks for it. |
| `css/standard/menu.css` | 41,471 | 4,103 | The full stylesheet of the standard family. |
| `css/standard/critical-xs.css`, `-s`, `-m`, `-l`, `-xl` | 2,644 to 2,659 | 927 to 934 | The critical style for a bar that starts at that breakpoint, printed inline before the menu. |

There is one full stylesheet for each theme family and one small critical style for each breakpoint a bar may start at, so the page links nothing that depends on a menu's own Design. The critical style holds what the first paint needs, so nothing moves when the full sheet arrives: the bar's box and the type of its links. The header's menu gets its stylesheet link at the end of the body, where it holds back no paint; a menu placed by hand prints the link right after its `nav`.

The sources are in `frontend/storefront` (Node 22.15 or later): `npm ci && npm run check && npm test && npm run build && npm run verify-build`. A closed panel is `display: none`; before the script has started, and where none starts, hover and focus show a submenu.

### Restyle with custom properties

A theme restyles the menu by setting custom properties on `.mm`, not by overriding selectors. The defaults are written under `:where`, so they carry no weight. In the critical style:

| Property | Default | Sets |
|---|---|---|
| `--mm-ink` | `#333` | The text colour. |
| `--mm-hl` | `#c4281c` | The colour of a highlighted item. |
| `--mm-max-width` | `1280px` | The width of the bar's content. |
| `--mm-gutter` | `20px` | The side padding. |
| `--mm-row-height` | `52px` | The height of a row in the drawer. |
| `--mm-bar-ink` | `--mm-ink` | The colour of the bar's links. |
| `--mm-bar-height` | `48px` | The height of the bar. |
| `--mm-bar-size` | `14px` | The type size of the bar's links. |
| `--mm-bar-caps-size` | `12.5px` | The type size when the bar is in capitals. |
| `--mm-bar-weight` | `600` | The type weight of the bar's links. |
| `--mm-bar-gap` | `28px` | The gap between the bar's items. |

In the full stylesheet: `--mm-soft` (`#6d6d6d`), `--mm-line` (`#d1d1d1`), `--mm-panel-bg` (`#fff`), `--mm-shadow`, `--mm-scrim`, `--mm-z` (`100`), `--mm-focus` (`currentColor`), `--mm-heading-font` (`inherit`), `--mm-drawer-panel-bg`, `--mm-wait` and `--mm-wait-height` (the placeholder of an empty panel opened before its content arrived), and `--mm-drawer-top` (where the menu's own drawer starts, `0`). A single item takes `--mm-item-ink`.

### Theme families

A theme family is a set of themes that share breakpoints and a way of running scripts. This package registers one, `standard` (admin label **Luma-based**, breakpoints `xs` 480, `s` 640, `m` 768, `l` 1024, `xl` 1440, the bar from `m`, default adapter `requirejs`), which matches every theme no other family claims. A store view's family is the first, by `sortOrder`, whose `matches()` accepts the store view's theme.

- **On a theme of the standard family the bar starts where the theme's own header switches between its drawer and a bar, at 768 pixels (`m`).** A menu whose Design names another breakpoint is shown as a list in the header's strip between 768 pixels and that width: following the menu's breakpoint there would mean copying the theme's drawer styles.
- The adapter of this family drives the theme's phone drawer only for a menu that stands inside it (`nav.closest('.nav-sections')`). A menu placed by hand elsewhere on the page is opened by the core alone.
- **A screen reader reaches the menu on a wide screen.** The theme marks the block of sections as hidden from assistive technology while nobody is reading it, and its own collapsible widget leaves that mark on when the screen is wide enough for the block to be the bar everyone can see. For the menu that stands in that block, the adapter of this family takes the mark off while the menu is a bar and puts it back when the menu is the drawer again, where a closed drawer is rightly hidden. It touches only the block it took the mark off.
- **With the adapter `None` nothing opens the theme's phone drawer.** `None` starts no script, and the script of the theme's own menu, which opened that drawer, left with the theme's menu. The menu itself still opens on hover and on focus by CSS alone. `None` is for a theme whose developer starts the menu's script in another way.

## Registrations

| Where | What |
|---|---|
| Frontend route | frontName `mega_menu`: `submenus/index` (GET) and `preview/index` (GET). |
| Event `layout_load_before` (frontend) | `Observer\PlaceHeaderMenu`. |
| Layout | `default.xml` (`Block\HeaderTag` in `after.body.start`), `hryvinskyi_mega_menu_header.xml` (the handle above, and `Block\Stylesheet` in `before.body.end`), `mega_menu_submenus_index.xml` (the answer's layout, and the price renderer `product.price.render.default`), `mega_menu_preview_index.xml` (the render of a draft: `Block\Preview` and `Block\PreviewScript`, neither cacheable). |
| Widget | `hryvinskyi_mega_menu`, class `Block\Menu`, parameter `menu_code`. |
| `requirejs-config.js` | The mixin `Hryvinskyi_MegaMenuFrontend/js/breadcrumbs-mixin` on `Magento_Theme/js/view/breadcrumbs`. |
| Pool `Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies` | Item `standard`, `sortOrder` 1000. |
| Pool `Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters` | Items `requirejs` (**RequireJS (Luma)**) and `none` (**None**). |
| Pool `Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations` | Item `standard`. |
| Pool `Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps` | Items `requirejs` and `none`. |
| Pool `Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenuRenderers` | Items `dropdown`, `panel`, `tabs`. |
| Pool `Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers` | Items `cats`, `links`, `filter`, `products`, `banner`, `cms`. |
| `etc/view.xml` | The image id `hryvinskyi_mega_menu_product`. |
| Preference | `Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface` is `Model\Render\PreviewAddress`, written with the storefront's own address builder, with the argument `lifetime` 43200. |

The package registers no table, cron job, command or permission.

## Extension points

The four pools of this package are marked `@api`. `Api/` holds eight interfaces, all `@api`: the four a pool's member implements (`BlockRendererInterface`, `SubmenuRendererInterface`, `AdapterBootstrapInterface`, `FamilyPresentationInterface`) and the four view contracts a template of a pool's member receives (`BlockViewInterface`, `SubmenuViewInterface`, `EntryListInterface` and `ScriptStartInterface`). A registry of the engine (`ThemeFamilies`, `ScriptAdapters`) is filled the same way. Add to a pool only in your module's **global** `etc/di.xml`, since an area `di.xml` that names the argument replaces the whole list in that area instead of adding to it.

**What a pool finds a member by** differs from pool to pool, and `setup:di:compile` stays green with a wrong item name, so the fault shows only as a member that is never reached.

| Pool | Finds a member by | A wrong item name costs |
|---|---|---|
| `BlockRenderers`, `SubmenuRenderers` | The member's own `getKind()` | Nothing. The name only lets another module replace or remove the item. |
| `ScriptAdapters` (engine) | The member's own `getCode()` | Nothing, as above. |
| `FamilyPresentations` | The item name, read as the theme family's code | The family has no presentation: it prints no stylesheet and no critical style, and the menu brings its own button and drawer. |
| `AdapterBootstraps` | The item name, read as the script adapter's code | The adapter has no bootstrap: the menu's script is never started, and the submenus always come with the page. |
| `ThemeFamilies` (engine) | Nothing: the list is walked in `sortOrder` order and the first family whose `matches()` accepts the theme wins | Nothing for the name. A family sorted after `standard` (`sortOrder` 1000), which matches every theme, is never reached. |

This package's own `etc/di.xml` registers a family, two adapters, a presentation and two bootstraps, and is the full example.

### Add a theme family

Implement `Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface` (`getCode()`, `getLabel()`, `matches(ThemeInterface $theme)`, `getBreakpoints()`, `getBarFrom()`, `getDefaultAdapter()`) in a class of your own with its own `matches()`, or make a virtual type of `Model\Storefront\FallbackThemeFamily`, which matches every theme and is how this package registers `standard`. A family of specific themes takes a `sortOrder` lower than 1000, so that it is asked before the family that matches every theme:

```xml
<type name="Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies">
    <arguments>
        <argument name="families" xsi:type="array">
            <item name="standard" xsi:type="object" sortOrder="1000">HryvinskyiMegaMenuStandardFamily</item>
        </argument>
    </arguments>
</type>
<virtualType name="HryvinskyiMegaMenuStandardFamily"
             type="Hryvinskyi\MegaMenuFrontend\Model\Storefront\FallbackThemeFamily">
    <arguments>
        <argument name="code" xsi:type="string">standard</argument>
        <argument name="label" xsi:type="string" translate="true">Luma-based</argument>
        <argument name="breakpoints" xsi:type="array">
            <item name="xs" xsi:type="number">480</item>
            <item name="s" xsi:type="number">640</item>
            <item name="m" xsi:type="number">768</item>
            <item name="l" xsi:type="number">1024</item>
            <item name="xl" xsi:type="number">1440</item>
        </argument>
        <argument name="barFrom" xsi:type="string">m</argument>
        <argument name="defaultAdapter" xsi:type="string">requirejs</argument>
    </arguments>
</virtualType>
```

A theme that moved a breakpoint registers a family of its own with its widths and generates the stylesheet for them with the module's generator, in the registering module's build:

```bash
node tools/build-styles.mjs --breakpoints xs=480,s=640,m=768 --out <directory> --add-critical <file.css> --add-full <file.css>
```

Run from `frontend/storefront` of this package. It writes `critical-<breakpoint>.css` for each breakpoint and `menu.css`; the optional files add the family's own rules (for example, what its header needs) after the menu's.

### Add a script adapter

An adapter is the script that opens and closes the menu on a theme. Register a `ScriptAdapterInterface` (`getCode()`, `getLabel()`) in the engine's registry, and how it is started in the pool `AdapterBootstraps`, under the same code. This is how this package registers `requirejs`:

```xml
<type name="Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters">
    <arguments>
        <argument name="adapters" xsi:type="array">
            <item name="requirejs" xsi:type="object">HryvinskyiMegaMenuRequireJsAdapter</item>
        </argument>
    </arguments>
</type>
<virtualType name="HryvinskyiMegaMenuRequireJsAdapter"
             type="Hryvinskyi\MegaMenuFrontend\Model\Storefront\ConfiguredScriptAdapter">
    <arguments>
        <argument name="code" xsi:type="string">requirejs</argument>
        <argument name="label" xsi:type="string" translate="true">RequireJS (Luma)</argument>
    </arguments>
</virtualType>
<type name="Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps">
    <arguments>
        <argument name="bootstraps" xsi:type="array">
            <item name="requirejs" xsi:type="object">HryvinskyiMegaMenuRequireJsBootstrap</item>
        </argument>
    </arguments>
</type>
<virtualType name="HryvinskyiMegaMenuRequireJsBootstrap"
             type="Hryvinskyi\MegaMenuFrontend\Model\Render\TemplateAdapterBootstrap">
    <arguments>
        <argument name="template" xsi:type="string">Hryvinskyi_MegaMenuFrontend::adapter/requirejs.phtml</argument>
    </arguments>
</virtualType>
```

A bootstrap implements `Api\AdapterBootstrapInterface`: `getTemplate()` (the template printed right after the `nav`; an empty string starts nothing) and `getRootAttributes()` (attributes added to the `nav`; only plain attribute names are let through, never `class`, `aria-label`, `data-mm` or `data-mm-*`). That template receives one variable, `$view` (`Api\ScriptStartInterface`): `getMenuCode()`, the identifier the menu's `nav` carries as `data-mm`, and `getScriptInit($component)`, the JSON of an init block of the platform's script library that starts the module `$component` on this menu's `nav`. A bootstrap whose template needs neither reads nothing.

The template starts the core on the `nav`. The core is `js/core.js`: a module with no dependency, whose value is `{start}` where a module loader is present, otherwise `window.hryvinskyiMegaMenu`.

- `start(nav, hooks?)` returns `{stop(), setDrawer(open)}`. An adapter whose theme owns the drawer calls `setDrawer`. The hook `submenusInserted(panels)` is told of the panels filled by submenus that arrived after the page.
- Any script may dispatch the event `mm:load` on the `nav` to have the submenus asked for now (it is ignored until the core has started: check `data-mm-ready`), and listen for `mm:loaded` on it, whose `detail.panels` are the panels filled.
- `data-mm-drawer="open"` is on the `nav` while the drawer is open, and `data-mm-open` is on every item of the open chain.

### Add a presentation

A presentation (`Api\FamilyPresentationInterface`: `ownsDrawer()`, `getCriticalStyle($barFrom)`, `getStylesheet()`) is how a family's menu is styled. The item name is the family's code. `ownsDrawer` true means the theme brings its own button and drawer, so the menu prints no burger of its own. Two asset ids name the styles, with `{bar}` where the breakpoint's name goes:

```xml
<type name="Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations">
    <arguments>
        <argument name="presentations" xsi:type="array">
            <item name="standard" xsi:type="object">HryvinskyiMegaMenuStandardPresentation</item>
        </argument>
    </arguments>
</type>
<virtualType name="HryvinskyiMegaMenuStandardPresentation"
             type="Hryvinskyi\MegaMenuFrontend\Model\Render\ConfiguredFamilyPresentation">
    <arguments>
        <argument name="ownsDrawer" xsi:type="boolean">true</argument>
        <argument name="criticalStyle" xsi:type="string">Hryvinskyi_MegaMenuFrontend::css/standard/critical-{bar}.css</argument>
        <argument name="stylesheet" xsi:type="string">Hryvinskyi_MegaMenuFrontend::css/standard/menu.css</argument>
    </arguments>
</virtualType>
```

A family without a presentation, or one that names no style, prints no style.

### Add a block's rendering

A block kind the engine writes (see its README, *Extension points*) is printed by a renderer under the same code. A renderer implements `Api\BlockRendererInterface` (`getKind()`, `getTemplate()`, `variesByCustomer()`), or is a virtual type of `ViewModel\Block\TemplateBlockRenderer` with the arguments `kind` and `template`:

```xml
<type name="Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers">
    <arguments>
        <argument name="renderers" xsi:type="array">
            <item name="links" xsi:type="object">HryvinskyiMegaMenuLinksBlockRenderer</item>
        </argument>
    </arguments>
</type>
<virtualType name="HryvinskyiMegaMenuLinksBlockRenderer"
             type="Hryvinskyi\MegaMenuFrontend\ViewModel\Block\TemplateBlockRenderer">
    <arguments>
        <argument name="kind" xsi:type="string">links</argument>
        <argument name="template" xsi:type="string">Hryvinskyi_MegaMenuFrontend::menu/block/links.phtml</argument>
    </arguments>
</virtualType>
```

The template receives three variables:

- `$view` — `Api\BlockViewInterface`, what the parts inside a block are printed from: `getMenu()`, `getStoreId()`, `getBlockName($part)` (the name the ids of what the block prints end with), `getLinkClasses($link)`, `getAllText($entry)`, `getPicture($picture)`, `getPictureAttributes($url, $url2x, $width, $height, $alt)` and `renderPicture($attributes)`;
- `$part` — `Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface`, the written block;
- `$renderer` — this renderer, which prepares whatever its template needs beyond the written block. A renderer that reads the view is handed the same object, typed on `Api\BlockViewInterface`, by the template.

It prints its own heading, and prints nothing to leave the block out with its wrapper. `variesByCustomer()` is true for a block that prints something the customer group or the currency changes; it adds the visitor's vary string to the cache key.

### Add a kind of submenu

A submenu kind (`dropdown`, `panel`, `tabs`) is printed by a member of the pool `SubmenuRenderers` (`Api\SubmenuRendererInterface`: `getKind()`, `getTemplate()`, `getPanelClasses($submenu)`), registered the same way as above; `HryvinskyiMegaMenuDropdownRenderer`, a virtual type of `Model\Render\Submenu\TemplateSubmenuRenderer` with the arguments `kind`, `template` and `panelClasses`, is the example. A submenu kind with no renderer prints its control and a panel that holds only its head.

The panel itself, its control and its head are printed for every kind; the template prints what stands inside the panel, from three variables:

- `$view` — `Api\SubmenuViewInterface`: `renderColumns($columns)` (the columns of a panel or of a tab, each with its blocks), `getTabId($tab)` and `getTabPanelId($tab)`;
- `$entry` — `Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface`, the written entry whose submenu it prints;
- `$entries` — `Api\EntryListInterface`: `render($entry)`, for a submenu that holds entries, as a dropdown does. An entry printed with it carries the same item, control and panel as an entry of the bar, so a submenu inside a submenu is printed to any depth.

## Limits

- **Cron must run.** A category that became empty stays in the menu, and a campaign does not switch, while cron is down.
- **Under the built-in page cache a products block widens some cleans.** See *Caching*.
- **The render of a draft shows the plainest visit** and frames only where the admin and the storefront share an origin (*The render of a draft*).
- **A theme restyles through custom properties.** The markup and class names are a contract; the styles are not.
- **Not looked at in a browser:** reduced motion, the placeholder of an empty panel, the click trigger, the menu's own burger and drawer (a family without a drawer of its own) and a menu placed by hand on a real page.

## Versioning

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). What changed in each version is in [CHANGELOG.md](CHANGELOG.md).

## Tests

Run from the Magento root.

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/MegaMenuFrontend/phpunit.xml.dist`.
- Browser script (Node 22.15 or later): in `app/code/Hryvinskyi/MegaMenuFrontend/frontend/storefront`, `npm ci`, then `npm test` and `npm run check` (the type check), and `npm run build` then `npm run verify-build` after a change to a source.
- Integration: the platform's harness in `dev/tests/integration`, one run at a time against its own database. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/MegaMenuFrontend/Test/Integration`. The integration sandbox enables the configuration, layout, translation and EAV caches only: a test of the block cache or the page cache turns the cache on with the `Cache` fixture attribute.
- Browser flows: `Test/E2e/`, run with the shop's Playwright project in `e2e/` (`npm test` there).
- Static analysis: `vendor/bin/phpstan analyse -c app/code/Hryvinskyi/MegaMenuFrontend/phpstan.neon.dist` and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/MegaMenuFrontend/phpcs.xml.dist app/code/Hryvinskyi/MegaMenuFrontend`. The package's `phpstan.neon.dist` already sets level 10, which needs PHPStan 2.x: PHPStan 1.x has no level 10 and stops with `Level config file … config.level10.neon was not found`.

## Translations

The storefront wording ships in `en_US` and 25 more locales: the official languages of the European Union, Norwegian Bokmål and Ukrainian. The translations are machine-made and no native speaker has read them. Override a phrase in a theme or a language pack.
