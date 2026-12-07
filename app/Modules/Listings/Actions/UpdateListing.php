<?php

namespace App\Modules\Listings\Actions;

use App\Models\User;
use App\Modules\Listings\Data\UpdateListingData;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingWarranty;
use Illuminate\Support\Facades\DB;

class UpdateListing
{
    public function execute(Listing $listing, User $actor, UpdateListingData $data): Listing
    {
        return DB::transaction(function () use ($listing, $data): Listing {
            $updates = [];

            if ($data->price !== null) {
                $updates['price'] = $data->price;
            }
            if ($data->compareAtPrice !== null) {
                $updates['compare_at_price'] = $data->compareAtPrice;
            }
            if ($data->costPrice !== null) {
                $updates['cost_price'] = $data->costPrice;
            }
            if ($data->condition !== null) {
                $updates['condition'] = $data->condition;
            }
            if ($data->stockQuantity !== null) {
                $updates['stock_quantity'] = $data->stockQuantity;
            }
            if ($data->sellerSku !== null) {
                $updates['seller_sku'] = $data->sellerSku;
            }

            if (! empty($updates)) {
                $listing->update($updates);
            }

            if ($data->warrantyType !== null) {
                ListingWarranty::updateOrCreate(
                    ['listing_id' => $listing->id],
                    [
                        'warranty_type' => $data->warrantyType,
                        'months' => $data->warrantyMonths,
                        'terms_ar' => $data->warrantyTermsAr,
                        'terms_en' => $data->warrantyTermsEn,
                    ]
                );
            }

            return $listing->fresh(['variant.product.brand', 'store', 'warranty', 'media']);
        });
    }
}
