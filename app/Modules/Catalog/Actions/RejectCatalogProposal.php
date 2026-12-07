<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Notifications\CatalogProposalDecided;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectCatalogProposal
{
    public function execute(
        CatalogProposal $proposal,
        User $admin,
        string $reason,
        string $status = 'rejected'
    ): CatalogProposal {
        if (! in_array($status, ['rejected', 'needs_modification'], true)) {
            $status = 'rejected';
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => ['A rejection or modification reason is required.'],
            ]);
        }

        $updated = DB::transaction(function () use ($proposal, $admin, $reason, $status): CatalogProposal {
            $proposal = CatalogProposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if (in_array($proposal->status, ['approved', 'merged'], true)) {
                throw ValidationException::withMessages([
                    'proposal' => ['Cannot reject an already approved or merged proposal.'],
                ]);
            }

            $oldStatus = $proposal->status;

            $proposal->update([
                'status' => $status,
                'rejection_reason' => trim($reason),
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'catalog_proposal.'.$status,
                auditable: $proposal,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $status],
                reason: trim($reason),
                referenceId: $proposal->public_id,
            );

            return $proposal->fresh(['merchant.members.user']);
        });

        $recipients = $updated->merchant?->members?->where('status', 'active')->pluck('user')->filter()->unique('id') ?? collect();
        foreach ($recipients as $user) {
            $user->notify(new CatalogProposalDecided($updated, $status, trim($reason)));
        }

        return $updated;
    }
}
