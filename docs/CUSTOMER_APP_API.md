# Shaabyati Customer App — API Integration Reference

Base URL: `EnvConfig.apiBaseUrl` (default `http://localhost:8000/api/v1` / `http://127.0.0.1:8000/api/v1`)

## Public Discovery Endpoints
- `GET /home` — Banners, commercial districts, categories, featured products, brands
- `GET /markets` & `GET /markets/{slug}` — Commercial districts directory & Market Hub
- `GET /categories?tree=1` — Hierarchical category tree
- `GET /catalog/search?q=&category_id=&brand_id=&per_page=` — Catalog search
- `GET /catalog/suggestions?q=` — Autocomplete suggestions
- `GET /products/{slug}` — Product details, gallery, multi-store offers (`is_buy_box`), review summary
- `GET /stores/{slug}/public` — Public storefront profile

## Authenticated Customer Endpoints (`auth:sanctum`)
- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /me`, `PATCH /me`
- `GET /customer/cart`, `POST /customer/cart/items`, `PATCH/DELETE /customer/cart/items/{id}`
- `POST /customer/checkout/quote`, `POST /customer/checkout`
- `GET /customer/orders`, `GET /customer/orders/{id}`
- `GET /customer/addresses`, `POST/PATCH/DELETE /customer/addresses`
- `GET /customer/wishlist`, `POST /customer/wishlist/toggle`
