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

- **Merchant API & Mobile App (`FlutterMerchant/`, Phases 1–8 + Bulk Import Completed Dec 2026):** Implemented `/api/v1/merchant/*` and `shaabyati_merchant` covering Auth, Onboarding/KYC, Multi-Store + Google Maps, Catalog/Listings/Barcode Scanner/Bulk CSV-XLSX Import/Inventory/Promos, Orders & Fulfillment, Negotiations + Laravel Reverb WebSockets, Notifications + FCM, Read-only Finance/Ledger/Settlements, Refunds & Disputes, Analytics & Reports, Team & Staff (`owner` + `staff` with phone OTP), Account/Notification Settings, double-back-to-exit, and Support.
- **Database Seeder Consolidation & Cleanup (Completed Dec 2026):** Consolidated seeders into `FullTaxonomySeeder` (`77` categories) and `MinimalTestingDatasetSeeder`, added `php artisan testing:rebuild-dataset`, and cleaned 72 orphaned storage files.
- **Batch Listing Approval & Google Sign-In (Completed Dec 2026):** Added Admin web/API batch listing approval (`AdminBatchListingApprovalTest` `5/5`) and Customer Google Sign-In/Sign-Up (`POST /api/v1/auth/google`, `CustomerGoogleAuthApiTest` `2/2`).
- **Driver Mobile App & Live Dispatch (`FlutterDriver/`, Completed Dec 2026):** Implemented `/api/v1/driver/*` (`36` endpoints) and `shaabyati_driver` covering Phone OTP auth, double-back-to-exit, Onboarding/KYC/Vehicle (1 vehicle per driver, unified Admin verification, onboarding-required dashboard HTTP `200`), Online/Paused/Offline + live GPS sync, `ProximityMatchingService` + `DeliveryPricingService` Uber-style dispatch, 6-stage delivery with **selectable multi-merchant pickup stops** and **Google Maps driving directions** (per stop & full waypoint route), customer OTP handover, Earnings & `HND-*` cash reconciliation, holding-limit/discrepancy alerts, `RCP-*` receipt viewer, Notifications, and Support.
- **Double-Entry Financial Ledger, Auto Merchant Settlements & Separate Driver Pay (Completed Dec 2026):** Implemented `LedgerService` (piaster-safe double-entry with single-query trial balance & concurrency-safe idempotency), partial/shortage/surplus COD handoffs, Admin `/admin/finance/ledger` dashboard & discrepancy resolution (`cash_surplus_resolved`), auto-created `approved` merchant `Settlement` batches with `MCH-XXXXXX` handout codes + one-click `POST /admin/settlements/{settlement}/cash-handout`, separate driver compensation payouts (`POST /admin/drivers/{driver}/pay-compensation` with `DPC-*`), CSV formula-injection escaping, and `handoff_status` vs. `reconciliation_status` separation. Verified: Finance/Delivery/Admin PHPUnit `23/23` (`184` assertions), `FlutterMerchant` `24/24`, `FlutterDriver` `13/13`.
