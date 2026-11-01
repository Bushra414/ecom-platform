<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\ProductMatchRequest;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Support\Facades\DB;

class ProposeProduct
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Merchant $merchant, User $creator, array $data): Product
    {
        return DB::transaction(function () use ($merchant, $creator, $data): Product {
            $product = Product::create([
                'brand_id' => $data['brand_id'] ?? null,
                'primary_category_id' => $data['primary_category_id'],
                'name_ar' => trim($data['name_ar']),
                'name_en' => ! empty($data['name_en']) ? trim($data['name_en']) : null,
                'model' => ! empty($data['model']) ? trim($data['model']) : null,
                'description_ar' => $data['description_ar'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'catalog_status' => CatalogStatus::Provisional,
                'created_by' => $creator->id,
            ]);

            // Sync category
            $product->categories()->attach($data['primary_category_id']);

            // Create default provisional variant
            ProductVariant::create([
                'product_id' => $product->id,
                'gtin' => ! empty($data['gtin']) ? trim($data['gtin']) : null,
                'option_signature' => ! empty($data['option_signature']) ? trim($data['option_signature']) : 'standard',
                'canonical_sku' => ! empty($data['sku']) ? trim($data['sku']) : null,
                'status' => 'active',
            ]);

            // Create match request for admin catalog moderation
            ProductMatchRequest::create([
                'merchant_id' => $merchant->id,
                'source_product_id' => $product->id,
                'target_product_id' => null,
                'status' => 'pending',
                'review_notes' => $data['notes'] ?? null,
            ]);

            return $product->load(['variants', 'brand', 'primaryCategory', 'matchRequests']);
        });
    }
}
