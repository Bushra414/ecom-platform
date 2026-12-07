@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'ملف المندوب: ' : 'Driver Profile: ') . ($driver->name_ar ?? $driver->name_en))

@section('content')
<div class="space-y-6">
    <!-- Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'المناديب' : 'Drivers' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? $driver->name_ar : ($driver->name_en ?: $driver->name_ar) }}</span>
    </div>

    <!-- Header & Verification Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-white">
                    {{ app()->getLocale() === 'ar' ? $driver->name_ar : ($driver->name_en ?: $driver->name_ar) }}
                </h1>

                <!-- Verification Status -->
                @if($driver->verification_status->value === 'verified')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                        {{ app()->getLocale() === 'ar' ? 'موثق ومعتمد' : 'Verified' }}
                    </span>
                @elseif($driver->verification_status->value === 'rejected')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                        {{ app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected' }}
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                        {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review' }}
                    </span>
                @endif

                <!-- Account Status -->
                @if($driver->account_status->value === 'active')
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-semibold">
                        {{ app()->getLocale() === 'ar' ? 'الحساب نشط' : 'Active Account' }}
                    </span>
                @else
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/20 font-semibold">
                        {{ app()->getLocale() === 'ar' ? 'الحساب موقوف' : 'Suspended' }}
                    </span>
                @endif
            </div>

            <p class="text-xs text-[#8B9EB7] mt-1 flex items-center gap-3">
                <span class="font-mono text-white">{{ $driver->phone }}</span>
                <span>•</span>
                <span class="font-mono text-[#5D7290]">ID: {{ $driver->national_id }}</span>
                <span>•</span>
                <span class="font-mono text-[#5D7290]">{{ $driver->public_id }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.edit', $driver) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'تعديل البيانات' : 'Edit' }}
            </a>

            @if($driver->verification_status->value !== 'verified')
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.verify', $driver) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white transition shadow-sm">
                        {{ app()->getLocale() === 'ar' ? 'اعتماد وتوثيق المندوب' : 'Verify Driver' }}
                    </button>
                </form>
            @endif

            @if($driver->verification_status->value !== 'rejected')
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.reject', $driver) }}" class="inline"
                      onsubmit="const r = prompt('{{ app()->getLocale() === 'ar' ? 'سبب رفض التوثيق:' : 'Rejection reason:' }}'); if(r===null) return false; this.querySelector('input[name=rejection_reason]').value = r;">
                    @csrf
                    <input type="hidden" name="rejection_reason" value="">
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                        {{ app()->getLocale() === 'ar' ? 'رفض التوثيق' : 'Reject' }}
                    </button>
                </form>
            @endif

            @if($driver->account_status->value === 'active')
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.suspend', $driver) }}" class="inline"
                      onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من إيقاف حساب المندوب مؤقتاً؟' : 'Suspend this driver?' }}');">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-rose-500/20 text-[#8B9EB7] hover:text-rose-400 border border-[#1e3557] transition">
                        {{ app()->getLocale() === 'ar' ? 'إيقاف الحساب' : 'Suspend' }}
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.reactivate', $driver) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 transition">
                        {{ app()->getLocale() === 'ar' ? 'إعادة التفعيل' : 'Reactivate' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Rejection / Notes Banner -->
    @if($driver->rejection_reason)
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <span class="font-bold">{{ app()->getLocale() === 'ar' ? 'سبب الرفض المسجل:' : 'Rejection Reason:' }}</span>
            <span class="mr-2">{{ $driver->rejection_reason }}</span>
        </div>
    @endif

    <!-- Profile Overview Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Identity & License Card -->
        <div class="md:col-span-2 p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'بيانات الهوية ورخصة القيادة' : 'Driver Credentials' }}
            </h2>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'الرقم القومي:' : 'National ID:' }}</span>
                    <span class="font-mono font-bold text-white">{{ $driver->national_id }}</span>
                </div>
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف:' : 'Phone Number:' }}</span>
                    <span class="font-mono font-bold text-white">{{ $driver->phone }}</span>
                </div>
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'رقم الرخصة:' : 'License Number:' }}</span>
                    <span class="font-mono font-bold text-white">{{ $driver->license_number }}</span>
                </div>
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'انتهاء الرخصة:' : 'License Expiry:' }}</span>
                    <span class="font-mono text-white">{{ $driver->license_expiry?->format('Y-m-d') ?? '-' }}</span>
                </div>
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'تاريخ التسجيل:' : 'Registered At:' }}</span>
                    <span class="font-mono text-white">{{ $driver->created_at->format('Y-m-d') }}</span>
                </div>
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'تاريخ التوثيق:' : 'Verified At:' }}</span>
                    <span class="font-mono text-white">{{ $driver->verified_at?->format('Y-m-d') ?? '-' }}</span>
                </div>
            </div>

            @if($driver->admin_notes)
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs">
                    <span class="text-[#8B9EB7] block font-semibold mb-1">{{ app()->getLocale() === 'ar' ? 'الملاحظات الإدارية:' : 'Admin Notes:' }}</span>
                    <p class="text-white leading-relaxed">{{ $driver->admin_notes }}</p>
                </div>
            @endif
        </div>

        <!-- Verification Snapshot -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'المستندات المحفوظة' : 'Documents Status' }}
            </h2>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الصورة الشخصية' : 'Personal Photo' }}</span>
                    <span class="font-bold {{ $driver->photo_key ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                        {{ $driver->photo_key ? (app()->getLocale() === 'ar' ? 'متوفرة' : 'Uploaded') : '-' }}
                    </span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'بطاقة الرقم القومي (وجه)' : 'ID Front' }}</span>
                    <span class="font-bold {{ $driver->national_id_front_key ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                        {{ $driver->national_id_front_key ? (app()->getLocale() === 'ar' ? 'متوفرة' : 'Uploaded') : '-' }}
                    </span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'بطاقة الرقم القومي (ظهر)' : 'ID Back' }}</span>
                    <span class="font-bold {{ $driver->national_id_back_key ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                        {{ $driver->national_id_back_key ? (app()->getLocale() === 'ar' ? 'متوفرة' : 'Uploaded') : '-' }}
                    </span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'رخصة القيادة' : 'Driver License' }}</span>
                    <span class="font-bold {{ $driver->license_front_key ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                        {{ $driver->license_front_key ? (app()->getLocale() === 'ar' ? 'متوفرة' : 'Uploaded') : '-' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Registered Vehicles Section -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>{{ app()->getLocale() === 'ar' ? 'المركبات المسجلة للمندوب' : 'Driver Registered Vehicles' }}</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-[#182a45] text-[#8B9EB7] font-mono">{{ $driver->vehicles->count() }}</span>
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] border-b border-[#1e3557]">
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'اللوحة المعدنية' : 'Plate No.' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'فئة المركبة' : 'Category' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'النوع والموديل' : 'Make & Model' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'سنة الصنع / اللون' : 'Year / Color' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة توثيق المركبة' : 'Status' }}</th>
                        <th class="py-2.5 px-3 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($driver->vehicles as $vehicle)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3 px-3 font-mono font-bold text-white">
                                {{ $vehicle->plate_number }}
                            </td>
                            <td class="py-3 px-3">
                                {{ $vehicle->vehicleType?->name ?? 'غير محدد' }}
                            </td>
                            <td class="py-3 px-3">
                                {{ $vehicle->make }} {{ $vehicle->model }}
                            </td>
                            <td class="py-3 px-3 font-mono">
                                {{ $vehicle->year ?? '-' }} / {{ $vehicle->color ?? '-' }}
                            </td>
                            <td class="py-3 px-3">
                                @if($vehicle->verification_status->value === 'verified')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'موثقة' : 'Verified' }}
                                    </span>
                                @elseif($vehicle->verification_status->value === 'rejected')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'مرفوضة' : 'Rejected' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.driver-vehicles.show', $vehicle) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                    {{ app()->getLocale() === 'ar' ? 'معاينة واعتماد' : 'Review' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم تسجيل أي مركبات لهذا المندوب بعد.' : 'No vehicles registered for this driver.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Add Vehicle Form on Profile -->
        <div class="mt-4 pt-4 border-t border-[#1e3557]">
            <h3 class="text-xs font-bold text-white mb-3">{{ app()->getLocale() === 'ar' ? '+ إضافة مركبة جديدة لهذا المندوب' : '+ Add New Vehicle for this Driver' }}</h3>
            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.vehicles.store', $driver) }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                @csrf
                <div>
                    <select name="vehicle_type_id" required class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="">{{ app()->getLocale() === 'ar' ? 'الفئة' : 'Category' }}</option>
                        @foreach($vehicleTypes as $vt)
                            <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <input type="text" name="plate_number" required placeholder="{{ app()->getLocale() === 'ar' ? 'اللوحة المعدنية' : 'Plate No' }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <input type="text" name="make" required placeholder="{{ app()->getLocale() === 'ar' ? 'الشركة المصنعة' : 'Make' }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <input type="text" name="model" required placeholder="{{ app()->getLocale() === 'ar' ? 'الموديل' : 'Model' }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <button type="submit" class="w-full py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition">
                        {{ app()->getLocale() === 'ar' ? 'حفظ المركبة' : 'Save Vehicle' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Driver Delivery & Financial Reconciliation -->
    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-[#1e3557] pb-3">
            <div>
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'التسوية المالية والتوصيلات' : 'Delivery Performance & Cash Reconciliation' }}</h3>
                <p class="text-[#8B9EB7]">Assigned: {{ $assignedDeliveries }} · Completed: {{ $completedDeliveries }} · Cancelled: {{ $cancelledDeliveries }} · Outstanding Cash: <span class="text-[#E89725] font-mono font-bold">{{ number_format($outstandingCash, 2) }} EGP</span> · Compensation: <span class="text-emerald-400 font-mono font-bold">{{ number_format($totalCompensation, 2) }} EGP</span></p>
            </div>
            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.availability', $driver) }}" class="flex items-center gap-2">
                @csrf
                <select name="availability_status" class="py-1.5 px-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <option value="available" @selected(($driver->availability_status ?? 'available') === 'available')>Available</option>
                    <option value="busy" @selected(($driver->availability_status ?? '') === 'busy')>Busy</option>
                    <option value="unavailable" @selected(($driver->availability_status ?? '') === 'unavailable')>Unavailable</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#182a45] border border-[#1e3557] text-white font-bold">Update</button>
            </form>
        </div>

        <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.reconcile', $driver) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] items-end">
            @csrf
            <div><label class="block text-[#8B9EB7] mb-1">Period Start</label><input type="date" name="period_start" value="{{ now()->subDays(30)->toDateString() }}" required class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Period End</label><input type="date" name="period_end" value="{{ now()->toDateString() }}" required class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Reconciliation Notes</label><input type="text" name="notes" placeholder="Cash handed over verified" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Complete Reconciliation</button>
        </form>
    </div>
</div>
@endsection

