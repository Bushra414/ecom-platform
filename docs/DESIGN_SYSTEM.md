# Design System & UX Standards — Shaabyati

**Applies To:** Laravel Blade Portals (`/admin`, `/merchant`, `/customer`, `/`, Auth) and Flutter Customer App (`Flutter/lib/core/theme/`)

---

## 1. Brand Color Tokens

### Web Portals (`DESIGN_SYSTEM` — Midnight Navy & Shaabi Orange)
- **Primary Canvas / Navy:** `#0E1B2E` (Midnight Navy)
- **Card / Table Surface:** `#132238` · **Hover:** `#182A45` · **Input Sub-surface:** `#0A1424`
- **Borders:** `#1E3557` (primary), `#27446E` (secondary)
- **Primary Accent:** `#E89725` (Shaabi Orange; button text `#0E1B2E` bold for WCAG AA contrast)
- **Orange Deep (Light Surfaces):** `#D77A0A` · **Awning Cream:** `#F6EBD6`

### Flutter Customer App (`Flutter/lib/core/theme/app_colors.dart`)
- **Primary Navy:** `#091426` (`primaryDark`: `#050B16`, `secondary`: `#16243D`)
- **Accent Gold-Orange:** `#FEA619` (`accentHover`: `#E5920D`, `accentTextLight`: `#9A5B00` for WCAG AA on light backgrounds, `accentSoft`: `#FFF4E0`)
- **Dark Theme:** `backgroundDark` `#091426`, `surfaceDark` `#101D33`, `cardDark` `#16243D`, `borderDark` `#243554`, `textDark` `#F1F5F9`, `textMutedDark` `#94A3B8`
- **Light Theme:** `backgroundLight` `#F8FAFC`, `surfaceLight` `#FFFFFF`, `borderLight` `#E2E8F0`, `textLight` `#091426`, `textMutedLight` `#64748B`

### Shared Semantic Tokens
- **Success:** `#10B981` · **Warning:** `#E89725` / `#FEA619` · **Error/Danger:** `#EF4444` · **Info:** `#3B82F6`

---

## 2. Typography & RTL/LTR

- **Arabic:** `Cairo` (weights 400–900), native RTL layout mirroring.
- **Latin / English:** `Plus Jakarta Sans` / `Inter` (weights 400–800).
- **Numeric Figures:** `tabular-nums` / monospace alignment for EGP prices, order codes, and stock counts.

---

## 3. Animated `ShaabyatiLoader`

- **Web (`public/js/shaabyati-loader.js`):** Animated SVG with 3 bouncing diacritical dots (`.sl-d`) and 5 rolling awning stripes (`.sl-s`), supporting `fullscreen`, `table`, `overlay`, and `inline` variants via `window.ShaabyatiLoader.show(id)` / `.hide(id)`.
- **Flutter (`Flutter/lib/core/widgets/shaabyati_loader.dart`):** Custom 3-dot rotating `#FF0000` / brand loader paired with `ShaabyatiPageTransitionsBuilder` across `SplashScreen` and all data-loading screens.

---

## 4. Accessibility & Interaction Standards

- Minimum touch targets: `44x44px` on mobile web, `48x48dp` (`Semantics`-labeled) in Flutter (`HomeHeader`, `HomeSearchBar`, `ShaabyatiBottomNav`, `ProductCard`).
- Required UI states on every view: `Loading`, `Empty` (bilingual actionable CTA), `Error` (retryable), `Forbidden` (`403`), and `Success`.
- All monetary totals and checkout quotes come strictly from server responses.
