<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductIdentifierHistory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\GtinValidator;
use App\Notifications\CatalogProposalDecided;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApproveCatalogProposalAsNew
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    public function execute(CatalogProposal $proposal, User $admin, array $overrides = [], ?string $notes = null): Product
    {
        $product = DB::transaction(function () use ($proposal, $admin, $overrides, $notes): Product {
            $proposal = CatalogProposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if (in_array($proposal->status, ['approved', 'merged'], true)) {
                throw ValidationException::withMessages([
                    'proposal' => ['This catalog proposal has already been approved or merged.'],
                ]);
            }

            $brandId = $overrides['brand_id'] ?? $proposal->brand_id;
            if (! $brandId && ! empty($proposal->brand_name)) {
                $brand = Brand::firstOrCreate(
                    ['slug' => Str::slug($proposal->brand_name)],
                    ['name' => trim($proposal->brand_name), 'is_active' => true]
                );
                $brandId = $brand->id;
            }

            $categoryId = $overrides['category_id'] ?? $proposal->category_id;
            $nameAr = trim((string) ($overrides['name_ar'] ?? $proposal->name_ar));
            $nameEn = trim((string) ($overrides['name_en'] ?? $proposal->name_en ?? $nameAr));
            $model = $overrides['model'] ?? $proposal->model;

            $product = Product::create([
                'brand_id' => $brandId,
                'primary_category_id' => $categoryId,
                'name_ar' => $nameAr,
                'name_en' => $nameEn ?: null,
                'model' => $model ?: null,
                'catalog_status' => CatalogStatus::Active,
                'created_by' => $proposal->user_id ?? $admin->id,
            ]);

            if ($categoryId) {
                $product->categories()->syncWithoutDetaching([$categoryId]);
            }

            $specs = is_array($proposal->specifications) ? $proposal->specifications : [];
            foreach ($specs as $attrKey => $attrValue) {
                if ($attrValue === null || $attrValue === '') {
                    continue;
                }
                $attr = is_numeric($attrKey)
                    ? CategoryAttribute::find($attrKey)
                    : CategoryAttribute::where('code', $attrKey)->where('category_id', $categoryId)->first();

                if ($attr) {
                    ProductAttributeValue::create(array_merge([
                        'product_id' => $product->id,
                        'category_attribute_id' => $attr->id,
                    ], $attr->formatValuePayload($attrValue)));
                }
            }

            $normalizedGtin = null;
            if (! empty($proposal->suggested_gtin)) {
                $gtinCheck = app(GtinValidator::class)->validate((string) $proposal->suggested_gtin);
                if ($gtinCheck['valid'] && ! ProductVariant::query()->where('gtin', $gtinCheck['normalized'])->exists()) {
                    $normalizedGtin = $gtinCheck['normalized'];
                }
            }

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'gtin' => $normalizedGtin,
                'option_signature' => 'standard',
                'canonical_sku' => $model ? Str::upper(Str::slug($model)) : null,
                'status' => 'active',
            ]);

            if ($normalizedGtin !== null) {
                ProductIdentifierHistory::create([
                    'product_variant_id' => $variant->id,
                    'identifier_type' => 'gtin',
                    'old_value' => null,
                    'new_value' => $normalizedGtin,
                    'is_verified_gtin' => true,
                    'actor_id' => $admin->id,
                    'reason' => 'Approved from catalog proposal '.$proposal->public_id,
                    'created_at' => now(),
                ]);
            }

            if ($proposal->listing_id && $proposal->listing) {
                $proposal->listing->update(['product_variant_id' => $variant->id]);
            }

            $oldStatus = $proposal->status;
            $proposal->update([
                'status' => 'approved',
                'canonical_product_id' => $product->id,
                'admin_notes' => $notes,
                'rejection_reason' => null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'catalog_proposal.approved_new',
                auditable: $proposal,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'approved', 'canonical_product_id' => $product->public_id],
                reason: $notes,
                referenceId: $proposal->public_id,
            );

            return $product;
        });

        $this->notifyMerchant($proposal->fresh(['merchant.members.user']), 'approved', $notes);

        return $product;
    }

    private function notifyMerchant(CatalogProposal $proposal, string $decision, ?string $notes): void
    {
        $recipients = $proposal->merchant?->members?->where('status', 'active')->pluck('user')->filter()->unique('id') ?? collect();
        foreach ($recipients as $user) {
            $user->notify(new CatalogProposalDecided($proposal, $decision, $notes));
        }
    }
}
