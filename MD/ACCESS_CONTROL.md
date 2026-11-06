# Roles, Permissions & Access Boundaries

## 1. Role Definitions

The platform enforces three distinct identity tiers:

1. **Admin (`super_admin`):** Platform owner and executive operations console. Unrestricted access to global platform governance, commercial district markets, taxonomy, merchant verification, listing moderation, orders, payments, refunds, settlements, system health, and security audit.
2. **Merchant:** Retailer business owner, store manager, or store staff member. Access is strictly scoped to merchant organization membership and assigned physical store branches.
3. **Customer:** Shopper identity managing personal discovery, cart, delivery addresses, orders, saved items, product reviews, and customer support tickets.

> [!NOTE]
> A single individual may be a Customer while simultaneously belonging to one or more Merchant businesses. Platform Admin privileges are assigned strictly to internal operators and audited separately.

---

## 2. Permission Catalog

### Admin Core Permissions
- **Platform Governance:** `platform.dashboard.view`, `platform.settings.manage`, `platform.integrations.manage`, `platform.system_health.view`
- **Districts & Markets:** `markets.view`, `markets.create`, `markets.update`, `markets.activate`, `markets.archive`
- **Taxonomy & Catalog:** `taxonomy.manage`, `catalog.products.manage`, `catalog.proposals.review`, `catalog.duplicates.resolve`
- **Merchants & Stores:** `merchants.view`, `merchants.verify`, `merchants.restrict`, `stores.view`, `stores.moderate`, `stores.suspend`
- **Listings Moderation:** `listings.view`, `listings.moderate`, `listings.suspend`
- **Orders & Support:** `orders.view`, `orders.exceptions.manage`, `support.tickets.manage`, `reviews.moderate`
- **Finance & Settlements:** `payments.view`, `refunds.view`, `refunds.approve`, `settlements.view`, `settlements.process`, `finance.reconcile`
- **Security & Audit:** `users.view`, `users.restrict`, `audit.view`, `security.sessions.revoke`

### Merchant Core Permissions
- **Store & Profile:** `merchant.dashboard.view`, `merchant.profile.update`, `merchant.stores.view`, `merchant.stores.manage`
- **Catalog & Inventory:** `merchant.products.view`, `merchant.listings.create`, `merchant.listings.update`, `merchant.inventory.manage`, `merchant.inventory.history.view`
- **Orders & Fulfillment:** `merchant.orders.view`, `merchant.orders.process`, `merchant.orders.fulfill`
- **Marketing & Growth:** `merchant.promotions.manage`, `merchant.storefront.edit`, `merchant.analytics.view`
- **Finance & Payouts:** `merchant.finance.view`, `merchant.transactions.view`, `merchant.settlements.view`
- **Team & Administration:** `merchant.team.invite`, `merchant.team.manage`, `merchant.settings.manage`, `merchant.support.create`

---

## 3. Capability Access Matrix

| Capability | Admin (`super_admin`) | Merchant | Customer |
|---|---|---|---|
| Global Platform Configuration | Full Access | No | No |
| System Health & Integrations | Full Access | No | No |
| Commercial Markets & Districts | Global CRUD | Browse Assigned Market | Browse Public Markets |
| Taxonomy & Canonical Products | Global CRUD | Propose Catalog Items | Browse Public Categories |
| Merchant KYC Verification | Review & Decide | Submit & View Own Status | No |
| Listing Moderation Queue | Approve / Reject / Flag | Submit & Edit Own Offers | Browse Approved Listings |
| Physical Store Readiness | Global Audit & Suspension | Manage Own Stores/Branches | View Public Storefront |
| Inventory & Stock Levels | View Audits | Manage Own Branch Stock | View In-Stock Availability |
| Order Processing | Support Intervention | Fulfill Own Suborders | View Own Order Timeline |
| Payment Gateway Monitoring | Global Ledger & Events | View Own Paid Orders | Pay Own Cart Checkout |
| Refunds & Adjustments | Full Review & Execution | View Deductions / Returns | Request Eligible Refund |
| Merchant Settlements & Payouts | Batch Reconcile & Dispatch | View Own Settlement Statements | No |
| Team & Staff Management | Manage Admin Accounts | Manage Own Merchant Team | No |
| Personal Profile & Security | Full Profile / MFA | Full Profile / Sessions | Full Profile / Addresses |

---

## 4. Security Rules & Enforcement Guidelines

1. **Server-Side Policy Authorization:** Every request must execute a dedicated Laravel Policy (`MerchantPolicy`, `ListingPolicy`, `StorePolicy`, `OrderPolicy`, etc.). Hiding navigation links in Blade is never considered security.
2. **Strict Multi-Tenancy Scoping:** Never trust client-submitted `merchant_id` or `store_id` parameters. Eloquent queries in merchant controllers must always scope through `auth()->user()->merchants()->findOrFail($id)`.
3. **Dual Control on High-Risk Actions:** Irreversible financial disbursements and merchant bank account updates require explicit secondary approval or step-up reauthentication.
4. **Immutable Financial & Audit Records:** The double-entry general ledger, inventory movement logs, and security audit logs are strictly append-only. Corrections must use reversing entries with logged operator reasons.
5. **Private Document Storage:** Merchant verification files (CR, tax cards, IDs) are stored in private S3/local disks and accessed only via short-lived signed URLs with audited access logging.
6. **Data Minimization & Masking:** Customer phone numbers and addresses are masked in admin tables and merchant screens unless required for direct fulfillment or delivery dispatch.

