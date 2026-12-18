# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [2.3.0] - 2026-12-15

### Changed

- New settings page: module header with state tiles (section, large banner and its photo, tiles), Large banner and
  Tiles tabs, a photo field with a preview of the current photo, and a save bar that counts changed fields. The tiles
  are a folding list showing each tile's title, audience and shop view.
- One to eight tiles: a tile is added, moved and removed in the Tiles tab. A fresh install starts with three tiles
  (shopping lists, order history, contact); `upgrade/upgrade-2.3.0.php` keeps the three tiles of an earlier version.
- On the home page two tiles stand beside the banner and the next ones in rows of three; a shorter last row fills
  the width.

## [2.2.0] - 2026-12-10

### Added

- A fresh install adds a photo banner leading to the best sellers and two link tiles (shopping lists and order
  history), in Polish and English; a shop that already has a banner or tiles keeps them.
- A button or link address can be a path from the shop address, e.g. `/new-products`; the home page adds the
  current address of the shop, so the link keeps working after a move to another domain. The starting content uses
  such paths.

## [2.1.0] - 2026-12-04

### Added
- The banner and tile texts and link addresses are entered per language: every text field of the settings
  form has a language selector, and the home page shows the values of the visitor's language.
- `upgrade/upgrade-2.1.0.php` stores each existing text and link address as the value of every language of
  the shop; values already saved per language are left as they are.

## [2.0.0] - 2026-11-19

### Added
- Home page section with an optional title, a large photo banner (kicker, title, text, button) and up to
  three link tiles. Each tile is light or dark and shown to everyone, to guests only or to signed-in
  customers only.
- Each tile has a shop view: both views, the company view (B2B) or the consumer view (B2C) from m4p_core,
  together with the audience. Without the setting, or without m4p_core, a tile shows in both views.
  "Consumer view (B2C) and guests" shows the tile to every guest and to signed-in customers in the B2C view.
- Optional contact place of a tile: the tile carries `data-cta-placement` (with `data-cta-kind="banner"`), which an
  analytics module can read; empty, no attribute.
- The banner photo is stored in every format of `PS_IMAGE_FORMAT` under `img/m4p_homebanner/`; the file
  type is checked by content, up to 8 MB.
- Uninstalling removes the settings and the banner photos.
- Base layout in `views/css/front.css`; a theme restyles the `.m4p-hb__*` classes. A single tile beside the
  banner fills the column.
- English and Polish catalogues.
