# Shaabyati — Design System & UX Standards

## 1. Brand Identity & Color Tokens

Shaabyati connects Egypt's authentic commercial shopping districts (starting with the Abdel Aziz Street pilot in Cairo) to modern digital commerce.

### Core Palette
- **Midnight Navy (`#0E1B2E`):** Primary brand canvas, navigation backgrounds, depth, and enterprise trust.
- **Shaabi Orange (`#E89725`):** Primary action buttons, active tab indicators, focus rings, and animated awning stripes. (Text on orange buttons is `#0E1B2E` bold for maximum WCAG AA contrast).
- **Awning Cream (`#F6EBD6`):** Alternating awning stripes, subtle badges, and warm contrast accents.
- **Orange Deep (`#D77A0A`):** High-contrast accent for light theme surfaces and promotional price tags.

### Dark Surface Tokens
- **Canvas Base:** `#0E1B2E`
- **Card & Table Surface:** `#132238`
- **Surface Hover & Active:** `#182a45`
- **Input & Sub-surface:** `#0a1424`
- **Primary Borders:** `#1e3557`
- **Secondary Borders:** `#27446e`

### Semantic Feedback Tokens
- **Success:** Emerald `#10B981` (Surface: `#122e23`, Border: `#1e4e3b`)
- **Warning / Review:** Amber `#E89725` / `#F59E0B` (Surface: `#352514`, Border: `#553b1b`)
- **Danger / Rejection:** Rose `#EF4444` (Surface: `#351a1a`, Border: `#542828`)
- **Info / Delivery:** Blue `#3B82F6` (Surface: `#122538`, Border: `#1e456e`)

### Typography
- **Primary Arabic Font:** `Cairo`, sans-serif (Weights: 400, 500, 600, 700, 800, 900)
- **Primary Latin Font:** `Plus Jakarta Sans`, `Inter`, sans-serif (Weights: 400, 500, 600, 700, 800)
- **Monospace Figures:** `font-mono tabular-nums` for prices (EGP), order IDs, tracking codes, and stock levels.

---

## 2. Animated Shaabyati SVG Loader

Every screen, table transition, filter submission, and asynchronous action utilizes the custom animated Shaabyati logo loader:
- **Diacritical Dots (`.sl-d`):** 3 bouncing Arabic dots with `--i: 0, 1, 2` executing `@keyframes sl-pop`.
- **Awning Stripes (`.sl-s`):** 5 rolling canopy stripes with `--i: 0 to 4` executing `@keyframes sl-roll`.
- **Variants:**
  - `fullscreen`: Fixed viewport overlay (`#0E1B2E`) with auto-dismiss on page readiness.
  - `table`: Absolute overlay (`#0E1B2E/85` backdrop blur) positioned over data tables during query updates.
  - `overlay` & `inline`: Compact sizes for cards, modal dialogs, and button spinners.
- **JavaScript Controller:** Accessible via `window.ShaabyatiLoader.show(id)` and `window.ShaabyatiLoader.hide(id)`.

---

## 3. The Three Distinct Portal Experiences

### 1. Admin Console (`/admin`)
- **Information-Dense Control Center:** Compact operational tables, real-time queue badges, multi-attribute filtering, side-by-side comparison panels (e.g. proposed catalog items vs canonical products), and split moderation screens.
- **Visuals:** Dark Navy surfaces (`#0E1B2E`), fine border lines (`#1e3557`), structured data rows with hover highlights, and audit timeline sidebars.

### 2. Merchant Workspace (`/merchant`)
- **Approachable Small Retailer Hub:** Focused on immediate required actions (unprocessed paid orders, low-stock alerts, rejected listing corrections, store onboarding checklist).
- **Visuals:** Clear KPI metric cards, high-contrast action buttons (`#E89725`), branch switcher dropdown in header, and branch-specific inventory editors.

### 3. Customer Storefront (`/`, `/markets`, `/categories`, `/products`, `/cart`, `/checkout`)
- **Discovery-Led Marketplace:** Rich district photography, interactive commercial street navigation, multi-merchant offer comparison boxes on product detail pages, and frictionless multi-step checkout.
- **Visuals:** Clean, airy, luxury marketplace layout that never resembles an administrative panel.

---

## 4. RTL & Responsive Design Standards

- **Full RTL Support:** Native Arabic typography flow with bidirectional mirroring. Directional icons (arrows, chevrons, steps) flip automatically via `.rtl-flip` or logical CSS properties (`margin-inline-start`, `border-inline-end`).
- **Responsive Layouts:**
  - **Desktop (1024px+):** Fixed collapsible sidebar, persistent search, contextual actions bar.
  - **Tablet (768px - 1023px):** Sliding navigation drawer, responsive tables with horizontal swipe or compact card summaries.
  - **Mobile (< 768px):** Bottom navigation bar for Merchant (`Home`, `Products`, `Orders`, `Store`, `More`) and Customer (`Explore`, `Markets`, `Saved`, `Cart`, `Account`), full-width touch targets (minimum 44x44px).

---

## 5. Interaction & Quality Gates

1. **Every Button Works:** Zero dead links, non-functional icons, or decorative unbacked inputs.
2. **Standard State Coverage:** Every page and view component must explicitly define:
   - `Loading State`: Skeleton or animated Shaabyati loader overlay.
   - `Empty State`: Helpful bilingual explanation with an actionable button (e.g. "Add your first product").
   - `Error State`: Retryable notification preserving user input.
   - `Forbidden State`: Clean 403 screen explaining required permissions.
   - `Success State`: Inline toast notification or clear visual badge update.
3. **Financial Truthfulness:** Monetary numbers originate strictly from server-side price snapshots. Never show client-calculated fees or fabricated sales counts.



---

## Implementation Alignment Status (As of Nov 2026)

- **Active Visual System:** The **Midnight Navy (`#0E1B2E`) & Shaabi Orange (`#E89725`)** dark surface palette documented above is the active design language implemented across **Admin Console (`/admin`)**, **Merchant Workspace (`/merchant`)**, **Customer Account (`/customer`)**, and the **Sliding Auth experience (`/login`, `/register`, `/merchant/register`)**.
- **Design Doc Precedence:** This file (`DESIGN_SYSTEM.md`) visually supersedes the earlier "Electric Lime Design System" specification in `UI.md` for all authenticated portals.
- **Public Storefront Theme:** Public retail browsing pages (`resources/views/store/*`) use high-contrast light retail merchandising cards paired with Shaabyati typography (`Plus Jakarta Sans`) and dark header/footer framing.
