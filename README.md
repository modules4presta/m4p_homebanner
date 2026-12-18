# Home Banners for PrestaShop 8 & 9

**One large photo banner and one to eight link tiles on the home page, each shown to everyone, to guests only or to signed-in customers only.**

> **Meta description (155 chars):** PrestaShop home page banner with one to eight link tiles, each for everyone, guests or signed-in customers. Free, MIT.

---

## Why targeted banners matter for your store

A guest and a returning customer come to the home page for different things: the guest needs a
reason to sign up, the customer wants the current offer or a quick way to reorder. One set of banners
for everyone speaks to neither.

Tiles with an audience let the same section invite guests to create an account and point signed-in
customers to what they use most.

- **One main message** – a large banner with a photo, a title and a button
- **Tiles per audience** – everyone, guests only or signed-in customers only
- **Tiles per shop view** – both views, the company view (B2B), the consumer view (B2C), or the consumer view and every guest, from m4p_core, together with the audience; without m4p_core every tile shows in both views
- **Light pages** – the photo is stored in the image formats the shop already uses

## What the module does

The module adds a section to `displayHome` with an optional title, a large photo banner (kicker,
title, text and button) and one to eight link tiles: two beside the banner, the next ones in rows of three.

### Key features

- **Large banner** – kicker, title, text, button and an uploaded photo
- **Texts per language** – every text and link address of the banner and the tiles is entered per language
- **Tiles** – title, text and link; light or dark; audience: everyone, guests or signed-in customers
- **Images in the shop's formats** – the photo is stored in every format set in `PS_IMAGE_FORMAT`, under `img/m4p_homebanner/`
- **Upload checks** – the file type is read from its content, up to 8 MB
- **Base layout** – `views/css/front.css`, loaded on the home page only

### Hidden parts, uninstalling

Without a title the banner is hidden; a tile without a title is hidden as well. Uninstalling the
module deletes its settings and the banner photos.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.4+, `fileinfo` and GD |
| Requirements | none |
| Multistore | Settings are saved in the shop context of the back office |
| Themes | Works with any theme – a template and a base layout ship in the module; style the `.m4p-hb__*` classes to match the theme |

The module performs no core overrides and adds no database tables; its settings are rows in
`configuration` named `M4P_HB_*`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**, fill in the banner and upload the photo.
3. In **Design → Positions → displayHome** place the module where the section belongs.

Upload limits come from PHP (`upload_max_filesize`, `post_max_size`) as well as the 8 MB limit of the module.

## Configuration options

The page opens with the module state: whether the section shows on the home page, whether the large banner shows and
has a photo, and how many tiles have a title. **Large banner** holds the section title, the banner caption and the
photo with a preview; **Tiles** lists the tiles as a folding list with their title, audience and shop view; a tile is added, moved
up or down and removed there (three tiles at the start, one to eight).

| Setting | Description |
|---|---|
| **Section title** | Optional heading above the banner and tiles. Texts and link addresses are entered per language; the home page shows the visitor's language. |
| **Kicker, banner title, text** | The caption of the large banner. Without a title the banner is hidden. |
| **Button text, button address** | The banner links to the button address. |
| **Photo** | JPG, PNG or WEBP up to 8 MB, landscape 21:9 or wider, subject on the right. The current photo stays until a new one is chosen. |
| **Tiles (1–8)** | Title (empty hides the tile), text, link text and address, audience, shop view (both by default), contact place for analytics (optional, `data-cta-placement`), dark background. |

## Frequently asked questions

**Can a tile be shown to guests only?**
Yes. Each tile has an audience: everyone, guests only or signed-in customers only.

**Which photo size works best?**
A landscape photo 21:9 or wider with the subject on the right, so the text on the left stays readable.

**Can I undo the installation?**
Yes. Uninstalling deletes all module settings and the photos from `img/m4p_homebanner/`.

---

**Keywords:** PrestaShop home page banner, promo tiles, banner for guests, customer group banner, PrestaShop home page module

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
