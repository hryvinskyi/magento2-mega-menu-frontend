# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
