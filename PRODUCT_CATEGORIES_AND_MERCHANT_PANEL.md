# Product Categories & Merchant Panel Architecture

This document explains how **Product Categories** function within the Shaabyati e-commerce platform and details their bidirectional relationship with the **Merchant Panel**, **Store Types**, **Physical Stores**, and the **Catalog Listing Workflow**.

---

## 1. Architectural Overview

Product Categories serve as the governance backbone of the marketplace. Rather than existing as loose tags, categories are strictly coupled with physical **Store Types** to maintain commercial integrity across local shopping districts (e.g. Abdel Aziz Street, El Bustan Mall).

```mermaid
graph TD
    ST["StoreType<br/><i>(e.g., Mobile & Smartphones, Computers)</i>"] -->|"store_type_categories (Preset)"| C["Category<br/><i>(Root & Subcategories)</i>"]
    CA["CategoryAttribute<br/><i>(Dynamic Specs: RAM, Storage, Screen)</i>"] -->|"belongsTo"| C
    
    S["Store<br/><i>(Physical Merchant Storefront)</i>"] -->|"belongsTo"| ST
    S -->|"store_categories (Active)"| C
    
    P["Product<br/><i>(Canonical Catalog Item)</i>"] -->|"primary_category_id"| C
    PAV["ProductAttributeValue"] -->|"attribute_id"| CA
    PAV -->|"product_id"| P
    
    PV["ProductVariant<br/><i>(Color, SKU, Barcode/GTIN)</i>"] -->|"belongsTo"| P
    
    L["Listing<br/><i>(Stock, Price, Condition, Store Offer)</i>"] -->|"store_id"| S
    L -->|"product_variant_id"| PV
```

---

## 2. Core Domain Models

### A. Category Taxonomy (`app/Modules/Catalog/Models/Category.php`)
* **Hierarchical Tree:**
  * **Root Categories (`parent_id = null`):** Broad departments (e.g., *Electronics & Smart Devices*, *Home Appliances*, *Fashion & Apparel*).
  * **Subcategories (`parent_id != null`):** Specialized market segments (e.g., *Smartphones*, *Laptops & Computers*, *Smart TVs*, *Kitchen Appliances*).
* **Key Relationships:**
  * `parent()` and `children()`: Self-referential hierarchy.
  * `customAttributes()` & `allCustomAttributes()`: Dynamic product specifications assigned to this category (inherited from parent categories).
  * `storeTypes()`: Store types permitted to operate within this category (`store_type_categories` table).
  * `stores()`: Specific physical stores currently active in this category (`store_categories` table).
  * `products()`: Products indexed under this category as their primary taxonomy classification.

### B. Store Types & Category Presets (`app/Modules/Stores/Models/StoreType.php`)
* Represents a merchant's commercial trade specialization (e.g., *Mobile Phones & Accessories*, *Computers & Peripherals*, *Home Appliances & Electronics*).
* **Preset Categories (`store_type_categories`):**
  * Defines which categories are eligible for each store type.
  * Configured via Admin Taxonomy management (`/admin/taxonomy/store-types`).
  * `getPresetCategoryIds()` returns the list of allowed category IDs for automated form defaults and backend enforcement.

### C. Physical Store Configuration (`app/Modules/Stores/Models/Store.php`)
* Belongs to a merchant (`merchant_id`) and is assigned one `StoreType` (`store_type_id`).
* Maintains active categories via the `store_categories` pivot table (`$store->categories`).
* A store cannot activate categories outside the whitelist defined by its `StoreType`.

---

## 3. Relationship with the Merchant Panel

The Merchant Panel enforces category rules through three protective layers:

```
[Store Type Preset] ➔ [Store Active Categories] ➔ [Product Eligibility & Validation]
```

### 1. Store Creation & Editing
* **File:** `app/Http/Controllers/Merchant/StoreController.php`
* **Blade Views:** `resources/views/merchant/stores/create.blade.php`, `resources/views/merchant/stores/edit.blade.php`
* **Behavior:**
  1. **Preset Auto-population:** Selecting a `StoreType` automatically filters and pre-selects the permitted categories on the client side using embedded presets (`data-type-presets`).
  2. **Backend Validation:** When the form is submitted, `StoreController` verifies that every selected `category_ids[]` belongs to the selected store type's preset.
  3. **Multi-Store Isolation:** Merchants managing multiple storefronts (e.g., a Mobile shop on Abdel Aziz St and a PC hardware shop at El Bustan) configure independent store types and category sets per store.

### 2. Product Listing & Proposal Creation
* **File:** `app/Http/Controllers/Merchant/ProductController.php`
* **Blade Views:** `resources/views/merchant/products/create.blade.php`, `resources/views/merchant/products/edit.blade.php`
* **Behavior:**
  1. **Scoped Category Dropdown:**
     When a merchant creates or edits a product, the category dropdown only displays categories enabled for their currently active store:
     ```php
     $allowedCategoryIds = $store->categories->pluck('id')->all()
         ?: $store->storeType?->getPresetCategoryIds() ?? [];
     ```
  2. **Server-Side Restriction Enforcement:**
     `ProductController::storeNewProduct()` and `ProductController::update()` validate that the chosen `primary_category_id` is within `$allowedCategoryIds`. Any attempted bypass (e.g. via direct API calls or payload tampering) is rejected with a `422 Unprocessable Entity` response.
  3. **Dynamic Specification Form Fields (`categoryAttributes()`):**
     Selecting a category triggers an AJAX call to `/merchant/products/category-attributes`. The endpoint fetches `Category::allCustomAttributes()` and returns the relevant technical specifications (e.g., RAM, Storage, Screen Size for electronics; Capacity and Energy Rating for appliances).

### 3. Catalog Search & Claiming
* **Workflow:**
  * Rather than creating duplicates, merchants can search existing canonical products in the platform catalog (`searchCatalog()`).
  * The search automatically excludes products belonging to categories that are incompatible with the merchant's store type.
  * When a merchant "claims" an existing product, a new `Listing` is created that connects the merchant's physical `Store` to the existing `ProductVariant`.

---

## 4. Database Schema Reference

| Table | Key Columns | Purpose |
| :--- | :--- | :--- |
| `categories` | `id`, `parent_id`, `name_ar`, `name_en`, `slug` | Root and subcategory taxonomy hierarchy. |
| `store_types` | `id`, `name_ar`, `name_en`, `slug` | Commercial store specialization domains. |
| `store_type_categories` | `store_type_id`, `category_id` | Preset mapping of allowed categories per store type. |
| `store_categories` | `store_id`, `category_id` | Categories actively stocked by a specific store. |
| `category_attributes` | `id`, `category_id`, `name_ar`, `name_en`, `input_type` | Dynamic attribute definitions (RAM, color, capacity). |
| `product_attribute_values` | `product_id`, `category_attribute_id`, `value_text_*` | Attribute values stored per canonical product. |
| `products` | `id`, `primary_category_id`, `brand_id`, `name_ar`, `name_en` | Canonical product catalog record. |
| `product_variants` | `id`, `product_id`, `color_hex`, `color_name_*` | Physical product variants (color/spec/SKU). |
| `listings` | `id`, `store_id`, `product_variant_id`, `price`, `stock_quantity` | Merchant storefront physical inventory offer. |

---

## 5. Key Source Code References

* **Taxonomy & Category Model:** [`app/Modules/Catalog/Models/Category.php`](file:///c:/Users/bushr/ecom-platform/app/Modules/Catalog/Models/Category.php)
* **Dynamic Attributes Model:** [`app/Modules/Catalog/Models/CategoryAttribute.php`](file:///c:/Users/bushr/ecom-platform/app/Modules/Catalog/Models/CategoryAttribute.php)
* **Store Type & Presets Model:** [`app/Modules/Stores/Models/StoreType.php`](file:///c:/Users/bushr/ecom-platform/app/Modules/Stores/Models/StoreType.php)
* **Merchant Product Controller:** [`app/Http/Controllers/Merchant/ProductController.php`](file:///c:/Users/bushr/ecom-platform/app/Http/Controllers/Merchant/ProductController.php)
* **Merchant Store Controller:** [`app/Http/Controllers/Merchant/StoreController.php`](file:///c:/Users/bushr/ecom-platform/app/Http/Controllers/Merchant/StoreController.php)
* **Automated Feature Tests:**
  * [`tests/Feature/MerchantProductCategoryRestrictionTest.php`](file:///c:/Users/bushr/ecom-platform/tests/Feature/MerchantProductCategoryRestrictionTest.php)
  * [`tests/Feature/Merchant/StoreTypeCategoryPresetTest.php`](file:///c:/Users/bushr/ecom-platform/tests/Feature/Merchant/StoreTypeCategoryPresetTest.php)
