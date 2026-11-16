# Merchant Portal — Complete Workspace Specification

**Route prefix:** `/merchant` · **Audience:** Small Retailers, Store Owners & Branch Staff · **Theme:** Shaabyati Midnight Navy (`#0E1B2E`) & Shaabi Orange (`#E89725`)

---

## 1. Portal Architecture & Navigation

The Merchant Portal is an approachable operational workspace designed for physical retailers in Egyptian shopping districts (e.g. Abdel Aziz Street, Cairo). It prioritizes immediate order fulfillment, fast catalog offer creation, atomic stock tracking, store readiness, and transparent settlement finances.

### Navigation Structure
- **Web Sidebar:**
  - Executive: Overview (`/merchant`), Onboarding Checklist (`/merchant/onboarding`)
  - Catalog & Stock: Products & Offers (`/merchant/products`), Add Product (`/merchant/products/create`), Moderation Feedback (`/merchant/listing-reviews`), Branch Inventory (`/merchant/inventory`)
  - Order Fulfillment: Orders Queue (`/merchant/orders`)
  - Marketing & Presence: Storefront Profile (`/merchant/storefront`), Physical Branches (`/merchant/stores`), Promotions (`/merchant/promotions`), Customer Questions (`/merchant/customer-questions`)
  - Finance & Analytics: Financial Overview (`/merchant/finance`), Transactions (`/merchant/finance/transactions`), Settlements (`/merchant/finance/settlements`), Store Analytics (`/merchant/analytics`)
  - Administration: Team Members (`/merchant/team`), Store Settings (`/merchant/settings`), Notifications (`/merchant/notifications`), Support Tickets (`/merchant/support`), Profile (`/merchant/profile`)
- **Mobile Bottom Navigation (Flutter & Responsive Web):**
  - `Home` · `Products` · `Orders` · `Store` · `More`

---

## 2. Screen Specifications

### M-01 — Overview (`/merchant`)
- **Purpose:** Central daily command dashboard for store owners and branch managers.
- **Contents:**
  - Today's Action Queue: Unfulfilled paid orders, low-stock alerts, rejected listing correction alerts.
  - Readiness Status: Business KYC status, Payment capability status, Storefront public visibility indicator.
  - Sales Summary: Today's paid sales (EGP), week-to-date orders count, active catalog listings count.
  - Quick Store Switcher: Active physical branch selector with district indicator (e.g., Abdel Aziz Street Branch).
- **Actions:** Quick links to fulfill orders, add new product, restock inventory, switch active branch, view verification steps.

### M-02 — Onboarding & Readiness Checklist (`/merchant/onboarding`)
- **Purpose:** Guide new merchants through the five independent steps required for full marketplace operation.
- **Contents:**
  1. *Business Identity:* Legal entity name, registration number, contact person.
  2. *First Store Profile:* Physical location in commercial district, address, map pin, opening hours.
  3. *First Catalog Listing:* Minimum of 1 approved, published product listing.
  4. *KYC Verification:* Upload Commercial Registry (السجل التجاري), Tax Card (البطاقة الضريبية), National ID.
  5. *Payment Activation:* Payout bank account (IBAN) or Vodafone Cash merchant wallet for settlements.
- **Actions:** Step-by-step wizard, document uploader, resume progress, view rejection reasons with correction guidelines.

### M-03 — Orders List (`/merchant/orders`)
- **Purpose:** Manage customer suborders requiring physical preparation, packing, and dispatch.
- **Contents:** Order ID, Creation time, Customer name, Branch, Line items summary, Suborder total (EGP), Payment state (Paid via Gateway, Cash on Delivery), Fulfillment status (New/Pending, In Preparation, Ready for Pickup, Handed to Courier, Completed, Cancelled).
- **Actions:** Filter by status, date, and branch; open order details; print packing slip; batch mark ready for pickup.

### M-04 — Order Detail & Fulfillment Actions (`/merchant/orders/{id}`)
- **Purpose:** Step-by-step fulfillment of an individual customer order.
- **Contents:** Order details, item specifications, immutable price snapshot, customer delivery address or pickup note, status timeline, delivery courier assignment, cancellation/refund policy constraints.
- **Actions:** Accept order, mark "In Preparation", mark "Ready for Pickup", hand over to delivery rider with verification code, initiate reasoned cancellation (subject to merchant cancellation policy).

### M-05 — Products & Listings (`/merchant/products`)
- **Purpose:** Manage the merchant's catalog offers listed against shared canonical products.
- **Contents:** Product thumbnail, Title (AR/EN), Brand, Model, Merchant SKU, Offered price (EGP), Stock on hand, Condition (New, Open Box, Refurbished), Moderation status (Draft, Pending Review, Approved, Changes Required, Suspended), Publication toggle.
- **Actions:** Search by title/SKU, filter by status, open editor, safe bulk price/stock update, archive listing.

### M-06 — Add Product / Catalog Search (`/merchant/products/create`)
- **Purpose:** Find an existing canonical product or propose a new product for the platform catalog.
- **Contents:** Unified search bar (search by product name, model number, brand, or barcode/EAN). Live search results showing canonical platform items with existing offers count.
- **Actions:**
  - *If found:* Click "Sell this product" to open the listing offer editor pre-filled with canonical data.
  - *If not found:* Click "Propose new product" to submit new product details and photos for platform review.

### M-07 — Listing Offer Editor (`/merchant/products/{id}/edit` & `/create`)
- **Purpose:** Set the merchant's commercial terms for a product.
- **Contents:** Canonical product preview, Merchant selling price (EGP), Available stock quantity, Store branch assignment, Seller SKU, Condition selector, Warranty terms (Months, Warranty Provider), Merchant-specific product images, Promotional sale price & date range.
- **Actions:** Save draft, submit for platform moderation review, preview how the offer appears on customer product page.

### M-08 — Listing Moderation Feedback (`/merchant/listing-reviews`)
- **Purpose:** Review feedback from platform administrators on rejected or flagged offers.
- **Contents:** Listing title, Submission date, Review outcome (Approved, Rejected, Suspended), Reviewer feedback notes, Required corrections (e.g. "Price exceeds MSRP by 200%", "Images contain watermarks").
- **Actions:** Edit listing offer, replace flagged photos, resubmit for expedited review.

### M-09 — Branch Inventory (`/merchant/inventory`)
- **Purpose:** Real-time stock control across physical stores.
- **Contents:** SKU, Product title, Store branch, Available stock, Reserved stock (locked in pending checkouts), Low-stock threshold alert, Last updated timestamp.
- **Actions:** Quick inline stock adjustment with required reason code (Restock from supplier, Store counter sale, Damaged goods, Inventory recount), export stock sheet.

### M-10 — Inventory Movement History (`/merchant/inventory/{listing}/history`)
- **Purpose:** Immutable audit trail of every stock change for a listing.
- **Contents:** Timestamp, Movement type (Order Reservation, Order Completion, Order Cancellation Restock, Manual Adjustment, Return), Quantity change (+/-), Resulting balance, Operator identity, Reason note.
- **Actions:** Filter by date and movement type, export CSV audit report.

### M-11 — Promotions & Discounts (`/merchant/promotions`)
- **Purpose:** Create store promotions and seasonal discounts compliant with Egyptian consumer protection regulations.
- **Contents:** Promotion title, Eligible listings, Discount mechanic (Percentage off, Fixed EGP reduction), Real historical base price validation, Start and end dates, Performance metrics (Units sold, Additional revenue).
- **Actions:** Create promotion, pause active promotion, evaluate promotion ROI.

### M-12 — Storefront Profile (`/merchant/storefront`)
- **Purpose:** Manage the merchant's public branded presence on the marketplace.
- **Contents:** Store name (AR/EN), About description, Logo, Storefront hero cover photo, Social links, Official phone and WhatsApp contact, Operating hours, Customer reviews overview.
- **Actions:** Edit details, upload high-resolution media, preview public storefront in both Arabic and English.

### M-13 — Stores & Physical Branches (`/merchant/stores`)
- **Purpose:** Multi-branch management within commercial districts.
- **Contents:** List of physical branches: Branch name, Market district (e.g. Abdel Aziz Street), Street address line, Floor/Shop number, Map pin coordinates, Active stock count, Branch manager.
- **Actions:** Add new physical store, edit branch address/hours, assign staff to branch, toggle branch active status.

### M-14 — Customer Questions (`/merchant/customer-questions`)
- **Purpose:** Inquiries from shoppers about product specifications, stock availability, and branch directions.
- **Contents:** Question thread, Customer name, Linked product listing, Timestamp, Response state (Pending, Answered).
- **Actions:** Reply to question, publish FAQ on listing page, report abusive inquiries.

### M-15 — Finance Overview (`/merchant/finance`)
- **Purpose:** Clear financial accounting distinguishing sales, fees, and payouts.
- **Contents:**
  - Gross Paid Sales (EGP)
  - Platform Commission Deductions (EGP)
  - Payment Gateway Processing Fees (EGP)
  - Net Merchant Payable Balance (EGP)
  - Paid-Out Settlements (EGP)
  - Pending Settlement Balance (EGP)
- **Actions:** Date range filtering, filter by branch, download financial statement.

### M-16 — Transactions Ledger (`/merchant/finance/transactions`)
- **Purpose:** Itemized financial record of every transaction touching the merchant balance.
- **Contents:** Transaction ID, Linked Order number, Transaction type (Order Credit, Commission Debit, Gateway Fee Debit, Refund Deduction, Settlement Payout), Amount (EGP), Net balance impact, Timestamp.
- **Actions:** Search by order number, filter by transaction type, export accounting ledger.

### M-17 — Settlements & Payouts (`/merchant/finance/settlements`)
- **Purpose:** Track periodic payout disbursements to the merchant bank account.
- **Contents:** Settlement ID, Settlement cycle period, Included orders count, Net payout amount (EGP), Bank transfer / Wallet reference number, Status (Pending, Dispatched, Confirmed by Bank).
- **Actions:** View settlement summary, download official tax-compliant billing statement.

### M-18 — Settlement Dossier (`/merchant/finance/settlements/{id}`)
- **Purpose:** Drill-down into a single settlement batch.
- **Contents:** Complete itemized list of orders included in this settlement, fees deducted per order, customer returns deducted, net bank transfer confirmation advice.
- **Actions:** Export PDF statement, raise inquiry with platform finance team.

### M-19 — Store Analytics (`/merchant/analytics`)
- **Purpose:** Actionable data to grow retail sales.
- **Contents:** Sales velocity, Top 10 selling products, High-demand out-of-stock items, Store page views, Cart conversion rate, Peak shopping hours on commercial streets.
- **Actions:** Filter by time range and category, export sales reports.

### M-20 — Team & Staff Access (`/merchant/team`)
- **Purpose:** Manage staff members and branch access.
- **Contents:** Member name, Phone number, Email, Role (Owner, Store Manager, Order Fulfillment Staff), Assigned branches, Active status.
- **Actions:** Invite team member via phone/email, assign branch permissions, revoke access.

### M-21 — Business & Store Settings (`/merchant/settings`)
- **Purpose:** Configure store policies, notifications, and preferences.
- **Contents:** Default return policy window, Notification channels (SMS, WhatsApp, Email, Web push for new orders), Default language (AR/EN).
- **Actions:** Update preferences, test notification delivery.

### M-22 — Notifications Center (`/merchant/notifications`)
- **Purpose:** Feed of operational alerts and customer activity.
- **Contents:** New order alerts, Payment confirmation, Low-stock alerts, Listing moderation outcomes, KYC verification updates, Settlement payout notifications.
- **Actions:** Mark as read, filter by priority, click to open corresponding action screen.

### M-23 — Merchant Support (`/merchant/support`)
- **Purpose:** Direct communication channel with platform operations.
- **Contents:** Support ticket list, Ticket category (Product catalog issue, Payment discrepancy, Order exception, Technical bug), Status, Message history thread.
- **Actions:** Create new ticket, reply to operational staff, attach photo/document evidence.

### M-24 — Profile & Security (`/merchant/profile`)
- **Purpose:** Personal user account settings.
- **Contents:** Personal name, Mobile phone, Email, Password update, Two-factor authentication (SMS OTP), Active login sessions.
- **Actions:** Update contact info, enable 2FA, terminate other active sessions.



---

## Implementation Reality & Feature Status (As of Nov 2026 · Commit `6fba5cc`)

> The `/merchant/*` portal currently registers **`72` routes** (EN default + `/ar/*` localized mirrors), gated by `auth` (and `RedirectIfMerchantVerified` on `/merchant/onboarding/*`).

### Implemented Merchant Features (`routes/merchant.php`)

1. **Onboarding Hub (`OnboardingWebController`):**
   - `/merchant/onboarding`, `/business`, `/store`, `/listing`, `/verification`.
2. **Operational Dashboard (`DashboardController`):**
   - `/merchant/dashboard` — KPIs scoped to active store (`HasActiveStore` concern) plus `MerchantFinancialLedger` revenue & COD debt metrics.
3. **Multi-Store Branch Management (`StoreController`):**
   - `/merchant/stores` (`index`, `create`, `store`, `edit`, `update`, `POST /merchant/stores/{store}/switch`) supporting multiple branches & session active store switching.
4. **Full Product & Offer Engine (`ProductController`):**
   - `/merchant/products`, `/create` (`storeNewProduct`), `/claim`, `/{listing}/edit`, `PUT /{listing}`, **`/{listing}/duplicate` (Offer Duplication)**, `catalog-search`, `subcategories/{category}`, `category-attributes/{category}`.
   - Supports **Method A (Create New & Propose)** and **Method B (Claim Canonical Catalog)**, **Copy-on-Write product isolation** (mutating product/variant details on a shared canonical item clones into a merchant-owned record), **bilingual Color Swatch Engine** (`colors` JSON + variant `color`/`hex`), and **dynamic Category Attributes**.
5. **Inventory Audit Views (`InventoryController`):**
   - `/merchant/inventory` (`index`) and `/merchant/inventory/{listing}/history` (`history`) — read-only stock listing & `InventoryMovement` history (quantities are updated through `/merchant/products/{listing}/edit` or API).
6. **Orders, 6-Digit Delivery OTP & Disputes (`OrderController` + `OrderFulfillmentService`):**
   - `/merchant/orders` (`index`, `show`), `POST /{suborder}/status`, `POST /{suborder}/verify-delivery-otp` (verifies hashed 6-digit customer OTP), `POST /disputes/{refundRequest}/respond`.
7. **Financial Ledger (`FinanceController`):**
   - `/merchant/finance` — displays immutable `MerchantFinancialLedger` entries tracking **COD Commission Debt** (`CommissionObligation`) vs **Online Order Credits** (`OrderCredit`) under hierarchical `PlatformCommissionConfig` (`5%` default).

### Planned / Not Yet Implemented in `/merchant`
- Promotions & flash sales UI (`M-11`)
- Customer Q&A UI (`M-14`)
- Merchant Analytics (`M-19`)
- Team Members / Staff permissions web UI (`M-20`)
- Bulk CSV/Excel import wizard (`MW-09`)
- Notifications center (`M-22`) & Merchant Support tickets (`M-23`)
