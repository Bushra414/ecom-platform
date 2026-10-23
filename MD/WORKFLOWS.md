# Workflows and State Machines — Shopping Streets Marketplace

**Status:** Proposed operational contract.  
**Rule:** All transitions are authorized, validated and audited server-side; external effects are idempotent.

## 1. Merchant onboarding

```mermaid
flowchart TD
  A[User registers] --> B[Merchant business created]
  B --> C[Store linked to physical market]
  C --> D[Merchant lists products]
  D --> E[Visible under moderation policy]
  E --> F[Submit verification documents]
  F --> G{Verification review}
  G -->|Changes needed| F
  G -->|Approved| H[Provider onboarding]
  H --> I{Provider/payment capability active?}
  I -->|No| J[Browsing allowed; checkout blocked]
  I -->|Yes| K[Store eligible for paid orders]
```

`merchant.verification_status`: `not_submitted`, `pending`, `needs_changes`, `approved`, `rejected`, `suspended`. `merchant_payment_accounts.onboarding_status`: `not_started`, `pending`, `active`, `restricted`, `disabled`. A verified badge is not proof of payment capability; check both business and provider states plus listing/store status.

## 2. Product publication and catalog matching

1. Merchant searches catalog by GTIN, brand/model and Arabic/English name.
2. If canonical variant found, create listing for selected store.
3. If absent, create provisional product/variant and matching request; merchant may publish eligible listing under moderation rules.
4. Listing captures seller SKU, condition, price, warranty, stock, media, delivery/pickup capabilities.
5. Validation → moderation if risk-triggered → searchable index event.
6. Catalog reviewers may merge duplicates; listing FK is reparented transactionally, merchant-specific data remains intact, order snapshots unchanged.

`listing.status`: `draft`, `pending_review`, `active`, `paused`, `rejected`, `archived`; `visibility`: `public`, `unlisted`, `hidden`. `active` does not imply purchasable when merchant payment eligibility is false.

## 3. Checkout and payment

```mermaid
flowchart TD
  A[Cart] --> B[Server quote]
  B --> C{Valid price, stock, eligibility, delivery?}
  C -->|No| D[409/422 actionable correction]
  C -->|Yes| E[Atomic stock reservation]
  E --> F[Pending order + merchant orders]
  F --> G[Gateway payment intent]
  G --> H{Verified gateway outcome}
  H -->|Captured| I[Commit inventory once]
  I --> J[Paid order and ledger event]
  J --> K[Notify merchants]
  H -->|Failed/expired| L[Release reservation once]
  H -->|Pending| M[Status polling/reconciliation]
  M --> H
```

### Checkout states

`created → quoted → reserved → payment_pending → completed` or `expired/failed/cancelled`. `completed` means successful order creation/payment confirmation, not delivery. Quotes have version and expiry. Client confirmation includes accepted quote version; price change requires new quote.

### Payment states

`created → requires_action → processing → authorized? → captured` or `failed/cancelled/expired`; `partially_refunded` / `refunded` / `disputed` can follow capture. `authorized` is optional based on gateway capture model. Do not collapse payment and fulfillment status.

### Critical edge cases

- **Duplicate confirm:** same idempotency key and same body returns existing order/payment session; different body returns conflict.
- **Stock race:** conditional atomic update or locked stock row; one buyer gets remaining quantity.
- **Gateway timeout:** retain pending intent; query provider using stable merchant reference/idempotency key; do not create second charge blindly.
- **Duplicate/out-of-order webhook:** unique event ID, verified signature, guarded state transitions; event persisted even if no-op.
- **Late success after reservation expiry:** attempt re-reservation if still possible, otherwise initiate refund and mark order for reconciliation; never silently oversell.
- **Partial merchant failure:** parent order remains financially consistent; affected merchant order cancelled/refunded or handled by defined compensation policy.
- **Abandoned payment:** expiry worker checks gateway state before releasing stock; avoid releasing stock while provider can still capture without a recovery policy.

## 4. Fulfillment state machine

```mermaid
flowchart LR
  P[paid] --> A[accepted]
  A --> R[preparing]
  R --> RD[ready_for_pickup / ready_for_dispatch]
  RD --> D[dispatched / collected]
  D --> C[delivered / completed]
```

Exceptions: `rejected`, `cancel_requested`, `cancelled`, `delivery_failed`, `return_requested`, `partially_returned`, `returned`. Store pickup requires pickup verification; delivery requires merchant-confirmed handoff and completion evidence appropriate to launch operations. Restrict transitions by actor and source state; every transition appends status history.

## 5. Cancellation and refund

1. Customer requests cancellation; policy evaluates merchant-order state and item eligibility.
2. If payment not captured, cancel intent where provider supports and release stock.
3. If captured, calculate refundable items/fees/discount allocation; ensure cumulative refund ≤ captured eligible amount.
4. Create refund record with idempotency key, call gateway, await confirmed result.
5. Post reversal/adjustment entries; adjust merchant payable or create negative carry-forward if already paid.
6. Notify customer and merchant; preserve complete immutable history.

Returns add receipt/inspection before refund authorization as configured. Partial refunds are per order item and quantity. Legal consumer rights override restrictive merchant policy.

## 6. Finance and settlement

```mermaid
flowchart TD
  A[Captured payment] --> B[Post balanced clearing and liability entries]
  B --> C[Apply effective commission rule]
  C --> D[Adjust for fees, refunds, disputes]
  D --> E{Eligible settlement date and reserve?}
  E -->|No| F[Pending payable]
  E -->|Yes| G[Create settlement batch]
  G --> H[Approval and provider payout request]
  H --> I[Provider confirmation]
  I --> J[Reconcile and close]
```

Financial amounts are frozen per order allocation; future commission changes do not rewrite historical orders. Settlement batch must reference uniquely allocated payable events, not just merchant order ID (a merchant order may have several adjustments). Payout `requested` is not `completed`.

## 7. Notifications

Emit transactional events for merchant activation, payment captured/failed, order accepted/rejected, pickup ready, dispatched, delivered, cancellation, refund and payout. Notifications are asynchronous, localized and retryable; duplicate event delivery must not create duplicate user-visible alerts.

## 8. Reconciliation and incident response

- Scheduled job compares provider payment/payout reports with local intents, attempts, ledger and payouts.
- Any mismatch becomes a case with severity, assigned owner and audit trail.
- Manual resolution cannot directly mutate posted ledger; create corrective transaction.
- Merchant payout holds and fraud-related restrictions must be permissioned and logged.

## 9. Workflow test matrix

| Scenario | Expected result |
|---|---|
| Two customers buy last item | One reservation succeeds; one gets stock conflict |
| Same checkout confirm submitted 3x | One order and one gateway intent |
| Provider sends same webhook 5x | One payment transition and one ledger posting |
| Provider success arrives after expiry | Recover safely or refund; never oversell |
| Partial refund on multi-merchant order | Only allocated merchant and items adjusted |
| Merchant tries other merchant's order | 404/403 without sensitive data leakage |
| Payout request times out | Reconcile provider reference before retry |
| Catalog product merged | Historical order item snapshots unchanged |
