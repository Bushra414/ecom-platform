# Shaabyati Customer App — Architecture

## Overview
- **Framework**: Flutter (Material 3), Dart SDK ^3.13.5
- **State Management**: Riverpod (`flutter_riverpod`)
- **Navigation**: `GoRouter` with typed routes (`/splash`, `/login`, `/register`, `/home`, `/settings`, `/markets`, `/markets/:slug`, `/stores/:slug`, `/categories/:slug`, `/products/:slug`, `/search`, `/wishlist`, `/checkout`, `/addresses`, `/notifications`, `/negotiations`)
- **Networking**: `Dio` with `AuthInterceptor` (Sanctum Bearer token + `Accept-Language: ar|en`)
- **Storage**: `FlutterSecureStorage` for auth tokens + `SharedPreferences` for locale, theme, and API URL override
- **Brand Design System**: `#091426` Navy Primary, `#FEA619` Gold-Orange Accent, `Cairo` typography, full Arabic (RTL) & English (LTR), Light & Dark themes

## Feature Structure (`Flutter/lib/features/`)
- `auth/` — Splash, Login, Register, Guest Mode, Sanctum session management
- `home/` — `MainShellScreen` (5 tabs: Explore, Categories, Cart, Orders, Profile) & `CustomerHomeScreen`
- `markets/` & `stores/` — Commercial Districts Directory, Market Hub, Public Storefronts
- `categories/` — Two-pane Category Browser & `CategoryProductsScreen` with subcategory chips, sort, brand & stock filters
- `products/` — `ProductDetailScreen` with image gallery, category breadcrumb, multi-store offer selector, quantity stepper
- `search/` — Debounced global search across products, markets, and stores
- `wishlist/` — Persistent product wishlist with auth guard
- `cart/` & `checkout/` — Merchant-grouped cart & multi-merchant checkout (`/customer/checkout/quote` & `/customer/checkout`)
- `orders/` & `addresses/` — Customer orders list & saved delivery addresses
- `notifications/` & `negotiations/` — Notifications center & price negotiation inbox
- `account/` & `settings/` — Profile overview, edit profile, password update, language & theme settings
