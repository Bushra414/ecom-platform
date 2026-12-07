<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Models\Listing;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class ProductDetailResource extends JsonResource
{
    /**
     * Expects array{product: Product, offers: Collection<int, Listing>, lowest_offer: ?Listing, gallery: Collection, review_summary: array<string, mixed>}.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource['product'];
        /** @var Collection<int, Listing> $offers */
        $offers = $this->resource['offers'];
        /** @var ?Listing $lowestPriceOffer */
        $lowestPriceOffer = $this->resource['lowest_offer'];
        $gallery = $this->resource['gallery'];
        $reviewSummary = $this->resource['review_summary'];
        $specifications = $this->resource['specifications'] ?? [];
        $relatedProducts = $this->resource['related_products'] ?? collect();

        $lowestId = $lowestPriceOffer?->id;

        return [
            'id' => $product->public_id,
            'slug' => $product->slug,
            'name_ar' => $product->name_ar,
            'name_en' => $product->name_en,
            'model' => $product->model,
            'colors' => $product->colors ?? [],
            'description_ar' => $product->description_ar,
            'description_en' => $product->description_en,
            'specifications' => $specifications,
            'variants' => $product->variants->map(fn ($variant): array => [
                'id' => $variant->public_id,
                'gtin' => $variant->gtin,
                'option_signature' => $variant->option_signature,
                'canonical_sku' => $variant->canonical_sku,
                'color_name_ar' => $variant->color_name_ar,
                'color_name_en' => $variant->color_name_en,
                'color_hex' => $variant->color_hex,
                'status' => $variant->status,
            ])->values(),
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
                'logo_url' => ProductImageResolver::resolve($product->brand->logo_path),
            ] : null,
            'category' => $product->primaryCategory ? [
                'id' => $product->primaryCategory->id,
                'name_ar' => $product->primaryCategory->name_ar,
                'name_en' => $product->primaryCategory->name_en,
                'slug' => $product->primaryCategory->slug,
            ] : null,
            'gallery' => $gallery,
            'lowest_price' => $lowestPriceOffer ? (float) ($lowestPriceOffer->effective_price ?? $lowestPriceOffer->price) : null,
            'original_price' => $lowestPriceOffer ? (float) $lowestPriceOffer->price : null,
            'offers_count' => $offers->count(),
            'offers' => $offers->map(
                fn (Listing $listing): array => (new OfferResource($listing, $lowestId))->toArray($request)
            )->values(),
            'review_summary' => [
                'average_rating' => $reviewSummary['average_rating'] ?? 0.0,
                'total_reviews' => $reviewSummary['total_reviews'] ?? 0,
                'distribution' => $reviewSummary['distribution'] ?? [],
                'recent_reviews' => collect($reviewSummary['reviews']->items())->map(fn ($review): array => [
                    'id' => $review->public_id ?? (string) $review->id,
                    'author_name' => $review->user?->name ?? 'Customer',
                    'rating' => (float) $review->rating,
                    'title' => $review->title,
                    'comment' => (string) ($review->comment ?? ''),
                    'is_verified_purchase' => (bool) $review->is_verified_purchase,
                    'created_at' => $review->created_at?->toIso8601String(),
                ])->values(),
            ],
            'related_products' => ProductResource::collection($relatedProducts)->resolve($request),
        ];
    }
}
