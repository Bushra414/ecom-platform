# Customer Flutter Application (`Flutter/`) — Shaabyati

**Package:** `shaabyati_customer` (`Flutter/`) · **Dart SDK:** `^3.13.5` · **Flutter:** Material 3  
**Backend:** Laravel REST API v1 (`/api/v1/*`) · **Languages:** Arabic (default RTL) & English (LTR) · **Currency:** `EGP`

---

## 1. Architecture & Stack

- **State Management:** `flutter_riverpod` (auth, home feed, cart, filters, orders, notifications, locale, theme mode).
- **Routing:** `go_router` with `ShellRoute` (`CustomerNavShell`) keeping the 5-tab `ShaabyatiBottomNav` (**Explore, Categories, Cart, Orders, Profile**) persistent across pushed screens (including `/orders/:id`).
- **Networking:** `Dio` with `AuthInterceptor` (Sanctum Bearer token from `FlutterSecureStorage` + `Accept-Language: ar|en` + `401` session handling).
- **Push Notifications:** `firebase_core`, `firebase_messaging`, and `flutter_local_notifications` configured with Android `shaabyati_order_updates` high-priority channel and APNs default sound, synced with `/api/v1/devices` and `/api/v1/customer/notifications`.
- **UI & Accessibility:** `AppColors` (`#091426` Navy + `#FEA619` Gold-Orange), `Cairo` typography, Light & Dark themes, `ShaabyatiLoader`, `ShaabyatiPageTransitionsBuilder`, WCAG AA contrast (`accentTextLight`), and `48x48 dp` minimum touch targets.

---

## 2. Implemented Feature Modules (`Flutter/lib/features/`)

| Feature Folder | Capabilities & Screens | Connected API Endpoints |
|---|---|---|
| `auth/` | `SplashScreen`, `LoginScreen`, `RegisterScreen` (splits `first_name` / `last_name` + notification channel toggles + **Google Sign-In/Sign-Up** via `google_sign_in: ^6.2.2`), `ForgotPasswordScreen`, Guest browsing mode | `POST /auth/login`, `POST /auth/register`, `POST /auth/google`, `POST /auth/logout`, `POST /auth/forgot-password`, `POST /auth/verify-reset-code`, `POST /auth/reset-password` |
| `home/` | `CustomerNavShell` (with double-back-to-exit), `CustomerHomeScreen` (DB banners, districts, categories, deals, brands, nearby stores, locale-isolated caching) | `GET /home` |
| `markets/` & `stores/` | `MarketsDirectoryScreen` (`/markets`), `MarketHubScreen` (`/markets/:slug`), `StorefrontScreen` (`/stores/:slug`) | `GET /markets`, `GET /markets/{slug}`, `GET /stores/{slug}/public` |
| `categories/` | `CategoriesScreen` (two-pane browser) & `CategoryProductsScreen` (sort, brand, stock filters) | `GET /categories?tree=1`, `GET /catalog/search` |
| `products/` | `ProductDetailScreen` (`/products/:slug`) — gallery, grouped `specifications`, color/variant offer switching, multi-store Buy Box comparison, `related_products`, review summary, and quantity stepper | `GET /products/{slug}`, `GET /products/{id}/reviews` |
| `search/` | `SearchScreen` (`/search`) — debounced `catalog/suggestions` (brands & categories), filter/sort sheet (`sort`, `brand`, `in_stock`) | `GET /catalog/suggestions`, `GET /catalog/search` |
| `wishlist/` | `WishlistScreen` (`/wishlist`) with `ShaabyatiLoader`, retry error state, unavailable stock badge, and live toggle invalidation | `GET /customer/wishlist`, `POST /customer/wishlist/toggle` |
| `cart/` & `checkout/` | Merchant-grouped `CartScreen` & `CheckoutScreen` (`/checkout` — shows `11 EGP/km` distance breakdown, subsidy, weight vs `20 kg` max, blocks over-weight courier orders) | `GET/POST/PATCH/DELETE /customer/cart*`, `POST /customer/checkout/quote`, `POST /customer/checkout` |
| `orders/` | `OrdersScreen` & `OrderDetailScreen` (`/orders/:id`) — suborder timeline, distance & subsidy breakdown, handover-window Delivery OTP, **Write Review** on delivered items, **Negotiate Price** on `pending` suborders (deferred controller disposal fix), cancel, refund request | `GET /customer/orders*`, `POST .../cancel`, `POST .../refunds`, `POST /customer/reviews`, `POST /customer/negotiations` |
| `addresses/` | `AddressesScreen` (`/addresses`) & `MapLocationPickerScreen` — CRUD, standardized phone validation, localized governorate/city display, & default address selection | `GET/POST/PATCH/DELETE /customer/addresses*` |
| `notifications/` | `NotificationsScreen` (`/notifications`) — in-app inbox, mark read, mark all read, unread badge, deep links to `/orders/:id` & `/negotiations/:id` | `GET /customer/notifications`, `PATCH .../read`, `POST .../read-all` |
| `account/` & `settings/` | `AccountScreen`, `EditProfileScreen` (`first_name`, `last_name`, `gender`, `birthdate`, `nationality`), `showDeleteAccountSheet`, `SettingsScreen` (locale synced to `PATCH /me`, Light/Dark toggle) | `GET /me`, `PATCH /me`, `DELETE /me` |
| `negotiations/` | `NegotiationsScreen` (`/negotiations`) & `NegotiationThreadScreen` (`/negotiations/:id`) — post-checkout combined total adjustment on `pending` suborders, drag-and-drop/attach orders or store items, 48h offers/counter-offers, accept/reject/cancel, & **View Order** once updated | `GET/POST /customer/negotiations*` |

---

## 3. Verification & Build

- `flutter analyze`: **0 issues**
- `flutter test`: **37/37 widget tests passing** across `account_and_nav_shell_test.dart`, `auth_checkout_flow_test.dart`, `auth_screens_test.dart`, `categories_screen_test.dart`, `customer_completion_test.dart`, `home_screen_test.dart`, `order_detail_and_cart_fixes_test.dart`, `product_detail_test.dart`, `settings_screen_test.dart`, and `widget_test.dart`.

```powershell
cd Flutter
flutter pub get
flutter run --dart-define=API_URL=http://127.0.0.1:8000/api/v1
flutter build apk --release --dart-define=API_URL=https://api.shaabyati.com/api/v1
```
