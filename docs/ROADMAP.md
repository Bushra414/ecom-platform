# Roadmap & Outstanding Work — Shaabyati

This document tracks verified gaps, failing tests, partially wired admin screens, and upcoming implementation milestones.

---

## 1. Completed Baseline, Admin & Customer Experience (Dec 6, 2026)

- Fixed all 4 pre-existing PHPUnit failures (`AuthWebTest`, `CustomerSettingsTest`, `CatalogAndListingTest`, `MarketplaceDynamicContentTest`).
- Completed Admin Catalog Proposal governance & canonical merge, Persistent Settings (`10%` default commission, `11 EGP/km` + `20 kg` + subsidy rules), Internal Settlements & Finance CSV exports, Driver Cash Reconciliation, Merchant/Store oversight, Analytics Reports, Immutable Audit Logs, Granular Permissions, and `ADMIN_MFA_ENABLED` TOTP MFA.
- Completed Customer Experience overhaul across Web, REST API, and Flutter: locale-isolated home cache & full PDP specs/variants/related products, dynamic categories/brands, `11 EGP/km` + `20 kg` weight enforcement & merchant `WeightRange` confirmation, hashed/encrypted handover-gated Delivery OTP, review editing (`PATCH /api/v1/customer/reviews/{review}`), `CustomerOrderPlaced` / `RefundStatusUpdated` / `NegotiationActivityNotification` alerts, and end-to-end Store Conversations & Price Negotiations (`NegotiationService`) with drag/attach orders & listings.

---

## 2. Backend & Admin Completion

- **Production SMS Gateway:** Replace `LogSmsProvider` stub in `OtpService` with a live Egyptian SMS provider (password recovery OTP APIs `/api/v1/auth/forgot-password`, `/verify-reset-code`, `/reset-password` are already implemented using `OtpService` + `ResetPasswordOtpNotification`).
- **Online Payment Gateway:** Integrate Egyptian payment gateway (Paymob / Fawry / Meeza / cards) with signed webhook verification, idempotency keys, and `OrderCredit` ledger automation.

---

## 3. Mobile & Live Delivery Expansion

- **Merchant API & Mobile App (`FlutterMerchant/`, Phases 1–7 Completed Dec 2026):** Implemented `/api/v1/merchant/*` (`73` endpoints) and `shaabyati_merchant` covering Auth, Onboarding/KYC, Multi-Store + Google Maps, Catalog/Listings/Inventory/Promos, Orders & Fulfillment, Negotiations + Laravel Reverb WebSockets, Notifications + FCM, Read-only Finance/Ledger/Settlements, Refunds & Disputes, Analytics & Reports, Team & Staff (`owner` + `staff` with phone OTP), Account/Notification Settings, and Support.
- **Remaining Merchant Extras:** Bulk CSV/Excel catalog import.
- **Driver Mobile App & Live Dispatch:** Expose driver auth, job acceptance, live GPS tracking, and delivery handover APIs connected to `ProximityMatchingService`.
