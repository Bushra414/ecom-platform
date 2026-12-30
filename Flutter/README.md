# shaabyati_customer (`Flutter/`)

Shaabyati Customer Mobile Application built with Flutter, Riverpod, GoRouter, Dio, Google Sign-In, and Firebase Cloud Messaging.

## Highlights

- Bilingual Arabic (RTL) & English (LTR) 5-tab shell (`Explore`, `Categories`, `Cart`, `Orders`, `Profile`) with double-back-to-exit.
- Email/phone auth, password recovery, and **Google Sign-In / Sign-Up** (`POST /api/v1/auth/google`).
- Markets, Stores, Categories, Search & Product Details with variant switching and multi-store comparison.
- Cart, Checkout (`delivery.max_customer_fee`, `delivery.cod_fee`, `delivery.free_shipping_threshold`), Google Maps Address Book (standardized phone validation), Orders, Price Negotiations (safe controller disposal), Wishlist, Reviews, and FCM push notifications.

## Local Development

```bash
cd Flutter
flutter pub get
flutter analyze --no-pub
flutter test --no-pub
flutter run --dart-define=API_URL=http://127.0.0.1:8000/api/v1
```

See [../docs/CUSTOMER_APP.md](../docs/CUSTOMER_APP.md) for the full feature map.
