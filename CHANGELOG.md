# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Every phrase in the dictionaries of all 26 locales. The new rows are machine-translated.
- Collect eligible menu navigations with optional consent and event integrations. Preview interactions are excluded.
- Count the openings of the bar's submenus and the clicks that follow them, under the same consent, and send them when
  the page is hidden or left.
- Count the searches of the shop and the page each began on, under the same consent as clicks, while the store view looks
  for suggestions. The page of the results loads `js/search.js` for it.
- Show figures on the menu in the preview frame, such as the clicks on each link.
- Support part outlines for permitted users and keyboard navigation in a standalone phone drawer.
- A product's card names its colour, or how many colours it comes in, before the price. The attribute read is `color`,
  the argument `attributeCode` of `Model\Render\Product\Adapter\IndexedColoursReader`.
- A products block with nothing to show says so under its heading.
- The custom property `--mm-hl-ink`, the colour of the text on `--mm-hl`.
- The drawer has a head with a title and a close button, and so has each submenu that slides to a screen of its own.
- Under the drawer's list: **Sign in** or **Account**, the languages and the currencies, then what the theme keeps in
  the other sections of its own drawer.
- The menu's list opens without a script: with the browser's own disclosure, every submenu open.
- `Api\NavPrintInterface`, for a template that prints a part of the menu's navigation, and
  `BlockViewInterface::getAllClasses()`, the classes of the **All ‹title›** link a block ends with.
- `BottomBarLinkInterface::opensSearch()` and `showsCartCount()`. A module that implements the interface adds both.
- The event `mm:screen` on the `nav`, when the menu turns from a bar into a drawer or back.
- The core's hooks `submenuOpened`, `search`, `watchCart` and `drawer`.
- The custom properties `--mm-drawer-bg`, `--mm-drawer-head`, `--mm-drawer-z` and `--mm-bottom-z`.
- `Api\PicturedBlockInterface`, a second role of a block's renderer: the pictures its template prints.
- The check `picture_weight` in the pool of checks of the written menu. It counts the pictures of banners, category tiles,
  products, filter swatches and the titles of a dropdown, and weighs one tab when a panel with tabs loads its pictures as
  it opens. A resized copy that is not on disk is estimated from its original.

### Changed
- The address of a menu's own stylesheet names its content, so a browser keeps the stylesheet for a year. An address
  of before is still answered, with the styles as they are now.
- The header's navigation is labelled **Main**, in the visitor's language. A menu placed by hand keeps its own name.
- A click or a tap on a tab shows its panel instead of leaving the page. The panel ends with the link to the tab's
  category, with its number of products. Without a script a tab is still that link, and on a wide screen every panel is
  shown.
- The link to an item's own page says **All ‹title›** for a category only, with the name as it is written; for anything
  else it is the title alone.
- With submenus opening on hover, a dropdown inside a dropdown opens on hover too. Its button stays.
- The menu is a drawer up to the breakpoint its Design names, on a theme of the standard family too. The theme's menu
  button stays in the header up to that width.
- The open drawer is a modal dialog: it covers the screen, keeps the focus inside, holds the page behind it still, and
  gives the focus back when it closes.
- In the drawer a tap anywhere on a row with a submenu opens the submenu, and one submenu of a level is open at a time.
- The answer of `mega_menu/preview/fragment/` holds the bottom bar apart from the menu, as `bottom`.
- A theme sets a custom property the drawer shares on `.mm` and on `[data-mm-dialog]`.
- The bar is as high as its tallest item, so an icon or a picture above a title no longer overflows it.
- A click on the shade behind an open panel closes the panel. It no longer reaches a link beneath the shade.
- The arrows of the menu are drawn by the styles, so they look the same in every font. A banner's picture has no dark
  gradient over it.
- The check `keyboard_openers` is one of the checks of the written menu and no longer writes the draft itself.
- Panels whose submenus arrive when first needed are printed with their heads. When the request fails, a submenu opens
  with its head in the drawer and in a bar that opens on click.
- The pointer over the menu repeats a failed request after five seconds at the earliest.
- The core's hook `submenuOpened` tells a submenu that opened without its links once they arrive, if it is still open.
- Without a script, a panel whose submenus arrive when first needed offers the link to its item's own page in the bar
  too.
- `BlockViewInterface` tells the customer group the menu is printed for. The preview prices products for the group chosen
  there, catalogue price rules included.

### Fixed
- A CMS block that shows the menu it stands in no longer prints without end. The copy of the menu kept for such a block
  serves no other place.
- Breadcrumbs find a category whose title opens a submenu on click.
- Expired submenus are removed from the browser's session storage when a new answer is stored.

## [1.0.0] - 2026-12-04

### Added
- The header menu in place of the theme's own top menu in a store view whose header shows a published menu, and a
  menu placed by hand printed by a layout block or by the widget **Mega Menu** (`Block\Menu`, data `menu_code`).
- Accessible markup for the bar, dropdowns, panels of columns on a twelve-column grid, tabs, and the blocks category
  group, links, filter links, products, banner and CMS block; every typed text escaped.
- The check `keyboard_openers` in the menu's checks: the draft is written for each store view checked and its bar
  printed through the storefront's own entry template, in that store view's design; a top with a submenu whose markup
  holds no button with `aria-expanded` and `aria-controls` is an error for that store view, and with none the check
  says how many tops open their submenu so (`items`).
- The block cache and the page cache: the printed menu is cached for each visitor variant, carries the menu's tags
  only, and under Varnish the header's menu is a fragment of its own. A menu holding a block whose content depends
  on who is looking — a products block, or a CMS block, whose content can hold any widget — is cached for each
  customer group and currency.
- Submenus loaded with the page, or when first needed through `mega_menu/submenus/index/`, one cached answer that the
  browser keeps for five minutes. The page signs the facts it writes into that address with the shop's encryption
  key, and the answer checks the signature before it looks for a menu, so only an address a page of the shop wrote
  is answered: after `bin/magento encryption:key:change`, flush the caches, because the addresses on pages printed
  before the change no longer verify.
- The core script (`js/core.js`), the RequireJS adapter that starts it on a theme built on the platform's own
  front-end library — which also keeps the theme's block of sections readable by a screen reader while the menu is a
  bar — and a mixin that fills the product page's category breadcrumbs from the menu.
- The theme family `standard` (admin label **Luma-based**; breakpoints 480, 640, 768, 1024 and 1440, the bar from 768)
  and the script adapters `requirejs` (**RequireJS (Luma)**) and `none`.
- The stylesheet of that family, and one critical style for each breakpoint a bar may start at, written by a
  generator that serves any other table of breakpoints; the custom properties `--mm-*` a theme sets on `.mm`.
- The pools `FamilyPresentations`, `AdapterBootstraps`, `BlockRenderers` and `SubmenuRenderers`, marked `@api`, with
  their interfaces `FamilyPresentationInterface`, `AdapterBootstrapInterface`, `BlockRendererInterface` and
  `SubmenuRendererInterface`.
- What the template of a pool's member receives, as `@api` contracts: `BlockViewInterface` (a block's template, as
  `$view`, beside `$part` and `$renderer`), `SubmenuViewInterface` and `EntryListInterface` (a kind of submenu's
  template, as `$view` and `$entries`, beside `$entry`) and `ScriptStartInterface` (a bootstrap's template, as
  `$view`). A menu's block prints with `getNav()` and `getEntries()`, the block answering the submenus with
  `getEntries()`.
- Composer suggests `hryvinskyi/magento2-mega-menu-hyva`.
- The bottom bar a menu's Design can switch on: Home, Menu, Search, Account and Bag at the foot of a phone screen, a
  `nav` of its own at the end of the page (`Model\Render\BottomBarLinks`, a pool of `Api\BottomBarLinkInterface`; a
  module adds a link with an item) and shown only where the menu is a drawer. Its Menu button opens and closes the
  drawer, its Search opens the search field of the theme's header, and the bag carries the number of items, which the
  browser takes from the visitor's private cart data. The module now requires the checkout and catalogue search
  modules, whose pages the bar links to.
- `Model\Render\PartIconDrawings`, which draws an icon as a decorative SVG with the class `mm__icon`, from an icon set
  of `hryvinskyi/magento2-icons`; the five icons of the bottom bar among them. An icon named with its set is drawn from
  that set, with the set's own view box and lines. An icon named without one is drawn from the argument `set`
  (`material-symbols-outlined`), and the argument `glyphs` gives the names under which another set holds the menu's
  icons. The module requires `hryvinskyi/magento2-icons`.
- A preview address may name a visit: a customer group, a day, and a page type with its category or CMS page, each
  signed with the rest of the address, so an address whose visit was altered answers the bare 404. The draft is
  rendered as that visit, and the parts its display rules leave out are printed as a JSON block
  (`script[data-mm-hidden]`) beside the preview's script, which tells the editor's window which parts they are
  (`partsHidden`).
- The colours of the family `standard` (ink, bar, panel, soft text and accent), as `di.xml` data, read by
  `Model\Storefront\FamilyColours`, which refuses a colour that is not `#rrggbb`.
- A menu's own stylesheet, `mega_menu/styles/index/`: its accent (`--mm-hl`), the own design of each entry, column
  and block, and the colours of its filter swatches, as one `text/css` answer the page cache keeps under the tag of
  the menu's styles. The address is
  signed like the submenus' address; a page links it before the menu's `nav` only when the menu has a design of its
  own. Text on a dark background of a part turns light, and its colour on a coloured hover background is the one
  that reads best. The preview prints the draft's styles inline instead. The parts' rules come from a pool keyed
  `entry`, `column` and `block` (`Model\Render\MenuOwnStyles`, `Model\Render\OwnStyles\PartStylesInterface`).
- An entry's icon, drawn inline by `PartIconDrawings`, or its picture, before or above its title
  (`mm__link--above`). An icon the set cannot draw is drawn as nothing and logged once, with the set and the reason.
- A filter's swatch carries the key of its value (`data-mm-swatch`) instead of a `style` attribute; its colour is the
  stylesheet's. A link of a links block names its part (`data-mm-part`).
- The custom properties `--mm-theme-ink`, `--mm-theme-soft` and `--mm-theme-line`, which hold the theme's colours
  for a part on a light background inside a dark one, and `--mm-box-self`, `--mm-box-py`, `--mm-box-px` and
  `--mm-open-mark`, which the stylesheet sets for a bar item with a background.
- `Model\Storefront\BarType`, a family's bar type configured by `di.xml`, which refuses a measure no bar can be drawn
  with. `FallbackThemeFamily` takes one as `barType`; the family `standard` draws its bar in Open Sans 600 (the
  theme's `fonts/opensans/semibold/opensans-600.woff2`) at the menu's own measures.
- The preview address of a store view of another website switches to that store view: the store switch is written from
  the store view itself, not from its id.
- The render of a draft is the store view's header with the draft in its menu slot and nothing below it: the preview's
  layout handle takes out the content area, the footer, the page bottom, the cart, the platform's notices and the
  container at the end of the body, so nothing other modules place there is drawn over it; the render's script has a
  container of its own at the end of the page wrapper. No page layout is registered. The module now requires the
  cookie module, whose notice it takes out. The store view's home page is no longer drawn around it.
- A preview address may carry `draft=<token>`, the token a draft on the editor's screen is kept under: the render
  draws that draft, or the saved draft with `expired: true` when the token is no longer kept. The token travels in a
  GET address and so lands in access logs; it lives 15 minutes.
- `mega_menu/preview/fragment/`, the menu alone for a kept draft, under the preview address's signed facts:
  JSON `{nav, styles, hidden}`, with the own styles as text; 404 for an address not signed, 410 for no token or one
  no longer kept. The `nav` is printed by its own partial (`menu/nav.phtml`, `MenuNav::renderNav()`).
- The render hands its script `script[data-mm-preview]` (`editorOrigin`, `fragmentAddress`, `expired`) and the plus
  glyph in `template[data-mm-glyph="add"]`; every answer about a draft also carries `X-Content-Type-Options: nosniff`.
