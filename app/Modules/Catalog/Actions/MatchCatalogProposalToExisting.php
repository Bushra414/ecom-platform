<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Notifications\CatalogProposalDecided;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MatchCatalogProposalToExisting
{
    public function execute(
        CatalogProposal $proposal,
        Product $targetProduct,
        User $admin,
        ?ProductVariant $targetVariant = null,
        ?string $notes = null,
        bool $markAsDuplicate = false
    ): CatalogProposal {
        $updated = DB::transaction(function () use ($proposal, $targetProduct, $targetVariant, $admin, $notes, $markAsDuplicate): CatalogProposal {
            $proposal = CatalogProposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if (in_array($proposal->status, ['approved', 'merged'], true)) {
                throw ValidationException::withMessages([
                    'proposal' => ['This catalog proposal has already been finalized.'],
                ]);
            }

            $variant = $targetVariant ?? $targetProduct->variants()->first();
            if ($proposal->listing_id && $proposal->listing && $variant) {
                $proposal->listing->update(['product_variant_id' => $variant->id]);
            }

            $oldStatus = $proposal->status;
            $newStatus = $markAsDuplicate ? 'duplicate' : 'approved';

            $proposal->update([
                'status' => $newStatus,
                'canonical_product_id' => $targetProduct->id,
                'admin_notes' => $notes,
                'rejection_reason' => null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'catalog_proposal.matched_existing',
                auditable: $proposal,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus, 'canonical_product_id' => $targetProduct->public_id],
                reason: $notes,
                referenceId: $proposal->public_id,
            );

            return $proposal->fresh(['merchant.members.user', 'canonicalProduct']);
        });

        $recipients = $updated->merchant?->members?->where('status', 'active')->pluck('user')->filter()->unique('id') ?? collect();
        foreach ($recipients as $user) {
            $user->notify(new CatalogProposalDecided($updated, 'matched', $notes));
        }

        return $updated;
    }
}
