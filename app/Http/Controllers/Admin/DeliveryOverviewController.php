<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryMatchingConfig;
use App\Modules\Delivery\Models\DeliveryPriceEstimate;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Modules\Delivery\Models\VehicleType;
use App\Services\Finance\Money;
use Illuminate\View\View;

class DeliveryOverviewController extends Controller
{
    public function index(): View
    {
        $driverStats = [
            'total' => Driver::count(),
            'pending' => Driver::where('verification_status', DriverVerificationStatus::Pending)->count(),
            'verified' => Driver::where('verification_status', DriverVerificationStatus::Verified)->count(),
            'rejected' => Driver::where('verification_status', DriverVerificationStatus::Rejected)->count(),
            'active' => Driver::where('account_status', DriverAccountStatus::Active)->count(),
            'suspended' => Driver::where('account_status', DriverAccountStatus::Suspended)->count(),
        ];

        $vehicleStats = [
            'total' => DriverVehicle::count(),
            'verified' => DriverVehicle::where('verification_status', VehicleVerificationStatus::Verified)->count(),
            'pending' => DriverVehicle::where('verification_status', VehicleVerificationStatus::Pending)->count(),
            'types_count' => VehicleType::count(),
        ];

        $activePricingConfigs = DeliveryPricingConfig::where('is_active', true)->get();
        $activeMatchingConfig = DeliveryMatchingConfig::where('is_active', true)->first();
        $recentEstimatesCount = DeliveryPriceEstimate::count();
        $recentEstimates = DeliveryPriceEstimate::with(['vehicleType', 'pricingConfig'])->latest()->take(5)->get();

        $activeDeliveriesCount = DeliveryAssignment::query()
            ->whereIn('status', ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination'])
            ->count();

        $outstandingDriverCod = Money::toFloat(
            DeliveryTransaction::query()
                ->where('handoff_status', '!=', 'settled')
                ->get()
                ->sum(fn (DeliveryTransaction $tx): int => $tx->outstandingPiasters())
        );

        $openDiscrepanciesCount = FinancialDiscrepancy::query()
            ->where('status', '!=', 'resolved')
            ->count();

        return view('admin.delivery.overview', compact(
            'driverStats',
            'vehicleStats',
            'activePricingConfigs',
            'activeMatchingConfig',
            'recentEstimatesCount',
            'recentEstimates',
            'activeDeliveriesCount',
            'outstandingDriverCod',
            'openDiscrepanciesCount',
        ));
    }
}
