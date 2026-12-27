# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-27

### Changed
- The menu preview initializes the shared view before building the page so header blocks can use the same layout.
- `hryvinskyi/magento2-storefront-preview` signs and checks the address of a preview, answers its routes and prints the
  settings of its script. The addresses, the answers and the markup are the same, and an address written before the
  upgrade holds until its end. The arguments `urls` and `lifetime` of `PreviewAddress` and `serializer` of
  `PreviewScriptTag` apply as before.
- `hryvinskyi/magento2-clock` is no longer required by this package itself.
- `js/preview.js` is built with the script parts of `hryvinskyi/magento2-storefront-preview`, which hold links and forms,
  fetch drafts and mark the selected part. The file name, the attributes `data-mm-*`, the events `mm:*` and the messages are the same.

### Removed
- `Model\Render\PreviewHeaders`. `PreviewHeadersInterface` of `hryvinskyi/magento2-storefront-preview` replaces it. The
  controllers of the preview take `PreviewAccessInterface` in place of their argument `headers`.
- The arguments `encryptor`, `clock` and `stores` of `Model\Render\PreviewAddress`. A `di.xml` that sets one of them has no
  effect now. Set it on `Hryvinskyi\StorefrontPreview\Model\Address\SignedAddress`, where it applies to every preview of
  the shop.
- The argument `renderer` of `Model\Render\PreviewScriptTag`. Set it on
  `Hryvinskyi\StorefrontPreview\Model\Script\PreviewScript`, where it applies to every preview of the shop.

### Fixed
- An address is not written for a CMS page identifier that ends in a line break.

## [1.0.0] - 2026-12-22

### Added
- The published menu in place of the theme's top menu, and a menu placed by hand with a layout block or the widget
  **Mega Menu**.
- Markup for the keyboard and screen readers: dropdowns, panels of columns on a twelve-column grid, tabs and every kind
  of block. The menu's links are reached without a script as well.
- A drawer on a phone, with a screen of its own for each submenu and the account, language and currency links under the
  list, and an optional bottom bar.
- Submenus loaded with the page, or when first needed.
- A cached copy for each variant of the menu, and a fragment of its own for the header's menu under Varnish.
- A stylesheet for each menu's own design. Its address names its content, so a browser may keep it for a year.
- The theme family `standard` for themes built on Luma, the script adapters `requirejs` and `none`, the custom properties
  `--mm-*` that a theme sets, and the `@api` pools for families, adapters, blocks and submenus.
- Counting of clicks, submenu openings and searches, with an extension point for the visitor's consent.
- The preview of a draft in a frame, for a customer group, a day and a type of page.
- The checks `keyboard_openers` and `picture_weight` of the written menu.
- Composer suggests `hryvinskyi/magento2-mega-menu-hyva`.
- Dictionaries for 26 locales. Most of the rows are machine-translated.
