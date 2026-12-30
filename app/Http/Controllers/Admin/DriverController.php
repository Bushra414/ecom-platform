<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StreamsPrivateDocuments;
use App\Http\Controllers\Controller;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverReconciliation;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Services\DriverReconciliationService;
use App\Modules\Orders\Models\Suborder;
use App\Services\Finance\Money;
use App\Services\Images\ImageUploadService;
use App\Services\Security\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DriverController extends Controller
{
    use StreamsPrivateDocuments;

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $verificationStatus = $request->query('verification_status');
        $accountStatus = $request->query('account_status');

        $query = Driver::query()->with(['vehicles.vehicleType', 'verifiedBy']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%");
            });
        }

        if ($verificationStatus) {
            $query->where('verification_status', $verificationStatus);
        }

        if ($accountStatus) {
            $query->where('account_status', $accountStatus);
        }

        $drivers = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Driver::count(),
            'pending' => Driver::where('verification_status', DriverVerificationStatus::Pending)->count(),
            'verified' => Driver::where('verification_status', DriverVerificationStatus::Verified)->count(),
            'suspended' => Driver::where('account_status', DriverAccountStatus::Suspended)->count(),
        ];

        return view('admin.drivers.index', compact('drivers', 'search', 'verificationStatus', 'accountStatus', 'stats'));
    }

    public function create(): View
    {
        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.drivers.create', compact('vehicleTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:32', 'unique:drivers,national_id'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'license_number' => ['required', 'string', 'max:50'],
            'license_expiry' => ['nullable', 'date'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'national_id_front' => ['nullable', 'image', 'max:4096'],
            'national_id_back' => ['nullable', 'image', 'max:4096'],
            'license_front' => ['nullable', 'image', 'max:4096'],
            'license_back' => ['nullable', 'image', 'max:4096'],

            // Optional initial vehicle
            'has_vehicle' => ['nullable', 'boolean'],
            'vehicle_type_id' => ['nullable', 'required_if:has_vehicle,1', 'exists:vehicle_types,id'],
            'plate_number' => ['nullable', 'required_if:has_vehicle,1', 'string', 'max:32'],
            'make' => ['nullable', 'required_if:has_vehicle,1', 'string', 'max:50'],
            'model' => ['nullable', 'required_if:has_vehicle,1', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'between:1990,2035'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        $data = [
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'] ?? null,
            'national_id' => $validated['national_id'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'license_number' => $validated['license_number'],
            'license_expiry' => $validated['license_expiry'] ?? null,
            'admin_notes' => $validated['admin_notes'] ?? null,
            'created_by_admin' => true,
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
        ];

        $imageUpload = app(ImageUploadService::class);
        $driverRef = $validated['national_id'];

        if ($request->hasFile('photo')) {
            $data['photo_key'] = $imageUpload->upload($request->file('photo'), 'drivers', $driverRef)['object_key'];
        }
        if ($request->hasFile('national_id_front')) {
            $data['national_id_front_key'] = $imageUpload->uploadImageOrPdf($request->file('national_id_front'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('national_id_back')) {
            $data['national_id_back_key'] = $imageUpload->uploadImageOrPdf($request->file('national_id_back'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('license_front')) {
            $data['license_front_key'] = $imageUpload->uploadImageOrPdf($request->file('license_front'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('license_back')) {
            $data['license_back_key'] = $imageUpload->uploadImageOrPdf($request->file('license_back'), 'driver_documents', $driverRef)['object_key'];
        }

        $driver = Driver::create($data);

        if (! empty($validated['has_vehicle']) && ! empty($validated['vehicle_type_id'])) {
            DriverVehicle::create([
                'driver_id' => $driver->id,
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'plate_number' => $validated['plate_number'],
                'make' => $validated['make'],
                'model' => $validated['model'],
                'year' => $validated['year'] ?? null,
                'color' => $validated['color'] ?? null,
                'verification_status' => VehicleVerificationStatus::Pending,
            ]);
        }

        return localized_redirect('admin.drivers.show', $driver)
            ->with('success', app()->getLocale() === 'ar' ? 'تم تسجيل المندوب بنجاح.' : 'Driver registered successfully.');
    }

    public function show(Driver $driver): View
    {
        $driver->load(['vehicles.vehicleType', 'verifiedBy', 'user']);
        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('sort_order')->get();

        $assignedDeliveries = Suborder::where('driver_id', $driver->id)->count();
        $completedDeliveries = Suborder::where('driver_id', $driver->id)->whereIn('status', ['delivered', 'completed'])->count();
        $cancelledDeliveries = Suborder::where('driver_id', $driver->id)->where('status', 'cancelled')->count();

        $transactions = DeliveryTransaction::where('driver_id', $driver->id)->with(['order', 'suborder'])->latest()->take(25)->get();
        $reconciliations = DriverReconciliation::where('driver_id', $driver->id)->with('reconciler')->latest()->take(15)->get();

        $outstandingCash = (float) DeliveryTransaction::where('driver_id', $driver->id)
            ->where('handoff_status', '!=', 'settled')
            ->selectRaw('COALESCE(SUM(cash_collected - cash_handed_over), 0) as amt')
            ->value('amt');
        $totalCompensation = (float) DeliveryTransaction::where('driver_id', $driver->id)->sum('driver_compensation');

        $pendingHandoff = $reconciliations->firstWhere('status', 'submitted');
        $discrepancies = FinancialDiscrepancy::query()
            ->where('source_type', DriverReconciliation::class)
            ->whereIn('source_id', $reconciliations->pluck('id')->all())
            ->latest('id')
            ->get();

        return view('admin.drivers.show', compact(
            'driver',
            'vehicleTypes',
            'assignedDeliveries',
            'completedDeliveries',
            'cancelledDeliveries',
            'transactions',
            'reconciliations',
            'pendingHandoff',
            'discrepancies',
            'outstandingCash',
            'totalCompensation'
        ));
    }

    public function edit(Driver $driver): View
    {
        return view('admin.drivers.edit', compact('driver'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:32', Rule::unique('drivers', 'national_id')->ignore($driver->id)],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'license_number' => ['required', 'string', 'max:50'],
            'license_expiry' => ['nullable', 'date'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'national_id_front' => ['nullable', 'image', 'max:4096'],
            'national_id_back' => ['nullable', 'image', 'max:4096'],
            'license_front' => ['nullable', 'image', 'max:4096'],
            'license_back' => ['nullable', 'image', 'max:4096'],
        ]);

        $data = [
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'] ?? null,
            'national_id' => $validated['national_id'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'license_number' => $validated['license_number'],
            'license_expiry' => $validated['license_expiry'] ?? null,
            'admin_notes' => $validated['admin_notes'] ?? null,
        ];

        $imageUpload = app(ImageUploadService::class);
        $driverRef = $validated['national_id'];

        if ($request->hasFile('photo')) {
            $data['photo_key'] = $imageUpload->upload($request->file('photo'), 'drivers', $driverRef)['object_key'];
        }
        if ($request->hasFile('national_id_front')) {
            $data['national_id_front_key'] = $imageUpload->uploadImageOrPdf($request->file('national_id_front'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('national_id_back')) {
            $data['national_id_back_key'] = $imageUpload->uploadImageOrPdf($request->file('national_id_back'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('license_front')) {
            $data['license_front_key'] = $imageUpload->uploadImageOrPdf($request->file('license_front'), 'driver_documents', $driverRef)['object_key'];
        }
        if ($request->hasFile('license_back')) {
            $data['license_back_key'] = $imageUpload->uploadImageOrPdf($request->file('license_back'), 'driver_documents', $driverRef)['object_key'];
        }

        $driver->update($data);

        return localized_redirect('admin.drivers.show', $driver)
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث بيانات المندوب بنجاح.' : 'Driver details updated successfully.');
    }

    public function verify(Request $request, Driver $driver): RedirectResponse
    {
        DB::transaction(function () use ($driver): void {
            $vehicle = $driver->vehicles()->latest('id')->first();
            $adminId = auth()->id();

            if ($vehicle !== null) {
                $vehicle->update([
                    'verification_status' => VehicleVerificationStatus::Verified,
                    'verified_at' => now(),
                    'verified_by' => $adminId,
                    'rejection_reason' => null,
                ]);
            }

            $updates = [
                'verification_status' => DriverVerificationStatus::Verified,
                'verified_at' => now(),
                'verified_by' => $adminId,
                'rejection_reason' => null,
            ];

            if ($vehicle !== null && $driver->active_vehicle_id === null) {
                $updates['active_vehicle_id'] = $vehicle->id;
            }

            if ($vehicle !== null
                && $driver->account_status === DriverAccountStatus::Active
                && in_array($driver->availability_status, [null, 'offline'], true)) {
                $updates['availability_status'] = 'online';
            }

            $driver->update($updates);
        });

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم اعتماد وتوثيق حساب المندوب والمركبة بنجاح.'
            : 'Driver and vehicle verified successfully.');
    }

    public function reject(Request $request, Driver $driver): RedirectResponse
    {
        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = $request->input('rejection_reason');

        DB::transaction(function () use ($driver, $reason): void {
            $driver->update([
                'verification_status' => DriverVerificationStatus::Rejected,
                'rejection_reason' => $reason,
            ]);

            $driver->vehicles()
                ->where('verification_status', '!=', VehicleVerificationStatus::Verified->value)
                ->update([
                    'verification_status' => VehicleVerificationStatus::Rejected,
                    'rejection_reason' => $reason,
                ]);
        });

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم رفض توثيق حساب المندوب والمركبة.'
            : 'Driver and vehicle verification rejected.');
    }

    public function suspend(Request $request, Driver $driver): RedirectResponse
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $driver->update([
            'account_status' => DriverAccountStatus::Suspended,
            'admin_notes' => $request->input('admin_notes') ?: $driver->admin_notes,
        ]);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'driver.suspended',
            auditable: $driver,
            newValues: ['account_status' => DriverAccountStatus::Suspended->value],
            reason: $request->input('admin_notes'),
            referenceId: $driver->public_id,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم إيقاف حساب المندوب مؤقتاً.'
            : 'Driver account suspended.');
    }

    public function reactivate(Request $request, Driver $driver): RedirectResponse
    {
        $driver->update([
            'account_status' => DriverAccountStatus::Active,
        ]);

        AdminAuditService::log(
            admin: $request->user(),
            action: 'driver.reactivated',
            auditable: $driver,
            newValues: ['account_status' => DriverAccountStatus::Active->value],
            referenceId: $driver->public_id,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تمت إعادة تفعيل حساب المندوب.'
            : 'Driver account reactivated.');
    }

    public function updateAvailability(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'availability_status' => ['required', 'in:available,unavailable,busy'],
        ]);

        $driver->update(['availability_status' => $validated['availability_status']]);

        return back()->with('success', __('Driver availability updated.'));
    }

    public function adjustTransaction(
        Request $request,
        Driver $driver,
        DeliveryTransaction $transaction,
        DriverReconciliationService $service
    ): RedirectResponse {
        abort_if($transaction->driver_id !== $driver->id, 404);

        $validated = $request->validate([
            'driver_compensation' => ['required', 'numeric', 'min:0'],
            'cash_collected' => ['required', 'numeric', 'min:0'],
            'cash_handed_over' => ['required', 'numeric', 'min:0'],
            'adjustment_amount' => ['required', 'numeric'],
            'adjustment_reason' => ['required', 'string', 'max:500'],
        ]);

        $service->recordAdjustment(
            $transaction,
            $request->user(),
            (float) $validated['driver_compensation'],
            (float) $validated['cash_collected'],
            (float) $validated['cash_handed_over'],
            (float) $validated['adjustment_amount'],
            $validated['adjustment_reason'],
        );

        return back()->with('success', __('Driver delivery transaction updated and audited.'));
    }

    public function reconcile(
        Request $request,
        Driver $driver,
        DriverReconciliationService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'actual_received' => ['nullable', 'numeric', 'min:0'],
            'handoff_type' => ['nullable', 'string', 'in:exact,partial,shortage,surplus'],
            'discrepancy_reason' => ['nullable', 'string', 'max:500'],
            'meeting_location' => ['nullable', 'string', 'max:255'],
            'handoff_code' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $actualPiasters = isset($validated['actual_received']) && $validated['actual_received'] !== ''
            ? Money::toPiasters($validated['actual_received'])
            : null;

        $rec = $service->confirmCashHandoff(
            driver: $driver,
            admin: $request->user(),
            periodStart: Carbon::parse($validated['period_start']),
            periodEnd: Carbon::parse($validated['period_end']),
            actualReceivedPiasters: $actualPiasters,
            handoffType: $validated['handoff_type'] ?? null,
            notes: $validated['notes'] ?? null,
            handoffCode: $validated['handoff_code'] ?? null,
            discrepancyReason: $validated['discrepancy_reason'] ?? null,
            meetingLocation: $validated['meeting_location'] ?? null,
        );

        return back()->with('success', __("Cash handoff confirmed. Receipt: {$rec->receipt_reference}"));
    }

    public function payCompensation(
        Request $request,
        Driver $driver,
        DriverReconciliationService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'payout_method' => ['required', 'string', 'in:cash,instapay,bank_transfer'],
            'payout_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $service->payDriverCompensation(
            driver: $driver,
            admin: $request->user(),
            payoutMethod: $validated['payout_method'],
            reference: $validated['payout_reference'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        $amount = Money::fromPiasters($result['amount_piasters']);

        return back()->with('success', __("Driver compensation paid ({$amount} EGP). Ref: {$result['reference']}"));
    }

    public function previewDocument(Driver $driver, string $documentType): BinaryFileResponse
    {
        $columnMap = [
            'photo' => 'photo_key',
            'national_id_front' => 'national_id_front_key',
            'national_id_back' => 'national_id_back_key',
            'license_front' => 'license_front_key',
            'license_back' => 'license_back_key',
        ];

        $column = $columnMap[$documentType] ?? null;
        if ($column === null) {
            abort(404);
        }

        return $this->streamStoredDocument($driver->{$column});
    }
}
