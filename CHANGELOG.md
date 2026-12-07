# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-04

### Added
- The header menu in place of the theme's own top menu in a store view whose header shows a published menu, and a
  menu placed by hand printed by a layout block or by the widget **Mega Menu** (`Block\Menu`, data `menu_code`).
- Accessible markup for the bar, dropdowns, panels of columns on a twelve-column grid, tabs, and the blocks category
  group, links, filter links, products, banner and CMS block; every typed text escaped.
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
