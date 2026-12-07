<?php

namespace App\Services\Security;

use App\Models\User;
use App\Modules\Moderation\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AdminAuditService
{
    /**
     * Record an immutable administrative audit event.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function log(
        ?User $admin,
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?string $referenceId = null,
        ?Request $request = null,
    ): AdminAuditLog {
        $req = $request ?? request();

        return AdminAuditLog::create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable ? (string) ($auditable->getAttribute('public_id') ?? $auditable->getKey()) : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'reference_id' => $referenceId,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 255) : null,
        ]);
    }
}
