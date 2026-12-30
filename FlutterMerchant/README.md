# shaabyati_merchant (`FlutterMerchant/`)

Shaabyati Merchant Mobile Application built with Flutter, Riverpod, GoRouter, Dio, Laravel Reverb WebSockets, and Firebase Cloud Messaging.

## Implemented Modules (Phases 1–7)

1. **Authentication & App Shell (Phase 1):** Sanctum login/registration, password recovery, bilingual Arabic (RTL) / English (LTR) support, and 5-tab navigation (`Home`, `Orders`, `Products`, `Finance`, `More`) with double-back-to-exit and a persistent active business/store header switcher.
2. **Onboarding & Multi-Store Management (Phase 2):** 4-stage merchant onboarding hub, KYC document uploads, store list/detail/edit, and Google Maps location picker with cascading Governorate → City → Commercial Market selection.
3. **Catalog, Listings, Barcode/Bulk Import, Inventory & Promos (Phase 3):** Canonical product claiming, new product creation with dynamic category attributes and image upload, camera **barcode scanner** (`POST /api/v1/merchant/catalog/barcode-lookup`), **bulk CSV/XLSX product import**, listing CRUD/publish/delete, audited stock adjustments and movement history, and promotional discount campaigns.
4. **Orders & Fulfillment (Phase 4):** Business/store-scoped order inbox, parcel `WeightRange` selection on courier confirmation, status transitions, and store pickup OTP verification.
5. **Negotiations, Chat & Notifications (Phase 5):** Customer negotiation inbox & chat with offer/counteroffer/accept/reject, live Laravel Reverb WebSocket updates, in-app notification center, and FCM push registration.
6. **Finance, Settlements & Disputes (Phase 6):** Read-only server-verified Finance tab (`Overview`, `Ledger`, `Settlements`, `SettlementDetailScreen`) and Refunds & Disputes inbox/detail with merchant accept/contest responses and evidence photo upload (up to 3 images).
7. **Analytics, Team, Account Settings & Support (Phase 7):** Business/store analytics (`Today`/`7D`/`30D`/`90D` KPIs, sales series, top/low-activity products, store comparison, category performance), Team & Staff management (`owner` + `staff` with equal operational access, verified via 6-digit phone OTP), Account/Notification Settings (`PATCH /me`), and bilingual Help & Support center.

## Local Development & Verification

```bash
cd FlutterMerchant
flutter pub get
flutter analyze --no-pub
flutter test --no-pub -j 1
flutter build apk --debug --no-pub
```

For USB Android testing against local Laravel (`8000`) and Reverb (`8080`):
```bash
adb reverse tcp:8000 tcp:8000
adb reverse tcp:8080 tcp:8080
```
