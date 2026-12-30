<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSettingHistory;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Delivery\Services\DeliverySubsidyTierValidator;
use App\Services\Security\AdminAuditService;
use App\Services\Settings\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function index(PlatformSettingsService $settings, DeliverySubsidyTierValidator $tierValidator): View
    {
        $grouped = $settings->allGrouped();
        $subsidyTiers = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->orderBy('min_order_value')
            ->orderBy('id')
            ->get();
        $legacySubsidyRules = DeliverySubsidyRule::query()
            ->where('is_legacy_fixed', true)
            ->orderByDesc('id')
            ->get();
        $subsidyRules = $subsidyTiers;
        $subsidyGapWarnings = $tierValidator->detectActiveRangeGaps();
        $histories = PlatformSettingHistory::query()
            ->with('changer')
            ->latest('created_at')
            ->take(25)
            ->get();

        return view('admin.settings.index', compact(
            'grouped',
            'subsidyRules',
            'subsidyTiers',
            'legacySubsidyRules',
            'subsidyGapWarnings',
            'histories'
        ));
    }

    public function updateMarketplace(Request $request, PlatformSettingsService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:120'],
            'default_locale' => ['required', 'string', 'in:ar,en'],
            'available_locales' => ['required', 'array', 'min:1'],
            'available_locales.*' => ['in:ar,en'],
            'default_currency' => ['required', 'string', 'in:EGP'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'min_order_value' => ['required', 'numeric', 'min:0', 'max:100000'],
            'allow_customer_cancellation' => ['nullable', 'boolean'],
            'require_verified_merchant_for_store' => ['nullable', 'boolean'],
            'require_listing_moderation' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = $validated['reason'] ?? 'Updated marketplace settings';
        $user = $request->user();

        $settings->set('marketplace.platform_name', $validated['platform_name'], $user, $reason);
        $settings->set('marketplace.default_locale', $validated['default_locale'], $user, $reason);
        $settings->set('marketplace.available_locales', array_values($validated['available_locales']), $user, $reason);
        $settings->set('marketplace.default_currency', $validated['default_currency'], $user, $reason);
        $settings->set('marketplace.commission_rate', (float) $validated['commission_rate'], $user, $reason);
        $settings->set('marketplace.min_order_value', (float) $validated['min_order_value'], $user, $reason);
        $settings->set('marketplace.allow_customer_cancellation', $request->boolean('allow_customer_cancellation'), $user, $reason);
        $settings->set('marketplace.require_verified_merchant_for_store', $request->boolean('require_verified_merchant_for_store'), $user, $reason);
        $settings->set('marketplace.require_listing_moderation', $request->boolean('require_listing_moderation'), $user, $reason);

        return back()->with('success', __('Marketplace settings saved and versioned.'));
    }

    public function updateDelivery(Request $request, PlatformSettingsService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'rate_per_km' => ['required', 'numeric', 'min:1', 'max:500'],
            'max_weight_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            'max_customer_fee' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'cod_fee' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'subsidies_enabled' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = $validated['reason'] ?? 'Updated customer delivery pricing settings';
        $user = $request->user();

        $settings->set('delivery.rate_per_km', (float) $validated['rate_per_km'], $user, $reason);
        $settings->set('delivery.max_weight_kg', (float) $validated['max_weight_kg'], $user, $reason);
        if (array_key_exists('max_customer_fee', $validated) && $validated['max_customer_fee'] !== null) {
            $settings->set('delivery.max_customer_fee', (float) $validated['max_customer_fee'], $user, $reason);
        }
        if (array_key_exists('cod_fee', $validated) && $validated['cod_fee'] !== null) {
            $settings->set('delivery.cod_fee', (float) $validated['cod_fee'], $user, $reason);
        }
        if (array_key_exists('free_shipping_threshold', $validated) && $validated['free_shipping_threshold'] !== null) {
            $settings->set('delivery.free_shipping_threshold', (float) $validated['free_shipping_threshold'], $user, $reason);
        }
        $settings->set('delivery.subsidies_enabled', $request->boolean('subsidies_enabled'), $user, $reason);

        return back()->with('success', __('Delivery pricing settings updated.'));
    }

    public function updateDriverVehicle(Request $request, PlatformSettingsService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'require_driver_verification' => ['nullable', 'boolean'],
            'require_vehicle_verification' => ['nullable', 'boolean'],
            'delivery_enabled' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = $validated['reason'] ?? 'Updated driver & vehicle settings';
        $user = $request->user();

        $settings->set('driver_vehicle.require_driver_verification', $request->boolean('require_driver_verification'), $user, $reason);
        $settings->set('driver_vehicle.require_vehicle_verification', $request->boolean('require_vehicle_verification'), $user, $reason);
        $settings->set('driver_vehicle.delivery_enabled', $request->boolean('delivery_enabled'), $user, $reason);

        return back()->with('success', __('Driver & vehicle operational settings updated.'));
    }

    public function storeSubsidyRule(Request $request, DeliverySubsidyTierValidator $tierValidator): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'min_order_value' => ['required', 'numeric', 'min:0'],
            'max_order_value' => ['nullable', 'numeric', 'gt:min_order_value'],
            'subsidy_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_platform_subsidy' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ];

        $tierValidator->validateForSave($payload);

        $pct = round((float) $validated['subsidy_percentage'], 2);

        $rule = DeliverySubsidyRule::create([
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'min_order_value' => $validated['min_order_value'],
            'max_order_value' => $validated['max_order_value'] ?? null,
            'subsidy_type' => 'percentage',
            'subsidy_value' => $pct,
            'subsidy_percentage' => $pct,
            'max_platform_subsidy' => $validated['max_platform_subsidy'] ?? null,
            'priority' => 100,
            'effective_from' => $validated['effective_from'] ?? null,
            'effective_to' => $validated['effective_to'] ?? null,
            'is_active' => $payload['is_active'],
            'is_legacy_fixed' => false,
            'created_by' => $request->user()?->id,
        ]);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'delivery_subsidy_rule.created',
            auditable: $rule,
            newValues: $rule->only(['name_en', 'name_ar', 'min_order_value', 'max_order_value', 'subsidy_percentage', 'max_platform_subsidy', 'is_active']),
            referenceId: $rule->public_id,
        );

        return back()->with('success', __('Delivery subsidy tier created.'));
    }

    public function updateSubsidyRule(DeliverySubsidyRule $rule, Request $request, DeliverySubsidyTierValidator $tierValidator): RedirectResponse
    {
        if ($rule->is_legacy_fixed) {
            throw ValidationException::withMessages([
                'rule' => ['Legacy fixed subsidy rules are read-only and archived. Create a percentage-based tier instead.'],
            ]);
        }

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'min_order_value' => ['required', 'numeric', 'min:0'],
            'max_order_value' => ['nullable', 'numeric', 'gt:min_order_value'],
            'subsidy_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_platform_subsidy' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ];

        $tierValidator->validateForSave($payload, $rule);

        $old = $rule->only(['name_en', 'name_ar', 'min_order_value', 'max_order_value', 'subsidy_percentage', 'max_platform_subsidy', 'is_active']);
        $pct = round((float) $validated['subsidy_percentage'], 2);

        $rule->update([
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'min_order_value' => $validated['min_order_value'],
            'max_order_value' => $validated['max_order_value'] ?? null,
            'subsidy_type' => 'percentage',
            'subsidy_value' => $pct,
            'subsidy_percentage' => $pct,
            'max_platform_subsidy' => $validated['max_platform_subsidy'] ?? null,
            'effective_from' => $validated['effective_from'] ?? null,
            'effective_to' => $validated['effective_to'] ?? null,
            'is_active' => $payload['is_active'],
        ]);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'delivery_subsidy_rule.updated',
            auditable: $rule,
            oldValues: $old,
            newValues: $rule->only(['name_en', 'name_ar', 'min_order_value', 'max_order_value', 'subsidy_percentage', 'max_platform_subsidy', 'is_active']),
            referenceId: $rule->public_id,
        );

        return back()->with('success', __('Delivery subsidy tier updated.'));
    }

    public function toggleSubsidyRule(DeliverySubsidyRule $rule, Request $request, DeliverySubsidyTierValidator $tierValidator): RedirectResponse
    {
        if ($rule->is_legacy_fixed) {
            return back()->with('error', __('Legacy fixed subsidy rules cannot be re-activated.'));
        }

        $old = $rule->is_active;
        $nextState = ! $old;

        if ($nextState) {
            $tierValidator->validateForSave([
                'min_order_value' => $rule->min_order_value,
                'max_order_value' => $rule->max_order_value,
                'subsidy_percentage' => $rule->subsidy_percentage,
                'max_platform_subsidy' => $rule->max_platform_subsidy,
                'is_active' => true,
            ], $rule);
        }

        $rule->update(['is_active' => $nextState]);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'delivery_subsidy_rule.toggled',
            auditable: $rule,
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => $rule->is_active],
            referenceId: $rule->public_id,
        );

        return back()->with('success', __('Delivery subsidy tier status updated.'));
    }

    public function destroySubsidyRule(DeliverySubsidyRule $rule, Request $request): RedirectResponse
    {
        if ($rule->isReferencedByOrders()) {
            return back()->with('error', __('Cannot delete a subsidy tier referenced by historical orders. Deactivate it instead.'));
        }

        $snapshot = $rule->only(['public_id', 'name_en', 'name_ar', 'min_order_value', 'max_order_value', 'subsidy_percentage']);
        $publicId = $rule->public_id;
        $rule->delete();

        AdminAuditService::log(
            admin: $request->user(),
            action: 'delivery_subsidy_rule.deleted',
            auditable: $rule,
            oldValues: $snapshot,
            referenceId: $publicId,
        );

        return back()->with('success', __('Delivery subsidy tier deleted.'));
    }
}
