<?php

namespace App\Services\Settings;

use App\Models\PlatformSetting;
use App\Models\PlatformSettingHistory;
use App\Models\User;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlatformSettingsService
{
    public const CACHE_PREFIX = 'platform_setting:';

    /**
     * Default platform settings across Marketplace, Delivery, and Driver/Vehicle sections.
     *
     * @return array<string, array{group: string, value: mixed, type: string, description_en: string, description_ar: string}>
     */
    public static function defaults(): array
    {
        return [
            'marketplace.platform_name' => [
                'group' => 'marketplace',
                'value' => 'Shaabyati',
                'type' => 'string',
                'description_en' => 'Public platform display name.',
                'description_ar' => 'الاسم العام للمنصة.',
            ],
            'marketplace.default_locale' => [
                'group' => 'marketplace',
                'value' => 'ar',
                'type' => 'string',
                'description_en' => 'Default platform locale (ar or en).',
                'description_ar' => 'اللغة الافتراضية للمنصة.',
            ],
            'marketplace.available_locales' => [
                'group' => 'marketplace',
                'value' => ['ar', 'en'],
                'type' => 'json',
                'description_en' => 'Enabled storefront & portal locales.',
                'description_ar' => 'اللغات المفعلة في المنصة.',
            ],
            'marketplace.default_currency' => [
                'group' => 'marketplace',
                'value' => 'EGP',
                'type' => 'string',
                'description_en' => 'Default marketplace currency.',
                'description_ar' => 'العملة الافتراضية للمنصة.',
            ],
            'marketplace.commission_rate' => [
                'group' => 'marketplace',
                'value' => 10.00,
                'type' => 'float',
                'description_en' => 'Default merchant commission percentage on eligible merchandise (excludes delivery).',
                'description_ar' => 'نسبة عمولة المنصة الافتراضية على قيمة البضائع (باستثناء التوصيل).',
            ],
            'marketplace.min_order_value' => [
                'group' => 'marketplace',
                'value' => 0.00,
                'type' => 'float',
                'description_en' => 'Minimum merchandise order value in EGP (0 = no minimum).',
                'description_ar' => 'الحد الأدنى لقيمة الطلب بالجنيه المصري.',
            ],
            'marketplace.allow_customer_cancellation' => [
                'group' => 'marketplace',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Allow customers to cancel pending suborders before store confirmation.',
                'description_ar' => 'السماح للعميل بإلغاء الطلب قبل تأكيد المتجر.',
            ],
            'marketplace.require_verified_merchant_for_store' => [
                'group' => 'marketplace',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Require approved merchant KYC before store publication.',
                'description_ar' => 'اشتراط توثيق التاجر قبل نشر المتجر.',
            ],
            'marketplace.require_listing_moderation' => [
                'group' => 'marketplace',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Require admin moderation before new listings go live.',
                'description_ar' => 'اشتراط مراجعة الإدارة قبل تفعيل العروض الجديدة.',
            ],
            'delivery.rate_per_km' => [
                'group' => 'delivery',
                'value' => 11.00,
                'type' => 'float',
                'description_en' => 'Customer delivery rate in EGP per applicable kilometre.',
                'description_ar' => 'تكلفة التوصيل للعميل بالجنيه المصري لكل كيلومتر.',
            ],
            'delivery.max_weight_kg' => [
                'group' => 'delivery',
                'value' => 20.00,
                'type' => 'float',
                'description_en' => 'Maximum allowable delivery order weight in kg.',
                'description_ar' => 'الحد الأقصى لوزن طلب التوصيل بالكيلوجرام.',
            ],
            'delivery.max_customer_fee' => [
                'group' => 'delivery',
                'value' => 30.00,
                'type' => 'float',
                'description_en' => 'Maximum delivery fee charged to the customer in EGP (0 = no cap).',
                'description_ar' => 'الحد الأقصى لرسوم التوصيل على العميل بالجنيه المصري (0 = بدون سقف).',
            ],
            'delivery.cod_fee' => [
                'group' => 'delivery',
                'value' => 12.00,
                'type' => 'float',
                'description_en' => 'Extra Cash on Delivery fee charged to the customer in EGP.',
                'description_ar' => 'رسوم الدفع عند الاستلام الإضافية على العميل بالجنيه المصري.',
            ],
            'delivery.free_shipping_threshold' => [
                'group' => 'delivery',
                'value' => 2000.00,
                'type' => 'float',
                'description_en' => 'Order subtotal threshold in EGP above which shipping is free (0 = disabled).',
                'description_ar' => 'الحد الأدنى لإجمالي المنتجات بالجنيه المصري للحصول على شحن مجاني (0 = معطل).',
            ],
            'settlement.timezone' => [
                'group' => 'marketplace',
                'value' => 'Africa/Cairo',
                'type' => 'string',
                'description_en' => 'Authoritative timezone for weekly merchant settlement cutoffs.',
                'description_ar' => 'المنطقة الزمنية المعتمدة لفترات التسوية الأسبوعية.',
            ],
            'settlement.payout_day' => [
                'group' => 'marketplace',
                'value' => 'thursday',
                'type' => 'string',
                'description_en' => 'Weekly merchant payout day.',
                'description_ar' => 'يوم صرف تسويات التجار الأسبوعي.',
            ],
            'settlement.payout_window_start' => [
                'group' => 'marketplace',
                'value' => '12:00',
                'type' => 'string',
                'description_en' => 'Weekly payout window start time (Cairo).',
                'description_ar' => 'بداية نافذة الصرف الأسبوعية (بتوقيت القاهرة).',
            ],
            'settlement.payout_window_end' => [
                'group' => 'marketplace',
                'value' => '17:00',
                'type' => 'string',
                'description_en' => 'Weekly payout window end time (Cairo).',
                'description_ar' => 'نهاية نافذة الصرف الأسبوعية (بتوقيت القاهرة).',
            ],
            'settlement.suspended_all' => [
                'group' => 'marketplace',
                'value' => false,
                'type' => 'boolean',
                'description_en' => 'Temporarily suspend all merchant payouts.',
                'description_ar' => 'تعليق كافة مدفوعات التجار مؤقتاً.',
            ],
            'settlement.suspended_methods' => [
                'group' => 'marketplace',
                'value' => [],
                'type' => 'json',
                'description_en' => 'Payout methods currently suspended (instapay, bank_transfer, cash).',
                'description_ar' => 'طرق الدفع المعلقة مؤقتاً.',
            ],
            'settlement.suspension_reason' => [
                'group' => 'marketplace',
                'value' => '',
                'type' => 'string',
                'description_en' => 'Reason for current payout suspension.',
                'description_ar' => 'سبب تعليق المدفوعات الحالي.',
            ],
            'delivery.subsidies_enabled' => [
                'group' => 'delivery',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Enable platform-funded delivery subsidy rules.',
                'description_ar' => 'تفعيل قواعد دعم التوصيل الممولة من المنصة.',
            ],
            'driver_vehicle.require_driver_verification' => [
                'group' => 'driver_vehicle',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Require verified driver KYC before claiming deliveries.',
                'description_ar' => 'اشتراط توثيق السائق قبل استلام طلبات التوصيل.',
            ],
            'driver_vehicle.require_vehicle_verification' => [
                'group' => 'driver_vehicle',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Require verified vehicle documents before dispatch.',
                'description_ar' => 'اشتراط توثيق المركبة قبل التشغيل.',
            ],
            'driver_vehicle.delivery_enabled' => [
                'group' => 'driver_vehicle',
                'value' => true,
                'type' => 'boolean',
                'description_en' => 'Global toggle for open delivery availability.',
                'description_ar' => 'تفعيل أو إيقاف خدمة التوصيل المفتوح.',
            ],
            'driver.base_route_pay' => [
                'group' => 'driver_vehicle',
                'value' => 40.00,
                'type' => 'float',
                'description_en' => 'Base route compensation for on-demand motorcycle drivers (EGP).',
                'description_ar' => 'الأجر الأساسي للرحلة لسائقي الموتوسيكل (جنيه مصري).',
            ],
            'driver.distance_rate_per_km' => [
                'group' => 'driver_vehicle',
                'value' => 2.00,
                'type' => 'float',
                'description_en' => 'Distance compensation rate per km (EGP/km).',
                'description_ar' => 'أجر المسافة لكل كيلومتر (جنيه/كم).',
            ],
            'driver.extra_merchant_pickup_pay' => [
                'group' => 'driver_vehicle',
                'value' => 10.00,
                'type' => 'float',
                'description_en' => 'Additional compensation per extra merchant pickup beyond the first (EGP).',
                'description_ar' => 'بدل إضافي لكل متجر استلام إضافي بعد المتجر الأول (جنيه مصري).',
            ],
            'driver.max_cash_holding_limit' => [
                'group' => 'driver_vehicle',
                'value' => 5000.00,
                'type' => 'float',
                'description_en' => 'Maximum COD cash a driver should hold before an admin alert triggers (EGP).',
                'description_ar' => 'الحد الأقصى لنقدية الدفع عند الاستلام لدى السائق قبل التنبيه (جنيه مصري).',
            ],
        ];
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        return Cache::remember(self::CACHE_PREFIX.$key, 300, function () use ($key, $fallback): mixed {
            $setting = PlatformSetting::query()->where('key', $key)->first();
            if ($setting !== null) {
                return $setting->decodedValue();
            }

            return self::defaults()[$key]['value'] ?? $fallback;
        });
    }

    public function getFloat(string $key, float $fallback = 0.0): float
    {
        return (float) $this->get($key, $fallback);
    }

    public function getBool(string $key, bool $fallback = false): bool
    {
        return (bool) $this->get($key, $fallback);
    }

    /**
     * Persist a setting value, record version history, and write an admin audit log.
     */
    public function set(string $key, mixed $newValue, ?User $admin = null, ?string $reason = null): PlatformSetting
    {
        $meta = self::defaults()[$key] ?? [
            'group' => 'marketplace',
            'type' => is_bool($newValue) ? 'boolean' : (is_array($newValue) ? 'json' : 'string'),
            'description_en' => $key,
            'description_ar' => $key,
        ];

        $serialized = match ($meta['type']) {
            'boolean' => filter_var($newValue, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'json' => json_encode($newValue, JSON_UNESCAPED_UNICODE),
            default => (string) $newValue,
        };

        return DB::transaction(function () use ($key, $meta, $serialized, $admin, $reason): PlatformSetting {
            $setting = PlatformSetting::query()->where('key', $key)->lockForUpdate()->first();
            $oldValue = $setting?->value;

            if ($setting === null) {
                $setting = PlatformSetting::create([
                    'key' => $key,
                    'group' => $meta['group'],
                    'value' => $serialized,
                    'type' => $meta['type'],
                    'description_en' => $meta['description_en'],
                    'description_ar' => $meta['description_ar'],
                    'updated_by' => $admin?->id,
                ]);
            } elseif ($oldValue !== $serialized) {
                $setting->update([
                    'value' => $serialized,
                    'updated_by' => $admin?->id,
                ]);
            }

            if ($oldValue !== $serialized) {
                PlatformSettingHistory::create([
                    'platform_setting_id' => $setting->id,
                    'key' => $key,
                    'old_value' => $oldValue,
                    'new_value' => $serialized,
                    'reason' => $reason,
                    'changed_by' => $admin?->id,
                ]);

                AdminAuditService::log(
                    admin: $admin,
                    action: 'setting.updated',
                    auditable: $setting,
                    oldValues: ['key' => $key, 'value' => $oldValue],
                    newValues: ['key' => $key, 'value' => $serialized],
                    reason: $reason,
                    referenceId: $key,
                );

                // Keep global PlatformCommissionConfig synced for future transactions only
                if ($key === 'marketplace.commission_rate') {
                    PlatformCommissionConfig::query()
                        ->where('scope_type', 'global')
                        ->where('is_active', true)
                        ->update(['is_active' => false]);

                    PlatformCommissionConfig::create([
                        'scope_type' => 'global',
                        'scope_id' => null,
                        'percentage_rate' => (float) $serialized,
                        'fixed_fee' => 0,
                        'is_active' => true,
                        'updated_by' => $admin?->id,
                    ]);
                }
            }

            Cache::forget(self::CACHE_PREFIX.$key);

            return $setting;
        });
    }

    /**
     * Return all settings grouped by section, hydrating defaults for unpersisted keys.
     *
     * @return array<string, array<string, mixed>>
     */
    public function allGrouped(): array
    {
        $stored = PlatformSetting::query()->get()->keyBy('key');
        $grouped = ['marketplace' => [], 'delivery' => [], 'driver_vehicle' => []];

        foreach (self::defaults() as $key => $meta) {
            $row = $stored->get($key);
            $grouped[$meta['group']][$key] = [
                'value' => $row ? $row->decodedValue() : $meta['value'],
                'type' => $meta['type'],
                'description_en' => $meta['description_en'],
                'description_ar' => $meta['description_ar'],
                'updated_at' => $row?->updated_at,
            ];
        }

        return $grouped;
    }
}
