<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Orders\Models\PayoutHoliday;
use App\Services\Security\AdminAuditService;
use App\Services\Settings\PlatformSettingsService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class SettlementScheduleService
{
    public const DEFAULT_TIMEZONE = 'Africa/Cairo';

    public function __construct(
        private readonly PlatformSettingsService $settings,
    ) {}

    public function timezone(): string
    {
        $tz = (string) $this->settings->get('settlement.timezone', self::DEFAULT_TIMEZONE);

        return in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : self::DEFAULT_TIMEZONE;
    }

    /**
     * Compute the completed weekly Friday 00:00:00 -> Wednesday 23:59:59 settlement window
     * in Africa/Cairo and convert boundaries to UTC for querying database timestamps.
     *
     * @return array{
     *     timezone: string,
     *     period_key: string,
     *     period_start_cairo: Carbon,
     *     period_end_cairo: Carbon,
     *     period_start_utc: Carbon,
     *     period_end_utc: Carbon,
     *     nominal_payout_date: Carbon,
     *     scheduled_for: Carbon
     * }
     */
    public function computePreviousWeeklyPeriod(?CarbonInterface $referenceDate = null): array
    {
        $tz = $this->timezone();
        $nowCairo = $referenceDate !== null
            ? Carbon::instance($referenceDate)->copy()->setTimezone($tz)
            : Carbon::now($tz);

        // Most recent Thursday on or before referenceDate is the payout day;
        // the completed period is the Friday..Wednesday immediately preceding that Thursday.
        $thursday = $nowCairo->copy()->startOfDay();
        if ($thursday->dayOfWeek !== CarbonInterface::THURSDAY) {
            $thursday = $thursday->previous(CarbonInterface::THURSDAY)->startOfDay();
        }

        $periodEndCairo = $thursday->copy()->subDay()->endOfDay(); // Wednesday 23:59:59.999999 Cairo
        $periodStartCairo = $periodEndCairo->copy()->subDays(5)->startOfDay(); // Friday 00:00:00 Cairo

        $scheduledFor = $this->resolveNextWorkingPayoutDate($thursday);
        $periodKey = $periodStartCairo->format('Y-m-d').'_'.$periodEndCairo->format('Y-m-d');

        return [
            'timezone' => $tz,
            'period_key' => $periodKey,
            'period_start_cairo' => $periodStartCairo,
            'period_end_cairo' => $periodEndCairo,
            'period_start_utc' => $periodStartCairo->copy()->utc(),
            'period_end_utc' => $periodEndCairo->copy()->utc(),
            'nominal_payout_date' => $thursday,
            'scheduled_for' => $scheduledFor,
        ];
    }

    /**
     * Resolve the next working day on or after $candidateDate by skipping configured holidays
     * (exact date or recurring annual month/day).
     */
    public function resolveNextWorkingPayoutDate(CarbonInterface $candidateDate): Carbon
    {
        $tz = $this->timezone();
        $cursor = Carbon::instance($candidateDate)->copy()->setTimezone($tz)->startOfDay();

        $holidays = PayoutHoliday::query()->get(['date', 'is_recurring_annual']);
        $exactDates = [];
        $recurringMonthDays = [];

        foreach ($holidays as $holiday) {
            $exactDates[$holiday->date->toDateString()] = true;
            if ($holiday->is_recurring_annual) {
                $recurringMonthDays[$holiday->date->format('m-d')] = true;
            }
        }

        for ($i = 0; $i < 60; $i++) {
            $isHoliday = isset($exactDates[$cursor->toDateString()])
                || isset($recurringMonthDays[$cursor->format('m-d')]);

            if (! $isHoliday) {
                return $cursor;
            }

            $cursor->addDay();
        }

        return $cursor;
    }

    public function isMethodSuspended(string $method): bool
    {
        if ($this->settings->getBool('settlement.suspended_all', false)) {
            return true;
        }

        $methods = $this->settings->get('settlement.suspended_methods', []);

        return is_array($methods) && in_array($method, $methods, true);
    }

    /**
     * @return array{suspended_all: bool, suspended_methods: array<int, string>, reason: string}
     */
    public function suspensionState(): array
    {
        $methods = $this->settings->get('settlement.suspended_methods', []);

        return [
            'suspended_all' => $this->settings->getBool('settlement.suspended_all', false),
            'suspended_methods' => is_array($methods) ? array_values($methods) : [],
            'reason' => (string) $this->settings->get('settlement.suspension_reason', ''),
        ];
    }

    /**
     * @param  array<int, string>  $methods
     */
    public function suspend(User $admin, bool $suspendAll, array $methods, string $reason): void
    {
        $this->settings->set('settlement.suspended_all', $suspendAll, $admin, $reason);
        $this->settings->set('settlement.suspended_methods', array_values(array_unique($methods)), $admin, $reason);
        $this->settings->set('settlement.suspension_reason', $reason, $admin, $reason);

        AdminAuditService::log(
            admin: $admin,
            action: 'settlement.payouts_suspended',
            auditable: $admin,
            newValues: ['suspended_all' => $suspendAll, 'methods' => array_values($methods)],
            reason: $reason,
        );
    }

    public function resume(User $admin, ?string $reason = null): void
    {
        $this->settings->set('settlement.suspended_all', false, $admin, $reason ?? 'Resumed payouts');
        $this->settings->set('settlement.suspended_methods', [], $admin, $reason ?? 'Resumed payouts');
        $this->settings->set('settlement.suspension_reason', '', $admin, $reason ?? 'Resumed payouts');

        AdminAuditService::log(
            admin: $admin,
            action: 'settlement.payouts_resumed',
            auditable: $admin,
            newValues: ['suspended_all' => false, 'methods' => []],
            reason: $reason,
        );
    }
}
