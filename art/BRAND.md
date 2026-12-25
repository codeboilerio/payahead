# Payahead: brand sheet (2026-12-25)

A Codeboiler plugin for WooCommerce (pre-orders and deposits). Everything here is drawn by `art/src/make_art.py`
(headless Chrome, Sora). The idea and the alternatives are in `src/CONCEPT.md`.

## The mark
A coin dropped halfway into a slot: the paid half above the slab, tilted 8°, and the half still to come cut out of
the slab. Vector: `src/logo.svg` (256 viewBox, one colour). The same mark is used for Payahead Pro.

| File | Use |
|---|---|
| `icon.png` (512) | GitHub, codeboiler.io, Pro add-on |
| `icon-256x256.png`, `icon-128x128.png` | wordpress.org `assets/` icons (downscaled from the 512) |
| `banner-1544x500.png`, `banner-772x250.png` | wordpress.org `assets/` plugin header |
| `banner-light.png` / `banner-dark.png` | README header, 1200x300 |
| `social-preview.png` | GitHub social preview, 1280x640 |

## Colours
| Role | Hex |
|---|---|
| Ground (mint) | `#7CF0C0` |
| Ink | `#0B1F1A` |

The dark banner swaps them. Solid fills only.

## Type
Sora (OFL, `src/Sora-OFL.txt`), weight 700 for the name and 400 for the tagline. Codeboiler appears only as the
small "by Codeboiler" line.

## Don'ts
No brown, tan, orange or red. No gradients, shadows or glows. No WordPress, WooCommerce or other marks. No clock. Calendars and tickets are allowed in banners, never in the icon.

## Banners (approved 2026-12-25)
`banner-1544x500.png`, `banner-772x250.png`: a ticket strip of days from "Deposit today" to the release day (an ink cell), the name one letter per day. Drawn by `src/make_banner.py`.
Type: Big Shoulders Bold and IBM Plex Mono (OFL, `src/fonts/`, licences beside them). `art/` is never in the plugin zip (`.gitattributes` export-ignore).
README banners (`banner-light.png`, `banner-dark.png`, 1200x300; dark is ink with mint tickets) and `social-preview.png` (1280x640, the full name inside the frame) use the same scene, from `src/make_banner.py`. `src/make_art.py` draws the icons only.
