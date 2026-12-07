<?php

namespace App\Modules\Listings\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Listings\Models\ListingStatusHistory;
use App\Modules\Listings\Models\ListingWarranty;
use App\Modules\Stores\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateListing
{
    public function execute(Store $store, User $actor, CreateListingData $data): Listing
    {
        $variant = ProductVariant::with('product')->find($data->productVariantId);

        if (! $variant) {
            throw ValidationException::withMessages([
                'product_variant_id' => ['The selected product variant does not exist.'],
            ]);
        }

        return DB::transaction(function () use ($store, $actor, $variant, $data): Listing {
            $isAlreadyVerified = $variant->product?->catalog_status === CatalogStatus::Active;

            $initialStatus = $isAlreadyVerified
                ? ListingStatus::Active
                : ($data->submitForReview ? ListingStatus::PendingReview : ListingStatus::Draft);

            $initialVisibility = $isAlreadyVerified
                ? ListingVisibility::Public
                : ListingVisibility::Hidden;

            // If multi-variant color stocks are provided, create listing for each variant
            if (! empty($data->colorStocks)) {
                $primaryListing = null;
                foreach ($data->colorStocks as $idx => $cs) {
                    $vId = is_array($cs) ? (int) ($cs['variant_id'] ?? $variant->id) : (int) $idx;
                    $stock = is_array($cs) ? (int) ($cs['stock'] ?? 0) : (int) $cs;
                    $sku = is_array($cs) && ! empty($cs['seller_sku'])
                        ? $cs['seller_sku']
                        : ($data->sellerSku ? ($data->sellerSku.($idx > 0 ? '-'.($idx + 1) : '')) : null);

                    $l = Listing::create([
                        'merchant_id' => $store->merchant_id,
                        'store_id' => $store->id,
                        'product_variant_id' => $vId,
                        'seller_sku' => $sku,
                        'price' => $data->price,
                        'compare_at_price' => $data->compareAtPrice,
                        'cost_price' => $data->costPrice,
                        'currency' => 'EGP',
                        'condition' => $data->condition,
                        'status' => $initialStatus,
                        'visibility' => $initialVisibility,
                        'stock_quantity' => $stock,
                    ]);

                    if ($data->warrantyType && $data->warrantyType !== 'none') {
                        ListingWarranty::create([
                            'listing_id' => $l->id,
                            'warranty_type' => $data->warrantyType,
                            'months' => $data->warrantyMonths,
                            'terms_ar' => $data->warrantyTermsAr,
                            'terms_en' => $data->warrantyTermsEn,
                        ]);
                    }

                    foreach ($data->mediaKeys as $mIndex => $mediaItem) {
                        $attrs = is_array($mediaItem)
                            ? $mediaItem
                            : ['object_key' => $mediaItem];

                        ListingMedia::create([
                            'listing_id' => $l->id,
                            'object_key' => $attrs['object_key'],
                            'variants' => $attrs['variants'] ?? null,
                            'format' => $attrs['format'] ?? null,
                            'width' => $attrs['width'] ?? null,
                            'height' => $attrs['height'] ?? null,
                            'file_size_bytes' => $attrs['file_size_bytes'] ?? null,
                            'original_key' => $attrs['original_key'] ?? null,
                            'sort_order' => $mIndex,
                        ]);
                    }

                    ListingStatusHistory::create([
                        'listing_id' => $l->id,
                        'from_status' => null,
                        'to_status' => $initialStatus->value,
                        'actor_id' => $actor->id,
                        'reason' => 'Listing created by merchant',
                        'created_at' => now(),
                    ]);

                    if ($primaryListing === null) {
                        $primaryListing = $l;
                    }
                }

                $merchant = $store->merchant;
                if ($merchant && $merchant->onboarding) {
                    $merchant->onboarding->update([
                        'first_listing_submitted' => true,
                    ]);
                }

                return ($primaryListing ?? $listing)->load(['variant.product.brand', 'store', 'warranty', 'media']);
            }

            $listing = Listing::create([
                'merchant_id' => $store->merchant_id,
                'store_id' => $store->id,
                'product_variant_id' => $variant->id,
                'seller_sku' => $data->sellerSku,
                'price' => $data->price,
                'compare_at_price' => $data->compareAtPrice,
                'cost_price' => $data->costPrice,
                'currency' => 'EGP',
                'condition' => $data->condition,
                'status' => $initialStatus,
                'visibility' => $initialVisibility,
                'stock_quantity' => $data->stockQuantity,
            ]);

            // Save warranty if provided
            if ($data->warrantyType && $data->warrantyType !== 'none') {
                ListingWarranty::create([
                    'listing_id' => $listing->id,
                    'warranty_type' => $data->warrantyType,
                    'months' => $data->warrantyMonths,
                    'terms_ar' => $data->warrantyTermsAr,
                    'terms_en' => $data->warrantyTermsEn,
                ]);
            }

            // Save media keys if provided
            foreach ($data->mediaKeys as $index => $mediaItem) {
                $attrs = is_array($mediaItem)
                    ? $mediaItem
                    : ['object_key' => $mediaItem];

                ListingMedia::create([
                    'listing_id' => $listing->id,
                    'object_key' => $attrs['object_key'],
                    'variants' => $attrs['variants'] ?? null,
                    'format' => $attrs['format'] ?? null,
                    'width' => $attrs['width'] ?? null,
                    'height' => $attrs['height'] ?? null,
                    'file_size_bytes' => $attrs['file_size_bytes'] ?? null,
                    'original_key' => $attrs['original_key'] ?? null,
                    'sort_order' => $index,
                ]);
            }

            // Record status history
            ListingStatusHistory::create([
                'listing_id' => $listing->id,
                'from_status' => null,
                'to_status' => $initialStatus->value,
                'actor_id' => $actor->id,
                'reason' => 'Listing created by merchant',
                'created_at' => now(),
            ]);

            // Update onboarding progress
            $merchant = $store->merchant;
            if ($merchant && $merchant->onboarding) {
                $merchant->onboarding->update([
                    'first_listing_submitted' => true,
                ]);
            }

            return $listing->load(['variant.product.brand', 'store', 'warranty', 'media']);
        });
    }
}
