<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use Illuminate\Support\Facades\DB;

class DuplicateProductForMerchant
{
    /**
     * Fork a provisional copy of a canonical product (with categories & attribute values) for a merchant.
     */
    public function execute(Product $product, int $userId): Product
    {
        return DB::transaction(function () use ($product, $userId): Product {
            $clone = Product::create([
                'brand_id' => $product->brand_id,
                'primary_category_id' => $product->primary_category_id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'model' => $product->model,
                'colors' => $product->colors,
                'color_variant_state' => $product->color_variant_state,
                'description_ar' => $product->description_ar,
                'description_en' => $product->description_en,
                'catalog_status' => CatalogStatus::Provisional,
                'created_by' => $userId,
            ]);

            $categoryIds = $product->categories()->pluck('categories.id')->all();
            if (! empty($categoryIds)) {
                $clone->categories()->sync($categoryIds);
            }

            foreach ($product->attributeValues as $val) {
                ProductAttributeValue::create([
                    'product_id' => $clone->id,
                    'category_attribute_id' => $val->category_attribute_id,
                    'value_text_ar' => $val->value_text_ar,
                    'value_text_en' => $val->value_text_en,
                    'value_number' => $val->value_number,
                    'value_boolean' => $val->value_boolean,
                    'value_json' => $val->value_json,
                    'value_date' => $val->value_date,
                ]);
            }

            return $clone;
        });
    }
}
