# Shaabyati · شعبياتي — brand kit v1.0

Two marks, one system:
- **Shopfront Shin** (symbol): ش under a five-stripe awning. App icons, favicon, avatars, headers.
- **Sign Badge** (emblem): launch/splash, covers, store graphics, shop window decals, packaging.

Start with `Shaabyati-brand-guide.pdf` (3 pages). `presentation/` has the board and the visual test sheet.

## Folders
| Folder | What's inside |
|---|---|
| `ios/` | `AppIcon.appiconset` (default, dark, tinted, `Contents.json`), `LaunchLogo.imageset` (badge @1x–3x), launch background colour |
| `android/res/` | Adaptive icon (foreground, monochrome/themed, XML), legacy + round icons, notification icon (white, 5 densities), splash icon + theme snippet. `android/playstore/`: 512 icon, 1024×500 feature graphic |
| `web/` | `favicon.svg/.ico/16/32/48`, `apple-touch-icon`, `icon-192/512`, `maskable-512`, `site.webmanifest`, `head-snippet.html`, header logos (light, dark, RTL, compact), `og-image.png`, email signature logo |
| `splash/` | Sign Badge on navy: iOS 1290×2796, Android 1080×2400 |
| `social/` | Avatar 1000 (circle-safe), WhatsApp 640, Facebook 1640×624, X 1500×500, LinkedIn 1584×396 |
| `print/` | Vector PDFs of every master (RGB), 300 mm window decal (colour + one-colour stamp) |
| `svg/` · `png/` | Masters by type: `symbol`, `wordmark`, `lockup`, `badge` (transparent PNG exports in `png/`) |
| `tokens/` | `brand-tokens.css`, `colors.xml`, `BrandColors.swift`, `tokens.json` |

## Quick start
- **Web:** copy `web/` icons to the site root, paste `head-snippet.html` into `<head>`, replace `YOUR-DOMAIN`. Use `header-logo-*.svg`; in Arabic (RTL) layouts use the `-rtl` files.
- **iOS:** drag `AppIcon.appiconset` into `Assets.xcassets` (submit the full-bleed 1024 square; iOS rounds it). Add `LaunchLogo.imageset` and a colour set from the launch-background JSON (#0E1B2E).
- **Android:** merge `android/res/` into `app/src/main/res/`. The adaptive icon uses background colour `#0E1B2E`; merge `themes_splash_snippet.xml` into your theme.

## Notes and limits
- **16 px:** the awning's orange/cream colour block carries recognition; the ش is only a hint. That's why a small cut exists (`symbol-small`, used for favicons).
- **Badge minimums:** full badge 200 px wide, compact 140 px; below that use the symbol or compact lockup.
- **Colours:** CMYK and Pantone values are starting points; confirm on a printed proof. Orange (#E89725) fails contrast on white (2.4:1): on light backgrounds the dots use Orange Deep #D77A0A, and orange is never used for text there.
- **Print PDFs are RGB vector.** Ask the printer to convert to CMYK or spot.
- **Type:** the wordmark is outlined from Tajawal ExtraBold (SIL OFL, licence in `OFL-Tajawal.txt`). Tajawal itself is not bundled; get it from Google Fonts for UI text.
- **One-colour tile versions** (`stamp-*`) use a white/black knock-out painted as a shape, not a transparent hole: use them on matching backgrounds.
- **iOS dark/tinted icons** were built from the standard art; check them in Xcode on a device.
- **Trademark:** no clearance was done. Search trademark registers and run a reverse-image search before launch.
