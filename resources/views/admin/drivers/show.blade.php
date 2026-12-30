@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'ملف المندوب: ' : 'Driver Profile: ') . ($driver->name_ar ?? $driver->name_en))

@section('content')
<div class="space-y-6">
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
                        {{ app()->getLocale() === 'ar' ? 'اعتماد وتوثيق المندوب والمركبة' : 'Verify Driver & Vehicle' }}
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

        <!-- Verification Snapshot & Document Previews -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'المستندات المرفوعة والمعاينة' : 'Uploaded Documents & Preview' }}
            </h2>

            @php
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
                $driverDocs = [
                    [
                        'type' => 'photo',
                        'key' => $driver->photo_key,
                        'label' => app()->getLocale() === 'ar' ? 'الصورة الشخصية' : 'Personal Photo',
                    ],
                    [
                        'type' => 'national_id_front',
                        'key' => $driver->national_id_front_key,
                        'label' => app()->getLocale() === 'ar' ? 'الرقم القومي (وجه)' : 'National ID (Front)',
                    ],
                    [
                        'type' => 'national_id_back',
                        'key' => $driver->national_id_back_key,
                        'label' => app()->getLocale() === 'ar' ? 'الرقم القومي (ظهر)' : 'National ID (Back)',
                    ],
                    [
                        'type' => 'license_front',
                        'key' => $driver->license_front_key,
                        'label' => app()->getLocale() === 'ar' ? 'رخصة القيادة (وجه)' : 'Driver License (Front)',
                    ],
                    [
                        'type' => 'license_back',
                        'key' => $driver->license_back_key,
                        'label' => app()->getLocale() === 'ar' ? 'رخصة القيادة (ظهر)' : 'Driver License (Back)',
                    ],
                ];
            @endphp

            <div class="space-y-2.5 text-xs">
                @foreach($driverDocs as $doc)
                    @php
                        $hasDoc = ! empty($doc['key']);
                        $isPdf = $hasDoc && str_ends_with(strtolower($doc['key']), '.pdf');
                        $docUrl = $hasDoc ? route($lp.'admin.drivers.documents.preview', [$driver, 'documentType' => $doc['type']]) : null;
                    @endphp
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($hasDoc && ! $isPdf)
                                <button type="button"
                                        onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($doc['label']) }}', false)"
                                        class="w-10 h-10 rounded-lg overflow-hidden border border-[#1e3557] hover:border-[#E89725] shrink-0 transition">
                                    <img src="{{ $docUrl }}" alt="{{ $doc['label'] }}" class="w-full h-full object-cover">
                                </button>
                            @elseif($hasDoc && $isPdf)
                                <button type="button"
                                        onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($doc['label']) }}', true)"
                                        class="w-10 h-10 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 font-mono text-[10px] font-bold flex items-center justify-center shrink-0 hover:border-[#E89725] transition">
                                    PDF
                                </button>
                            @else
                                <div class="w-10 h-10 rounded-lg bg-[#132238] border border-[#1e3557] text-[#5D7290] flex items-center justify-center shrink-0 text-[10px]">
                                    —
                                </div>
                            @endif

                            <div class="min-w-0">
                                <span class="text-[#8B9EB7] block truncate">{{ $doc['label'] }}</span>
                                <span class="text-[11px] font-semibold {{ $hasDoc ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                                    {{ $hasDoc ? (app()->getLocale() === 'ar' ? 'مرفوع' : 'Uploaded') : (app()->getLocale() === 'ar' ? 'غير مرفوع' : 'Missing') }}
                                </span>
                            </div>
                        </div>

                        @if($hasDoc)
                            <button type="button"
                                    onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($doc['label']) }}', {{ $isPdf ? 'true' : 'false' }})"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-[#182a45] hover:bg-[#E89725] text-white hover:text-[#0E1B2E] border border-[#1e3557] transition shrink-0">
                                {{ app()->getLocale() === 'ar' ? 'معاينة' : 'Preview' }}
                            </button>
                        @endif
                    </div>
                @endforeach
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
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    @php
                                        $vDocs = [
                                            ['type' => 'vehicle_photo', 'key' => $vehicle->vehicle_photo_key, 'label' => app()->getLocale() === 'ar' ? 'صورة المركبة' : 'Photo'],
                                            ['type' => 'registration_doc', 'key' => $vehicle->registration_doc_key, 'label' => app()->getLocale() === 'ar' ? 'الرخصة' : 'Reg Doc'],
                                            ['type' => 'insurance_doc', 'key' => $vehicle->insurance_doc_key, 'label' => app()->getLocale() === 'ar' ? 'التأمين' : 'Insurance'],
                                        ];
                                    @endphp
                                    @foreach($vDocs as $vDoc)
                                        @if(! empty($vDoc['key']))
                                            @php
                                                $vIsPdf = str_ends_with(strtolower($vDoc['key']), '.pdf');
                                                $vUrl = route($lp.'admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => $vDoc['type']]);
                                            @endphp
                                            <button type="button"
                                                    onclick="openDriverDocPreview('{{ $vUrl }}', '{{ e($vehicle->plate_number . ' - ' . $vDoc['label']) }}', {{ $vIsPdf ? 'true' : 'false' }})"
                                                    class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-[#0a1424] hover:bg-[#E89725] text-[#8B9EB7] hover:text-[#0E1B2E] border border-[#1e3557] transition">
                                                {{ $vDoc['label'] }}
                                            </button>
                                        @endif
                                    @endforeach
                                    <a href="{{ route($lp.'admin.driver-vehicles.show', $vehicle) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'معاينة واعتماد' : 'Review' }}
                                    </a>
                                </div>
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

        <!-- Inline Vehicle Document Previews (Everything Visible at Once) -->
        @php $primaryVehicle = $driver->vehicles->first(); @endphp
        @if($primaryVehicle)
            @php
                $primaryVDocs = [
                    ['type' => 'vehicle_photo', 'key' => $primaryVehicle->vehicle_photo_key, 'label' => app()->getLocale() === 'ar' ? 'صورة المركبة' : 'Vehicle Photo'],
                    ['type' => 'registration_doc', 'key' => $primaryVehicle->registration_doc_key, 'label' => app()->getLocale() === 'ar' ? 'رخصة تسيير المركبة' : 'Registration Document'],
                    ['type' => 'insurance_doc', 'key' => $primaryVehicle->insurance_doc_key, 'label' => app()->getLocale() === 'ar' ? 'وثيقة التأمين' : 'Insurance Document'],
                ];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs pt-2">
                @foreach($primaryVDocs as $doc)
                    @php
                        $hasDoc = ! empty($doc['key']);
                        $isPdf = $hasDoc && str_ends_with(strtolower($doc['key']), '.pdf');
                        $docUrl = $hasDoc ? route($lp.'admin.driver-vehicles.documents.preview', [$primaryVehicle, 'documentType' => $doc['type']]) : null;
                    @endphp
                    <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-white">{{ $doc['label'] }}</span>
                            <span class="text-[11px] font-bold {{ $hasDoc ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                                {{ $hasDoc ? (app()->getLocale() === 'ar' ? 'مرفوع' : 'Uploaded') : (app()->getLocale() === 'ar' ? 'غير مرفوع' : 'Missing') }}
                            </span>
                        </div>
                        @if($hasDoc && ! $isPdf)
                            <button type="button"
                                    onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($primaryVehicle->plate_number . ' - ' . $doc['label']) }}', false)"
                                    class="h-32 w-full rounded-lg overflow-hidden border border-[#1e3557] hover:border-[#E89725] transition">
                                <img src="{{ $docUrl }}" alt="{{ $doc['label'] }}" class="w-full h-full object-cover">
                            </button>
                        @elseif($hasDoc && $isPdf)
                            <button type="button"
                                    onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($primaryVehicle->plate_number . ' - ' . $doc['label']) }}', true)"
                                    class="h-32 w-full rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 font-mono text-xs font-bold flex items-center justify-center hover:border-[#E89725] transition">
                                PDF — {{ app()->getLocale() === 'ar' ? 'اضغط للمعاينة' : 'Preview' }}
                            </button>
                        @else
                            <div class="h-32 w-full rounded-lg bg-[#132238] border border-dashed border-[#1e3557] text-[#5D7290] flex items-center justify-center">
                                {{ app()->getLocale() === 'ar' ? 'لا يوجد ملف' : 'No file uploaded' }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Add Vehicle Form (Disabled once driver has 1 vehicle) -->
        <div class="mt-4 pt-4 border-t border-[#1e3557]">
            @if($driver->vehicles->isEmpty())
                <h3 class="text-xs font-bold text-white mb-3">{{ app()->getLocale() === 'ar' ? '+ إضافة مركبة المندوب' : '+ Add Driver Vehicle' }}</h3>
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
            @else
                <p class="text-xs text-[#8B9EB7]">
                    {{ app()->getLocale() === 'ar' ? 'إضافة مركبات إضافية متوقفة حالياً — يُسمح لكل مندوب بمركبة واحدة فقط.' : 'Additional vehicles are currently disabled (1 vehicle per driver).' }}
                </p>
            @endif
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

        @php
            $pendingHandoffCode = null;
            if ($pendingHandoff && is_string($pendingHandoff->notes) && preg_match('/Handoff Code:\s*(HND-[A-Z0-9]+)/i', $pendingHandoff->notes, $hm)) {
                $pendingHandoffCode = strtoupper($hm[1]);
            }
        @endphp

        @if($pendingHandoff)
            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400 block">
                        {{ app()->getLocale() === 'ar' ? 'طلب تسليم نقدية بانتظار المراجعة' : 'Pending Driver Cash Handoff' }}
                    </span>
                    <div class="mt-1 flex items-center gap-3 flex-wrap">
                        <span class="font-mono text-base font-extrabold text-white bg-[#0a1424] px-2.5 py-1 rounded-lg border border-amber-500/40">
                            {{ $pendingHandoffCode ?? $pendingHandoff->public_id }}
                        </span>
                        <span class="text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'النقدية المتوقعة:' : 'Expected Cash:' }}
                            <strong class="text-white font-mono">{{ number_format((float) $pendingHandoff->total_cash_collected - (float) $pendingHandoff->total_cash_handed_over, 2) }} EGP</strong>
                        </span>
                        <span class="text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'الأجرة:' : 'Compensation:' }}
                            <strong class="text-emerald-400 font-mono">{{ number_format((float) $pendingHandoff->total_compensation, 2) }} EGP</strong>
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.reconcile', $driver) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] items-end">
            @csrf
            <div><label class="block text-[#8B9EB7] mb-1">Period Start</label><input type="date" name="period_start" value="{{ $pendingHandoff?->period_start?->toDateString() ?? now()->subDays(30)->toDateString() }}" required class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Period End</label><input type="date" name="period_end" value="{{ $pendingHandoff?->period_end?->toDateString() ?? now()->toDateString() }}" required class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Actual Cash Received (EGP)</label><input type="number" step="0.01" min="0" name="actual_received" value="{{ $pendingHandoff ? number_format((float) $pendingHandoff->total_cash_collected - (float) $pendingHandoff->total_cash_handed_over, 2, '.', '') : number_format($outstandingCash, 2, '.', '') }}" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white font-mono"></div>
            <div>
                <label class="block text-[#8B9EB7] mb-1">Handoff Type</label>
                <select name="handoff_type" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                    <option value="">Auto (Exact / Shortage / Surplus)</option>
                    <option value="exact">Exact Match</option>
                    <option value="partial">Partial Handoff</option>
                    <option value="shortage">Shortage (Discrepancy)</option>
                    <option value="surplus">Surplus (Discrepancy)</option>
                </select>
            </div>
            <div><label class="block text-[#8B9EB7] mb-1">Handoff Code</label><input type="text" name="handoff_code" value="{{ $pendingHandoffCode ?? '' }}" placeholder="HND-XXXXXX" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white font-mono"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Discrepancy Reason</label><input type="text" name="discrepancy_reason" placeholder="Required for shortage" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Reconciliation Notes</label><input type="text" name="notes" placeholder="Cash handed over verified" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Confirm Cash Receipt</button>
        </form>

        <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.pay-compensation', $driver) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] items-end">
            @csrf
            <div>
                <label class="block text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'طريقة صرف الأجرة' : 'Compensation Payout Method' }}</label>
                <select name="payout_method" required class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                    <option value="cash">Cash</option>
                    <option value="instapay">InstaPay</option>
                    <option value="bank_transfer">Bank Transfer</option>
                </select>
            </div>
            <div><label class="block text-[#8B9EB7] mb-1">Payout Reference (Optional)</label><input type="text" name="payout_reference" placeholder="DPC-XXXXXX / InstaPay Ref" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white font-mono"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Notes</label><input type="text" name="notes" placeholder="Paid separately from COD" class="w-full py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white"></div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] font-bold">Pay Driver Compensation</button>
        </form>

        @if(isset($discrepancies) && $discrepancies->isNotEmpty())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 space-y-2">
                <h4 class="font-bold text-rose-400">{{ app()->getLocale() === 'ar' ? 'فروقات النقدية' : 'Cash Discrepancies' }}</h4>
                @foreach($discrepancies as $disc)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-mono text-white font-bold">{{ strtoupper(str_replace('_', ' ', $disc->type)) }}</span>
                            <span class="font-mono text-rose-400 ml-2">{{ number_format($disc->amount_piasters / 100, 2) }} EGP</span>
                            <span class="text-[#8B9EB7] ml-2">{{ $disc->reason }}</span>
                        </div>
                        @if($disc->status !== 'resolved')
                            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.finance.discrepancies.resolve', $disc) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="text" name="resolution_notes" required placeholder="Resolution notes" class="py-1 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                                <button type="submit" class="px-3 py-1 rounded bg-emerald-500 text-[#0E1B2E] font-bold">Resolve</button>
                            </form>
                        @else
                            <span class="text-emerald-400 font-bold">RESOLVED</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($reconciliations->isNotEmpty())
            <div class="overflow-x-auto pt-2">
                <table class="w-full text-xs text-right">
                    <thead>
                        <tr class="text-[#5D7290] border-b border-[#1e3557]">
                            <th class="py-2 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'المرجع / الكود' : 'Reference' }}</th>
                            <th class="py-2 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الفترة' : 'Period' }}</th>
                            <th class="py-2 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الكاش المسلم' : 'Cash Handed Over' }}</th>
                            <th class="py-2 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الأجرة' : 'Compensation' }}</th>
                            <th class="py-2 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($reconciliations as $rec)
                            <tr class="text-[#8B9EB7]">
                                <td class="py-2.5 px-3 font-mono text-white">{{ $rec->public_id }}</td>
                                <td class="py-2.5 px-3 font-mono">{{ $rec->period_start?->toDateString() }} → {{ $rec->period_end?->toDateString() }}</td>
                                <td class="py-2.5 px-3 font-mono text-white">{{ number_format((float) $rec->total_cash_handed_over, 2) }} EGP</td>
                                <td class="py-2.5 px-3 font-mono text-emerald-400">{{ number_format((float) $rec->total_compensation, 2) }} EGP</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $rec->status === 'completed' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-amber-500/10 text-amber-400' }}">
                                        {{ strtoupper($rec->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@include('admin.drivers.partials.document-preview-modal')
@endsection

