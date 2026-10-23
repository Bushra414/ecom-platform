# UI.md — Electric Lime Design System
## Egypt Specialized-Markets Marketplace

**Document type:** Product UI/UX and design-system specification  
**Status:** Initial design baseline  
**Theme:** Electric Lime  
**Appearance:** Light-first, with complete dark-mode support  
**Platforms:** Customer website, Flutter customer app, Flutter merchant app, merchant web dashboard, admin dashboard  
**Languages:** Arabic (RTL) and English (LTR)  
**Product concept:** A digital layer for Egypt's specialized shopping streets and commercial markets, beginning with Abdel Aziz Street in Cairo.

---

## 1. Purpose and design principles

This document is the implementation source of truth for product design. All interfaces must follow its tokens, interaction rules, component patterns, accessibility requirements, and platform-specific guidance.

The product is not a generic online shop. Its defining experience is **market discovery**: shoppers explore real commercial districts, compare offers from independent shops, and decide whether to order, arrange pickup, or visit a store. Merchants need practical tools to publish products and manage real-world stock without requiring technical knowledge.

### 1.1 Design principles

1. **Market-first discovery:** Markets and streets are first-class destinations, not decorative homepage banners.
2. **Real merchants, real offers:** Make seller identity, price, stock freshness, warranty, pickup/delivery options, and location easy to understand.
3. **Dense information, clear hierarchy:** Product and merchant information should be scannable without turning every section into a large card.
4. **Action over decoration:** Visual effects must not compete with product photography, prices, and task completion.
5. **Mobile-first merchant operations:** A merchant must be able to add a listing, update stock, and respond to an order quickly from a phone.
6. **Arabic is first-class:** RTL is a complete layout mode, not English UI with mirrored text.
7. **Trust without false promises:** Distinguish platform verification, merchant claims, product availability, and payment status.
8. **Consistent behavior across platforms:** Share design tokens and product terminology; adapt interactions to the platform rather than forcing identical layouts everywhere.
9. **Progressive disclosure:** Show essential information first; reveal advanced filters, reports, and settings when needed.
10. **No generic AI templates:** Do not use repeated rounded cards, gradient blobs, giant centered hero headings, stock-dashboard layouts, or decorative feature grids by default.

### 1.2 Product experience goals

- A customer can identify a market, search for an item, compare multiple shops, and understand the next step without confusion.
- A customer can browse without creating an account; authentication is requested when necessary for account-specific actions or checkout.
- A merchant can create a product listing immediately. Business verification and listing moderation are separate states and must be communicated clearly.
- A merchant can see which orders need attention and act on them without navigating through unrelated analytics.
- Administrators can moderate and investigate activity with clear status, filters, audit history, and safe confirmation steps.

---

## 2. Brand and visual direction

### 2.1 Brand character

**Electric Lime** should feel energetic, urban, contemporary, and practical. The visual language can reference the movement and signage of busy commercial streets, but should not imitate a specific shop, retailer, or marketplace.

The brand color is a highlight—not a background for every page. Most commerce surfaces should remain neutral so products, photography, and prices carry the visual weight.

### 2.2 Core palette

Use semantic design tokens in code rather than scattering raw hex values throughout components.

#### Light theme

| Token | Value | Usage |
|---|---|---|
| `brand.primary` | `#B7F52A` | Main lime accent; use for selected controls and branded emphasis |
| `brand.primaryHover` | `#A7E51C` | Hover/pressed state where contrast remains valid |
| `brand.primarySoft` | `#ECF9C9` | Soft selected backgrounds, restrained callouts |
| `brand.ink` | `#151812` | Primary brand ink and strong text on lime |
| `surface.canvas` | `#F7F8F4` | App/page background |
| `surface.primary` | `#FFFFFF` | Main content surfaces |
| `surface.secondary` | `#EFF1E9` | Secondary panels and muted controls |
| `surface.tertiary` | `#E4E7DC` | Dividers, quiet fills, disabled surfaces where appropriate |
| `text.primary` | `#1B1E17` | Main text |
| `text.secondary` | `#60665A` | Secondary descriptions |
| `text.muted` | `#747A6D` | Supporting metadata; check contrast for small text |
| `border.default` | `#DDE1D5` | Standard borders |
| `border.strong` | `#AEB5A5` | Stronger borders and control outlines |
| `action.primary` | `#1B2114` | Primary button background when white text on lime would lack contrast |
| `action.primaryText` | `#FFFFFF` | Text on dark primary button |
| `focus.ring` | `#386B00` | Visible keyboard focus |
| `status.success` | `#247647` | Success and completed states |
| `status.warning` | `#956000` | Warning and pending attention |
| `status.danger` | `#B42318` | Destructive actions and failures |
| `status.info` | `#245FC7` | Informational messages |
| `status.successSurface` | `#E7F5E9` | Success background |
| `status.warningSurface` | `#FFF3D5` | Warning background |
| `status.dangerSurface` | `#FDE9E7` | Error background |
| `status.infoSurface` | `#E8F0FF` | Information background |

**Contrast rule:** Never assume neon/lime is readable with white text. Prefer dark ink on lime surfaces. Primary text must meet WCAG 2.2 AA contrast targets. Validate actual color pairs in implementation.

#### Dark theme

| Token | Value | Usage |
|---|---|---|
| `brand.primary` | `#C6FF32` | Bright lime accent |
| `brand.primaryHover` | `#D4FF66` | Hover/pressed emphasis |
| `brand.primarySoft` | `#303B1B` | Selected surfaces |
| `brand.ink` | `#111510` | Deep brand background |
| `surface.canvas` | `#111510` | Page background |
| `surface.primary` | `#191D17` | Main panels |
| `surface.secondary` | `#22271F` | Secondary panels |
| `surface.tertiary` | `#2D3328` | Hover and quiet fills |
| `text.primary` | `#F3F5EE` | Main text |
| `text.secondary` | `#C0C7B7` | Secondary text |
| `text.muted` | `#9BA493` | Supporting metadata |
| `border.default` | `#343B2F` | Standard borders |
| `border.strong` | `#56604D` | Strong borders |
| `action.primary` | `#C6FF32` | Primary action background |
| `action.primaryText` | `#151812` | Text on lime primary action |
| `focus.ring` | `#D4FF66` | Visible focus |
| `status.success` | `#70D995` | Success text/icon |
| `status.warning` | `#FFD166` | Warning text/icon |
| `status.danger` | `#FF8C82` | Error text/icon |
| `status.info` | `#8DB4FF` | Information text/icon |
| `status.successSurface` | `#1B3524` | Success background |
| `status.warningSurface` | `#3B3019` | Warning background |
| `status.dangerSurface` | `#3D211F` | Error background |
| `status.infoSurface` | `#1D2C45` | Information background |

Dark mode must use layered charcoal surfaces, not pure black everywhere. Lime should remain an accent; avoid large full-screen lime backgrounds.

### 2.3 Color usage rules

- Reserve lime for primary actions, selected navigation, active filters, important indicators, and focused brand moments.
- Do not color every icon, border, badge, and card lime.
- Never use color alone to communicate status. Pair color with text, an icon, or another cue.
- Avoid gradients as the default treatment. Use flat surfaces and strong layout.
- Sale prices may be emphasized typographically; discount status must not rely solely on red/green color.
- Product photography should remain unfiltered and true to the merchant's listing.

---

## 3. Typography

### 3.1 Font stack

- **English:** `Inter` or a platform-appropriate sans-serif fallback.
- **Arabic:** `IBM Plex Sans Arabic` or `Noto Sans Arabic`.
- **Flutter:** Bundle the selected font files or use a maintained font package with consistent weights and offline support.
- Use the same font families across web and mobile where licensing and rendering permit.

### 3.2 Type scale

| Token | Size / line height | Typical use |
|---|---|---|
| `display` | 36 / 44 px | Rare campaign headline, not default page heading |
| `h1` | 30 / 38 px | Page title |
| `h2` | 24 / 32 px | Major section title |
| `h3` | 20 / 28 px | Card or section title |
| `h4` | 18 / 26 px | Subsection title |
| `body.large` | 16 / 24 px | Introductory or prominent body text |
| `body` | 14 / 22 px | Default interface text |
| `body.small` | 13 / 20 px | Supporting content |
| `label` | 12 / 16 px | Form labels and compact metadata |
| `caption` | 11 / 16 px | Secondary metadata only; never critical instructions |

Use font weight 400 for body copy, 500 for controls and product names, 600 for headings, and 700 sparingly for prices or strong emphasis. Avoid too many different weights on a single screen.

### 3.3 Typography rules

- Use tabular numerals for prices, quantities, analytics, and transaction references.
- Prices must have an explicit currency label or a consistently understood `ج.م.` / `EGP` format.
- Keep line lengths readable; avoid full-width paragraphs on desktop.
- Do not render Arabic and English translations simultaneously unless the user explicitly requests bilingual display.
- Support Arabic shaping, punctuation, mixed-direction product identifiers, phone numbers, email addresses, SKU values, and currency values.
- In RTL, check punctuation and numbers in mixed Arabic/Latin strings carefully.

---

## 4. Layout, spacing, shape, and elevation

### 4.1 Spacing scale

Use a 4 px base unit.

| Token | Value |
|---|---:|
| `space.1` | 4 px |
| `space.2` | 8 px |
| `space.3` | 12 px |
| `space.4` | 16 px |
| `space.5` | 20 px |
| `space.6` | 24 px |
| `space.8` | 32 px |
| `space.10` | 40 px |
| `space.12` | 48 px |
| `space.16` | 64 px |

### 4.2 Content widths and page padding

- **Mobile:** 16 px horizontal padding; 20 px on spacious screens when appropriate.
- **Tablet:** 24 px.
- **Desktop:** 24–32 px default page padding; use a centered max-width for editorial pages.
- **Catalog and dashboards:** Allow wider working areas; avoid unnecessarily narrow centered layouts.
- **Forms:** Use a readable max-width rather than stretching inputs across a wide desktop viewport.
- **Product grids:** Adjust columns according to actual available width and minimum card width, not a fixed column count for all screens.

### 4.3 Shape tokens

| Token | Value | Usage |
|---|---:|---|
| `radius.xs` | 4 px | Tiny chips and compact elements |
| `radius.sm` | 6 px | Inputs, compact controls |
| `radius.md` | 10 px | Standard buttons and panels |
| `radius.lg` | 14 px | Feature panels and product media |
| `radius.xl` | 20 px | Occasional campaign surface |
| `radius.pill` | 999 px | Pills and avatar shapes only |

Avoid rounding every container into a pill or using oversized radii on dense tables. A crisp, practical interface should feel closer to a well-designed retail tool than a collection of floating cards.

### 4.4 Borders and shadows

- Prefer borders and surface contrast over shadows.
- Use a low, subtle shadow only for menus, popovers, sticky overlays, and elevated mobile sheets.
- Do not give every product card a shadow.
- Avoid glassmorphism and blurred backgrounds for core commerce UI.
- Keep dividers subtle but visible in both themes.

### 4.5 Responsive breakpoints

Use the following as design targets; implementation may use framework conventions consistently.

| Name | Width | Expected behavior |
|---|---:|---|
| `xs` | 0–479 px | Small phones; single-column forms and compact product grids |
| `sm` | 480–767 px | Large phones; flexible grid, mobile navigation |
| `md` | 768–1023 px | Tablets; collapsed desktop navigation, optional filter drawer |
| `lg` | 1024–1279 px | Standard desktop; full dashboard navigation |
| `xl` | 1280–1535 px | Wide desktop; expanded catalog/dashboard |
| `2xl` | 1536 px+ | Very wide layouts; constrain text, not operational data |

Use content-driven breakpoints when a component stops fitting. Test at narrow Android widths, common iPhones, tablets, 1366 px desktop, and wide displays.

---

## 5. Iconography, imagery, and illustration

### 5.1 Icons

- Use one coherent outline icon family, such as Lucide, across web and Flutter.
- Keep most icons at 18–20 px in controls and 22–24 px in primary navigation.
- Icons must have accessible labels when their meaning is not obvious from adjacent text.
- Do not mix emoji, filled icons, outlined icons, and multiple icon packs in the same interface.
- Avoid using icons as decoration where a simple label is clearer.
- In RTL, directional icons such as back, forward, breadcrumbs, and previous/next must reflect the reading direction. Universal icons such as search, cart, and location generally do not flip.

### 5.2 Product photography

- Prioritize genuine product imagery supplied by merchants.
- Use a neutral product-image background where possible; do not recolor products to match the brand.
- Product listing cards should use consistent image boxes and `contain` for isolated product images.
- Use `cover` for contextual market photography, store banners, and campaign images.
- Provide a graceful missing-image placeholder; do not use a random unrelated stock photo.
- Keep image compression, responsive sizes, and lazy loading in mind.
- On merchant upload, show crop/preview and validation feedback before publishing.
- Preserve aspect ratios and avoid stretching.

### 5.3 Market and store imagery

- Prefer authentic, licensed photographs of Egyptian commercial streets, storefronts, signs, and products.
- Do not fabricate merchant storefronts or imply that a shop has been verified if it has not.
- Use real market context to differentiate the platform from a generic catalog.
- If authentic imagery is unavailable, use a neutral map illustration or typographic treatment rather than fake storefront photography.

---

## 6. Motion and interaction

### 6.1 Motion principles

- Motion should explain state changes, hierarchy, or navigation—not decorate empty space.
- Default short transitions: 120–180 ms.
- Menus, drawers, and sheets: 180–240 ms.
- Avoid large parallax effects, constant animated gradients, bouncing elements, and long page-entry animations.
- Honor reduced-motion settings on web and mobile.
- Do not delay task completion with animation.

### 6.2 Interaction states

Every interactive component must define:

- Default
- Hover (where a pointer exists)
- Pressed
- Keyboard focus
- Selected/active
- Disabled
- Loading
- Success
- Error

Use optimistic updates only where rollback is clear and safe. Inventory, payment, order status, commission, and settlement changes must reflect confirmed server state.

### 6.3 Feedback

- Use inline validation for forms.
- Use toast/snackbar messages for brief outcomes, not as the only record of a serious transaction.
- Use persistent status banners for unresolved payment or verification issues.
- Provide empty states with a clear next action.
- Confirm irreversible or financially meaningful actions.
- Do not show a success state until the server confirms the action.

---

## 7. Global navigation and information architecture

### 7.1 Shared concepts

The core product hierarchy is:

`Country → Governorate/City → Market/District → Store → Listing/Offer → Order`

Products may be linked to a shared canonical product record, but each merchant offer remains independently priced, stocked, and managed.

### 7.2 Customer web navigation

Desktop primary navigation should prioritize:

1. Brand/home
2. Markets
3. Categories
4. Search
5. Offers
6. Account
7. Favorites
8. Cart

Use a clear search field with suggestions for products, stores, and markets. Do not overload the header with every category. A market-specific page should retain its market context in breadcrumbs and filters.

Mobile web navigation may use a compact header and a bottom navigation bar for high-frequency destinations: Home, Markets/Search, Favorites, Orders, Account. The cart remains visible in the header or a clearly discoverable action.

### 7.3 Customer Flutter navigation

Recommended bottom navigation:

- Home
- Explore
- Favorites
- Orders
- Account

Search should be prominent in the Home and Explore experiences. The cart icon and item count should be visible without competing with bottom navigation. Preserve navigation state when users return from product details or filters.

### 7.4 Merchant app navigation

Recommended bottom navigation:

- Overview
- Orders
- Products
- Finance
- Store

A prominent add-product action should be available from Products and the Overview screen. Avoid placing settings, support, notifications, and every secondary action in the bottom bar; use a profile/menu area.

### 7.5 Merchant web dashboard navigation

Use a persistent sidebar on desktop with grouped sections:

- Overview
- Orders
- Products & Inventory
- Promotions
- Store profile
- Finance & Settlements
- Reports
- Staff & Permissions
- Settings

On tablet, the sidebar may collapse to icons with accessible tooltips. On mobile web, use a drawer and prioritize tasks rather than trying to reproduce the desktop sidebar.

### 7.6 Admin dashboard navigation

- Overview
- Markets & Locations
- Merchants & Stores
- Catalog & Categories
- Listings & Moderation
- Orders & Fulfillment
- Payments & Refunds
- Commissions & Settlements
- Customer Support & Disputes
- Reviews & Reports
- Analytics
- Roles, Audit Logs & Settings

Admin screens must emphasize traceability and safe operation. Destructive actions require clear confirmation and must show the affected entity.

---

## 8. Shared component system

Create reusable components with documented props, states, and accessibility behavior. Avoid duplicating near-identical versions between screens.

### 8.1 Buttons

Variants:

- **Primary:** Dark ink background with light text in light theme; lime background with dark text in dark theme.
- **Secondary:** Neutral surface, clear border.
- **Tertiary/Ghost:** No prominent container; for low-priority actions.
- **Destructive:** Danger semantic color, with explicit confirmation for irreversible actions.
- **Icon button:** Fixed target size, tooltip on desktop, semantic accessible label.
- **Link button:** For navigation styled as text.

Rules:
- Minimum target size 44×44 CSS px where practical; never below WCAG target-size requirements without a valid exception.
- Include visible focus.
- Disable duplicate submissions while a request is in progress.
- Loading buttons retain their label where possible and expose busy state.
- Do not use lime as the text color on a white background for small text.

### 8.2 Inputs and forms

Support text, number, price, search, phone, password, select, multi-select, date/time, checkbox, radio, toggle, textarea, image upload, and address/location controls.

Rules:
- Every field has a persistent label; placeholder text is not a label.
- Show required status and constraints before submission.
- Put validation feedback next to the field and summarize form-level errors when helpful.
- Preserve valid input after server errors.
- Use locale-appropriate number and date display, while sending normalized values to the API.
- Never silently transform a merchant's entered price or stock quantity.
- Phone input must support Egyptian phone formats and international prefixes where relevant.
- Price fields must clearly indicate EGP.
- Avoid very long forms; use progressive sections or steps for onboarding.

### 8.3 Search

- Distinguish product, store, and market search results.
- Provide recent searches and useful suggestions only when available.
- Support Arabic and English queries; handle reasonable spelling variations and mixed scripts.
- Show active filters as removable chips.
- Preserve search query and filters when opening a result and returning.
- Debounce remote requests and show loading feedback.
- Provide a useful no-results state with suggestions to remove filters or try alternate terms.
- Do not display fake search counts or pretend inventory is live if freshness is unknown.

### 8.4 Product cards

A product card may contain:

1. Product image
2. Product name
3. Brand/model when available
4. Current price
5. Previous price and discount when valid
6. Store name
7. Market/location label
8. Stock/availability label with freshness context
9. Warranty or pickup/delivery details when meaningful
10. Favorite action

Rules:
- Price and product name are more prominent than decorative badges.
- Show one or two useful badges, not a stack of pills.
- Avoid inconsistent card heights where practical, but do not truncate essential product identifiers.
- On comparison pages, use aligned price and offer information.
- Do not imply identical products are interchangeable if model, condition, warranty, or variant differs.

### 8.5 Store and market cards

Market cards should convey the market name, specialty, city/location, and a genuine image or map representation. Store cards should show store name, market, distance when location permission and data support it, verification status, and useful availability information.

Do not present ratings, delivery times, distances, or opening status unless the system has a valid source for them.

### 8.6 Data tables

Used primarily in merchant and admin web dashboards.

- Support sortable columns where sorting is meaningful.
- Use sticky headers for long tables when helpful.
- Keep row height compact but comfortable.
- Place primary row action consistently.
- Use bulk actions only when selection and consequences are clear.
- Provide search, filters, pagination, and empty/loading/error states.
- On narrow screens, convert rows to structured stacked records or allow deliberate horizontal scrolling; do not compress text until unreadable.
- Ensure keyboard access and screen-reader table semantics.

### 8.7 Status badges

Standardize labels and semantic mappings for:
- Draft
- Pending review
- Active
- Paused
- Rejected
- Out of stock
- Low stock
- Payment pending
- Paid
- Processing
- Ready for pickup
- Shipped / Out for delivery
- Completed
- Cancelled
- Refunded / Partially refunded
- Settlement pending
- Settled
- Verification required / Verified / Rejected

Status labels must match backend enums and translations. Never use color alone to convey the state.

### 8.8 Dialogs, drawers, and bottom sheets

- Use dialogs for focused confirmations or short forms.
- Use drawers for filters, contextual details, and desktop side workflows.
- Use mobile bottom sheets for short contextual tasks only.
- Preserve entered values if the user closes a non-destructive form accidentally.
- Trap focus appropriately, restore focus on close, and support Escape/back behavior.
- Avoid nested modals.

### 8.9 Notifications and feedback

- Toasts: brief success/failure feedback.
- Inline banners: important persistent issues.
- Notification center: durable event history.
- Order and payment screens: authoritative transaction status.
- Push notification content must not expose sensitive data on a locked device.

---

## 9. Customer website — page-by-page requirements

### 9.1 Home page

Purpose: help users begin with a market, product, category, or current offer.

Structure:
1. Compact header with search, markets, account, favorites, and cart.
2. Location/market discovery entry point, without requiring location permission.
3. A restrained featured-market section featuring actual commercial districts.
4. Category shortcuts based on validated catalog taxonomy.
5. Popular or recently updated offers, with truthful freshness.
6. Promotional section only when real promotions exist.
7. Nearby stores only when location is available and the user consents, with a manual alternative.
8. Useful editorial/context block explaining how the marketplace connects real shops to shoppers.
9. Footer with help, policies, merchant registration, and contact details.

Avoid:
- A generic centered hero with two giant CTAs.
- A three-column row of generic icon benefits.
- Fake testimonials, inflated metrics, or invented “trending” data.
- Multiple competing carousels.
- Showing an enormous product catalog before helping the user select a market.

### 9.2 Markets directory

- Search markets by name, specialty, city, and category.
- Filter by governorate/city and market type.
- Market cards show market name, specialty, location, and number of active participating stores only if accurate.
- Offer list and map views where the underlying location data is reliable.
- Provide an explicit empty state when a city or specialty has not launched yet.
- Keep future markets discoverable only if clearly marked as coming soon; do not imply live merchant coverage.

### 9.3 Market detail page

- Market title, area/location, specialty, and concise explanation.
- Market-specific search that scopes results to the selected market.
- Categories available in that market.
- Participating stores and current offers.
- Optional map/list switch with accessible list alternative.
- Practical information such as opening hours only when maintained and verified.
- Breadcrumbs and a persistent market context when browsing its products.
- Clear messaging that platform participation does not imply every shop in the physical market is listed.

### 9.4 Category listing/search results

- Search term and result context.
- Filters for price, brand, condition, availability, warranty, store, market, pickup/delivery, and relevant category attributes.
- Sort options: relevance, price low-high, price high-low, newest, discount where trustworthy.
- Desktop filters in a side panel; mobile filters in a drawer/bottom sheet with Apply and Clear actions.
- Display active filters, result count from the server, pagination or incremental loading, and clear no-results states.
- Preserve scroll position and query state when returning from a product.

### 9.5 Product details

- Product gallery with zoom/thumbnail controls and image alt text.
- Product title, brand/model, variant/condition, and identifiers when relevant.
- Current price, prior price only when valid, discount details, stock status, and availability freshness.
- Multiple merchant offers with price, store identity, market/location, warranty, fulfillment method, and offer-specific terms.
- Add-to-cart or purchase action when supported; otherwise clearly explain contact/reservation availability.
- Delivery/pickup information, return policy, seller information, and payment options.
- Technical specifications in a readable table or grouped definition list.
- Related items only when genuinely relevant.
- Reviews only after review functionality and moderation rules exist.

Never merge seller-specific warranties, prices, or stock into the canonical product description.

### 9.6 Store profile

- Store name, logo/image, verification state, market, address/map if available, and contact options allowed by policy.
- Products and current offers, search within store, categories, and stock status.
- Opening hours and delivery/pickup methods when maintained.
- A report-store action and transparent verification explanation.
- Do not expose personal merchant data beyond approved business profile fields.

### 9.7 Comparison

- Compare matching product models or clearly label variant differences.
- Align prices, seller, stock, warranty, condition, pickup/delivery, and last-updated information.
- Make the selected offer and purchase action obvious.
- On mobile, use a horizontally scrollable comparison with a visible first-column label or stacked comparison sections.
- Allow users to remove items and recover from an empty comparison state.
- Never imply a “best price” unless comparing equivalent items and available offers.

### 9.8 Cart

- Group items by merchant/store when order fulfillment and commission operate at seller level.
- Show item price, selected variant, quantity, stock validation, and removal/edit actions.
- Revalidate prices, stock, promotions, and delivery eligibility before checkout.
- Clearly indicate when different merchants have different pickup/delivery rules.
- Explain any item that becomes unavailable; never silently remove or substitute it.

### 9.9 Checkout

- Guest browsing is allowed; account requirements must be explained at the point of need.
- Collect only necessary contact, address, delivery/pickup, and payment information.
- Support saved addresses when signed in.
- Show merchant groups, delivery/pickup choices, item totals, discounts, delivery charges, and final total.
- Clearly state when an order is split across merchants or fulfillment groups.
- Display payment provider handoff clearly and return users to a trustworthy result page.
- Prevent duplicate submission and handle interrupted payment sessions.
- A browser/app return URL is not proof of payment; show confirmed backend payment status only.
- Provide accessible error recovery and preserve non-sensitive form state.

### 9.10 Order confirmation and order details

- Confirmation page only after the order has been created successfully.
- Show order reference, merchant grouping, item summary, payment status, fulfillment method, and next step.
- Explain that payment confirmation may take time if the provider has not confirmed it yet.
- Order details show a timeline with named states, timestamps, and merchant/customer actions.
- Cancellation/refund eligibility must come from business rules, not hardcoded UI assumptions.
- Provide support and dispute routes.

### 9.11 Account pages

- Profile and contact details.
- Addresses and location preferences.
- Orders and returns/refunds.
- Favorites and saved comparisons.
- Notification preferences.
- Language, theme, privacy, and security settings.
- Account deletion/export request entry points where required.
- Avoid asking users to repeat information already saved unless it needs confirmation.

### 9.12 Authentication pages

- Simple sign-in, registration, verification, password reset, and logout flows.
- Support phone-based flows if selected by the product; don't invent OTP capability before backend/provider implementation.
- Clearly distinguish customer and merchant onboarding while allowing an existing user to have appropriate multiple roles if business rules support it.
- Explain why verification is required and what data is used.
- Show loading, expiry, resend, rate-limit, and recovery states.

---

## 10. Flutter customer app — page-by-page requirements

The customer app shares the customer website's visual tokens and domain terminology but uses mobile-native patterns.

### 10.1 App shell

- Bottom navigation: Home, Explore, Favorites, Orders, Account.
- Search accessible from Home and Explore.
- Cart available from the top app bar or a persistent, discoverable control.
- Support Android system back behavior and iOS navigation expectations.
- Retain filter/search state when navigating between results and product details.

### 10.2 Home and Explore

- Market discovery first, with search always easy to find.
- Horizontal market/category rails only when they add discovery value; do not stack many scrolling rails.
- A small number of curated, data-backed sections.
- Pull-to-refresh only where refresh behavior is meaningful.
- Use shimmer/skeleton loading sparingly and match the final layout.
- Support empty/error/offline states with retry and useful fallback navigation.

### 10.3 Product and store screens

- Image gallery optimized for touch.
- Sticky bottom purchase action only if it does not obscure important content or system navigation.
- Offers and seller comparisons presented in a compact, readable layout.
- Use bottom sheets for short variant selection or filter tasks; avoid complex nested sheets.
- Product sharing through platform share sheets and valid deep links.
- Clearly explain out-of-stock, paused, or stale listings.

### 10.4 Cart and checkout

- Group cart lines by store.
- Support quantity editing, item removal, and stock/price revalidation.
- Use a step-based checkout only if it reduces cognitive load; otherwise use a clear single scrollable form.
- Use native keyboard types for phone, email, and numeric values.
- Preserve form progress through recoverable errors without storing sensitive payment data locally.
- Handle external payment-app/browser return and app lifecycle interruption.
- Never trust client-side totals, commission calculations, or payment status.

### 10.5 Orders and notifications

- Order list with status filters and clear empty state.
- Order detail timeline and merchant/fulfillment breakdown.
- Push notifications deep-link to the relevant order or product.
- Ask for notification permission at a meaningful moment, not on first launch without context.
- Respect notification preferences and avoid duplicate push/in-app alerts.
- Notification delivery is not proof that an order or payment succeeded.

### 10.6 Offline and low-connectivity behavior

- Cache safe, non-sensitive catalog and recently viewed content where useful.
- Show when cached information may be stale.
- Allow a merchant/customer to resume incomplete non-sensitive flows where safe.
- Do not allow offline purchase completion, stock reservation, or payment confirmation.
- Provide explicit retry states rather than silently failing.

---

## 11. Flutter merchant app — page-by-page requirements

The merchant app is an operations tool. Optimize for speed, clarity, and frequent use under imperfect connectivity.

### 11.1 Merchant onboarding

Steps:
1. Account creation/sign-in.
2. Merchant/business profile.
3. Store name, market, address, and optional map pin.
4. Contact and operating details.
5. Business verification information, if required.
6. Clear status page showing what can be used immediately and what requires review.

Allow merchants to create drafts/listings immediately according to platform policy. Do not block all listing creation merely because business verification is pending, unless risk rules explicitly require it. Distinguish draft, visible listing, verification pending, and restricted account states.

### 11.2 Overview

Prioritize operational work over vanity analytics:

- New orders requiring action.
- Low/out-of-stock listings.
- Listing moderation/verification issues.
- Sales and settlement summary for a clearly stated date range.
- Quick actions: Add product, Update stock, View orders.
- Recent activity with links to the underlying records.

Do not show invented sales graphs or metrics for a new store. Empty dashboards should explain the next useful action.

### 11.3 Product management

- Product list with search, category/status filters, stock and price.
- Add product action prominently available.
- Create/edit form supports title, description, category, brand, model/SKU, variants, price, stock, condition, warranty, images, and fulfillment details as applicable.
- Use camera/gallery selection, compression, progress, retry, and upload validation.
- Make save draft, publish, pause, and delete distinct actions.
- Explain whether listing is public, pending review, rejected, or restricted.
- Warn about unsaved changes.
- Support quick price/stock edits without reopening a long form.
- Support bulk import/export later; do not clutter the first release with nonfunctional controls.

### 11.4 Orders

- Default list prioritizes orders needing merchant action.
- Filters for status, date, and fulfillment.
- Order detail displays items, variants, customer-provided fulfillment details, payment state, expected actions, and event history.
- Actions such as accept, reject, mark preparing, ready for pickup, or dispatched must match the actual order state machine.
- Confirm rejection/cancellation and collect a reason where required.
- Never let the merchant mark an online payment as paid manually without a permitted reconciliation workflow.
- Provide clear distinction between customer cancellation request and confirmed cancellation.

### 11.5 Inventory

- Show stock quantity, low-stock threshold, reserved quantity if used, and available quantity.
- Explain stock changes and prevent negative inventory unless an explicit backorder rule exists.
- Record stock movements for auditability.
- Confirm bulk stock changes and summarize affected products.
- Show stale listing warnings when the merchant has not updated availability within the configured freshness window.

### 11.6 Promotions

- Create discount with clear start/end times, eligibility, limits, and affected listings.
- Preview the resulting customer-facing price.
- Validate that the discount does not produce an invalid price.
- Show scheduled, active, expired, paused, and rejected states.
- Make platform-funded and merchant-funded promotions distinguishable if both are introduced.

### 11.7 Finance and settlements

- Show gross merchandise sales, discounts, refunds, platform commission, payment-provider fees where known, adjustments, and net payable as separate figures.
- Label date ranges, settlement statuses, and currency.
- Provide transaction/settlement details and downloadable statements when supported.
- Clearly separate estimated balance from finalized payable balance.
- Explain the commission basis and link to the applicable policy.
- Never present a balance as withdrawable unless settlement eligibility is confirmed.

### 11.8 Store and staff settings

- Store profile, market, contact details, address/map pin, opening hours, fulfillment settings, and notification preferences.
- Staff invitations and role permissions only for authorized merchants.
- Show verification status and missing requirements.
- Provide account security and sign-out from all devices where supported.
- Keep destructive actions away from routine save controls.

---

## 12. Merchant web dashboard — requirements

The merchant web dashboard shares the merchant app's domain capabilities but takes advantage of desktop space for bulk work.

### 12.1 Dashboard shell

- Fixed or collapsible left navigation in LTR; mirrored appropriately for RTL.
- Top bar with store switcher if multiple stores are supported, global notifications, help, and account menu.
- Main content starts with a page title and the primary action.
- Do not add charts to every page.
- Use consistent page widths, table layouts, and filters.

### 12.2 Overview

- Operational action queue first.
- Sales/settlement metrics with date ranges and clear definitions.
- Recent orders, low-stock items, listing issues, and promotion status.
- Empty-state guidance when there is no activity.
- Avoid arbitrary percentages, decorative line charts, and metrics without a data source.

### 12.3 Product table and editor

- Table columns: product, SKU/variant, price, available stock, status, last updated, actions.
- Search and filters stay visible and easy to reset.
- Support pagination, bulk selection, export/import later, and responsive stacked rows.
- Editor uses grouped sections and a stable save action.
- Image manager supports reorder, remove, alt text where relevant, upload progress, and validation.
- Clearly distinguish canonical product data from merchant-specific listing fields.

### 12.4 Orders and fulfillment

- List view optimized for triage, with status and age.
- Order detail side panel or dedicated page with timeline and item/store breakdown.
- Make next valid action prominent.
- Display payment status and fulfillment status separately.
- Provide a printable or shareable order summary only where useful.
- Ensure keyboard operation for status menus, filters, tables, and dialogs.

### 12.5 Reports and finance

- Date-range filter, metric definitions, and export controls.
- Separate sales, refunds, commission, processing costs, and settlement totals.
- Charts must have labels, accessible summaries, and table alternatives.
- Reconcile displayed figures with backend reports; never compute financial truth solely in the browser.
- Avoid visualizations that imply precision unsupported by the data.

---

## 13. Admin dashboard — requirements

The admin UI is a controlled operations interface, not a marketing website.

### 13.1 Admin overview

Prioritize:
- Merchant verification queue.
- Listing moderation queue.
- Orders and payment exceptions.
- Refunds and disputes requiring action.
- Settlement/reconciliation exceptions.
- Abuse reports and platform health.

Aggregate charts are secondary to work queues. Use time windows and definitions on all metrics.

### 13.2 Markets and locations

- Create/edit governorates, cities/districts, markets, specialties, and location metadata.
- Prevent duplicate market records where possible.
- Support draft/published/archived market states.
- Show participating merchant counts only from actual data.
- Provide map and textual address controls where location data exists.
- Avoid deleting a market with dependent stores without an explicit migration/archive process.

### 13.3 Merchants and stores

- Search/filter by status, market, registration date, and verification state.
- Merchant detail includes stores, submitted documents/status, listing activity, order/financial summaries, and audit history.
- Verification actions require a reason and are audited.
- Suspending a merchant must clearly explain the consequences for listings, active orders, payouts, and customer communication.
- Restrict sensitive data by role.

### 13.4 Listing moderation

- Queue view with product images, merchant, market, price, category, and reason for review.
- Review detail supports approve, request changes, reject, or restrict where supported.
- Moderation actions record actor, timestamp, reason, and before/after values.
- Do not silently alter merchant prices or product claims.
- Distinguish content moderation from business verification.

### 13.5 Orders, payments, and disputes

- Search by order reference, payment reference, customer, merchant, and date subject to access controls.
- Show order, payment, refund, and fulfillment states separately.
- Expose provider references and webhook/reconciliation history to authorized staff.
- Financial corrections must use audited adjustment entries, not editing old transaction rows.
- Require confirmation and a reason for refunds, manual adjustments, or overrides.
- Never expose full card data or sensitive payment credentials.

### 13.6 Commission and settlement operations

- Commission rule management with effective dates, scope, and explicit calculation basis.
- Display the rule applied to historical orders.
- Settlement queue with amount, merchant, covered transactions, status, provider references, and exception details.
- Show gross, commission, fees, refunds, adjustments, and net values independently.
- Support reconciliation and idempotent reprocessing tools with strong authorization and audit logs.
- No action may rewrite a completed ledger entry; corrections are represented by compensating entries.

### 13.7 Roles, audit, and settings

- Least-privilege role assignment.
- Audit log with filters by actor, entity, action, date, and correlation/reference ID.
- Sensitive actions require confirmation and sometimes re-authentication.
- Never allow a UI permission check to replace backend authorization.
- Show when a user lacks permission rather than hiding all context without explanation.

---

## 14. Arabic RTL and English LTR

Localization is a structural requirement across all interfaces.

### 14.1 Direction

- Set document/app direction from the selected locale at the root.
- Use CSS logical properties (`margin-inline-start`, `padding-inline-end`, `inset-inline-start`) rather than hardcoded left/right styles.
- Flutter layouts should use direction-aware widgets and alignment, not manual mirroring of every component.
- Mirror directional navigation and progress icons; do not mirror brand marks, product imagery, maps, or universal symbols.
- Verify drawers, menus, sheets, breadcrumbs, tables, charts, and keyboard navigation in both directions.

### 14.2 Text behavior

- Display only the selected language for localized interface and product fields. Never show Arabic and English copies together by default.
- If a product lacks a translation, follow a documented fallback policy; label fallback only where it prevents confusion.
- Keep SKU, model numbers, URLs, email addresses, phone numbers, and transaction references readable in mixed-direction text using appropriate bidi isolation.
- Use locale-aware date, time, number, and currency formatting.
- Avoid concatenating translated fragments into sentences; use complete localized messages.
- Do not hardcode translated text inside Flutter widgets or Vue templates.

### 14.3 Arabic quality

- Use a suitable Arabic font and verify punctuation, ligatures, diacritics where present, and line height.
- Allow for Arabic text to be longer or shorter than English.
- Ensure price/quantity order is unambiguous.
- Check phone fields, OTPs, SKU fields, charts, numeric tables, and product specifications manually.
- Avoid tiny text and compressed line spacing in Arabic.

### 14.4 Localization test matrix

Test at minimum:
- English LTR / light
- English LTR / dark
- Arabic RTL / light
- Arabic RTL / dark
- Long Arabic product names
- Mixed Arabic and Latin model numbers
- Empty and error states
- Narrow phone screens
- Large system text and screen readers

---

## 15. Light and dark mode

- Light mode is the default for new users unless device/account preference specifies otherwise.
- Provide System / Light / Dark options in settings.
- Persist preference for signed-in users and locally for guests.
- Prevent a flash of the wrong theme during initial render.
- Use semantic tokens rather than separate hardcoded component colors.
- Ensure charts, maps, image placeholders, skeletons, inputs, overlays, and native system bars adapt to the theme.
- Do not simply invert colors.
- Validate all status colors and text contrast in both modes.
- Avoid neon glow effects in dark mode; the lime accent should remain crisp, not bloom across the interface.

---

## 16. Accessibility and inclusive design

Target **WCAG 2.2 AA** for web experiences and equivalent practical accessibility for Flutter apps.

Requirements:
- Sufficient text and non-text contrast.
- Keyboard navigation and visible focus on web.
- Correct headings, landmarks, labels, table semantics, and accessible names.
- Screen-reader announcements for validation, loading, cart changes, and important status updates.
- Meaningful alternative text for informative images; decorative images should be ignored by assistive technology.
- Do not use color as the sole indicator.
- Touch targets large enough for reliable use.
- Support text scaling without clipping or loss of functionality.
- Reduced-motion support.
- Accessible dialogs, menus, tabs, carousels, and bottom sheets.
- Error messages identify the issue and how to fix it.
- Authentication must not rely on memory puzzles or inaccessible interaction patterns.
- Avoid auto-playing video, flashing content, and unnecessary animation.
- Provide a non-map text alternative for location selection.

---

## 17. Trust, safety, and commerce clarity

- Verification badges must define what was verified; avoid a generic badge that implies a guarantee of all products.
- Show whether a listing's stock/price was recently confirmed where the system tracks freshness.
- Clearly distinguish advertised price, discounts, delivery fees, taxes/fees where applicable, and final checkout total.
- Never imply that the platform owns or directly fulfills a merchant's stock unless true.
- Show seller-specific warranty and return terms.
- Make sponsored/paid placement visibly distinguishable if introduced.
- Report-store and report-listing actions should be available without overwhelming the page.
- Do not expose private addresses, documents, phone numbers, or financial records to unauthorized users.
- Avoid dark patterns: no preselected optional add-ons, hidden fees, misleading countdown timers, or fake scarcity.
- Order status and payment status are separate concepts and must be displayed separately.

---

## 18. Loading, empty, error, and offline states

Every major page and reusable data component must have:

### Loading
- Preserve layout where possible to reduce layout shift.
- Use skeletons only when they resemble the eventual content.
- Disable duplicate submission and announce loading to assistive technologies.

### Empty
- Explain why the list is empty where possible.
- Offer the next useful action, such as adding a product, clearing filters, or exploring a market.
- Do not display empty charts with invented sample data in production.

### Error
- Explain what failed in plain language.
- Offer retry when retry is safe.
- Preserve valid form input.
- Do not expose stack traces, SQL errors, payment secrets, or internal provider payloads.

### Offline/connection lost
- Distinguish cached content from live data.
- Show a connection state when it affects the task.
- Queue only safe, retryable operations with idempotency.
- Never report a payment, order, stock update, or settlement as successful before server confirmation.

### Partial failure
- If one merchant's offers fail to load, preserve other valid results and explain the partial failure.
- If payment succeeds but the app return fails, recover the order state from the backend rather than asking the customer to pay again.

---

## 19. Product-specific UI states and business rules

UI must reflect authoritative server state for these areas:

- Merchant/store verification.
- Listing moderation and publication.
- Stock and listing freshness.
- Cart and checkout validation.
- Order lifecycle.
- Payment attempts and transactions.
- Refunds and chargebacks.
- Commission calculation and merchant settlement.

For financial screens:
- Use EGP consistently.
- Use integer piaster amounts internally and format for display at the UI boundary.
- Do not calculate final commission or merchant payable solely on the client.
- Show estimates as estimates.
- Label the time range and source of each total.
- Preserve transaction references for support and reconciliation.

For multi-merchant carts:
- Group items by store and explain separate fulfillment timelines or charges.
- Make partial availability and partial cancellation understandable.
- Avoid presenting a single “shipped” status when individual merchants have different states.

---

## 20. Performance and implementation guidance

### Web
- Use responsive images, lazy loading below the fold, and avoid unnecessary client-side bundles.
- Server-render public market, store, category, and product pages where useful for search discovery.
- Prevent layout shift by reserving image dimensions.
- Keep filters responsive and avoid full-page reloads where they disrupt user context.
- Test low-end Android devices and constrained networks.

### Flutter
- Use a shared design-token layer and reusable UI components.
- Separate presentation, state management, repositories/API clients, and domain models.
- Handle loading/error/data states explicitly.
- Use secure storage for tokens and never store secrets in the app bundle.
- Compress images and upload with progress and retry.
- Handle lifecycle changes around payment handoff and app restoration.
- Use deep links with validated identifiers and authorization checks.

### Shared
- Treat the API as the source of truth for pricing, inventory, order state, permissions, and financial calculations.
- Use a consistent date/time and currency policy.
- Provide stable empty/loading/error components.
- Do not ship controls that appear functional but have no implemented behavior.
- Do not use hardcoded production data to fill dashboard space.

---

## 21. Suggested design-system implementation structure

### Vue web

```text
resources/js/
├── components/
│   ├── ui/
│   │   ├── Button.vue
│   │   ├── Input.vue
│   │   ├── Select.vue
│   │   ├── Dialog.vue
│   │   ├── Drawer.vue
│   │   ├── Badge.vue
│   │   ├── DataTable.vue
│   │   ├── EmptyState.vue
│   │   ├── LoadingState.vue
│   │   └── ErrorState.vue
│   ├── commerce/
│   │   ├── ProductCard.vue
│   │   ├── StoreCard.vue
│   │   ├── MarketCard.vue
│   │   ├── PriceDisplay.vue
│   │   └── StockStatus.vue
│   └── navigation/
├── layouts/
├── pages/
├── composables/
├── localization/
├── styles/
│   ├── tokens.css
│   ├── themes.css
│   └── typography.css
└── types/
```

### Flutter apps

```text
apps/
├── customer/
│   └── lib/
│       ├── app/
│       ├── core/
│       │   ├── theme/
│       │   ├── localization/
│       │   ├── networking/
│       │   ├── routing/
│       │   └── widgets/
│       └── features/
│           ├── home/
│           ├── markets/
│           ├── search/
│           ├── products/
│           ├── cart/
│           ├── checkout/
│           ├── orders/
│           └── account/
└── merchant/
    └── lib/
        ├── app/
        ├── core/
        └── features/
            ├── onboarding/
            ├── overview/
            ├── products/
            ├── inventory/
            ├── orders/
            ├── promotions/
            ├── finance/
            └── store_settings/
```

Use shared Dart packages for theme tokens, localization utilities, networking conventions, and genuinely common widgets. Keep customer and merchant flows separate to avoid coupling their navigation and permissions.

---

## 22. Definition of done for UI implementation

A page or component is not complete until:

- It follows semantic design tokens in light and dark themes.
- It works in English LTR and Arabic RTL.
- It adapts to target screen sizes and large text.
- Its loading, empty, error, disabled, and success states are designed.
- All visible controls perform their stated action.
- Keyboard and screen-reader behavior is considered.
- It uses real API data or clearly identified development fixtures.
- It does not fabricate reviews, ratings, merchant counts, stock, discounts, or analytics.
- It has no overflow, clipped Arabic text, or unusable table/form layout.
- It has been tested for duplicate submissions and recoverable failures where relevant.
- Sensitive and financial actions show clear consequences and use backend-confirmed results.
- Product imagery preserves aspect ratio and has a deliberate fallback.
- Automated tests cover critical interactions and responsive behavior.

---

## 23. Anti-patterns to avoid

Do not:
- Use the same centered hero layout on every landing page.
- Put every content group in a rounded card.
- Fill the home page with generic feature icons, testimonials, or fake metrics.
- Use gradients, glass effects, and neon glows as default styling.
- Show multiple carousels stacked vertically.
- make the customer marketplace look like the merchant dashboard.
- Make the merchant dashboard a marketing landing page.
- Hide important product price, seller, or stock details under decorative elements.
- Display Arabic and English copies together by default.
- Hardcode left/right CSS values that break RTL.
- Use color alone for statuses or clickable icons without labels.
- Invent listing counts, live stock, ratings, sale prices, or store verification.
- Treat a payment redirect as confirmed payment.
- Show disabled controls with no explanation.
- Add charts or features solely to make a page look full.
- Ship placeholder buttons, fake links, or nonfunctional filters.
- Overuse sticky bars that cover content or system navigation.
- Optimize only for high-end desktop screens.

## 24. Design direction summary

The Electric Lime system should combine:
- A restrained lime accent and charcoal brand ink.
- Clean neutral commerce surfaces.
- Strong typography and clear price hierarchy.
- Authentic market and merchant photography.
- Practical, dense merchant tools.
- Distinct customer and merchant navigation.
- Complete Arabic RTL and English LTR support.
- Light-first defaults with a carefully tuned dark theme.
- Accessible interaction states and trustworthy commerce messaging.

The intended result is a recognizable digital marketplace rooted in Egypt's real commercial districts—not a generic template with a neon accent.
