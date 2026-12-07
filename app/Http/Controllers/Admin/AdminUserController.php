<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(): View
    {
        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'admin', 'finance_operator', 'market_moderator', 'verification_reviewer']))
            ->with('roles', 'permissions')
            ->latest()
            ->paginate(20);

        $roles = Role::query()->where('guard_name', 'web')->whereIn('name', ['super_admin', 'admin', 'finance_operator', 'market_moderator', 'verification_reviewer'])->get();
        $permissions = Permission::query()->where('guard_name', 'web')->orderBy('name')->get();

        return view('admin.users.index', compact('admins', 'roles', 'permissions'));
    }

    public function updateRoles(User $adminUser, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:super_admin,admin,finance_operator,market_moderator,verification_reviewer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldRoles = $adminUser->getRoleNames()->values()->all();
        $adminUser->syncRoles($validated['roles']);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'admin.roles_updated',
            auditable: $adminUser,
            oldValues: ['roles' => $oldRoles],
            newValues: ['roles' => $validated['roles']],
            reason: $validated['reason'],
            referenceId: $adminUser->public_id,
        );

        return back()->with('success', __('Administrator roles updated and audited.'));
    }
}
