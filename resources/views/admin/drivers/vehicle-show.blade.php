@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'معاينة مركبة: ' : 'Vehicle Review: ') . $vehicle->plate_number)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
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
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $vehicle->driver) }}" class="hover:text-white transition">
            {{ $vehicle->driver->name_ar }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ $vehicle->plate_number }}</span>
    </div>

    <!-- Header & Verification Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-white font-mono">
                    {{ $vehicle->plate_number }}
                </h1>

                @if($vehicle->verification_status->value === 'verified')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                        {{ app()->getLocale() === 'ar' ? 'موثقة ومعتمدة' : 'Verified' }}
                    </span>
                @elseif($vehicle->verification_status->value === 'rejected')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                        {{ app()->getLocale() === 'ar' ? 'مرفوضة' : 'Rejected' }}
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                        {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review' }}
                    </span>
                @endif
            </div>

            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'المركبة تابعة للمندوب:' : 'Belongs to driver:' }}
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $vehicle->driver) }}" class="text-[#E89725] font-semibold hover:underline">
                    {{ $vehicle->driver->name_ar }} ({{ $vehicle->driver->phone }})
                </a>
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($vehicle->verification_status->value !== 'verified')
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.driver-vehicles.verify', $vehicle) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white transition shadow-sm">
                        {{ app()->getLocale() === 'ar' ? 'اعتماد وتوثيق المركبة' : 'Verify Vehicle' }}
                    </button>
                </form>
            @endif

            @if($vehicle->verification_status->value !== 'rejected')
                <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.driver-vehicles.reject', $vehicle) }}"
                      onsubmit="const r = prompt('{{ app()->getLocale() === 'ar' ? 'سبب الرفض:' : 'Rejection reason:' }}'); if(r===null) return false; this.querySelector('input[name=rejection_reason]').value = r;">
                    @csrf
                    <input type="hidden" name="rejection_reason" value="">
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                        {{ app()->getLocale() === 'ar' ? 'رفض المركبة' : 'Reject' }}
                    </button>
                </form>
            @endif

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $vehicle->driver) }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'العودة لملف المندوب' : 'Back to Driver' }}
            </a>
        </div>
    </div>

    <!-- Vehicle Specs Card -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
            {{ app()->getLocale() === 'ar' ? 'مواصفات وبيانات المركبة' : 'Vehicle Specifications' }}
        </h2>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'فئة المركبة:' : 'Category:' }}</span>
                <span class="font-bold text-white">{{ $vehicle->vehicleType?->name ?? '-' }}</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'الشركة المصنعة:' : 'Make:' }}</span>
                <span class="font-bold text-white">{{ $vehicle->make }}</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'الموديل:' : 'Model:' }}</span>
                <span class="font-bold text-white">{{ $vehicle->model }}</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'سنة الصنع / اللون:' : 'Year / Color:' }}</span>
                <span class="font-mono text-white">{{ $vehicle->year ?? '-' }} / {{ $vehicle->color ?? '-' }}</span>
            </div>
        </div>

        @if($vehicle->vehicleType)
            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-2">
                <span class="font-semibold text-white block">{{ app()->getLocale() === 'ar' ? 'القدرات التشغيلية وحساب التسعير للفئة:' : 'Category Operating Limits & Cost Parameters:' }}</span>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[#8B9EB7]">
                    <div>{{ app()->getLocale() === 'ar' ? 'نوع الوقود:' : 'Fuel:' }} <span class="text-white">{{ $vehicle->vehicleType->fuel_type->label() }}</span></div>
                    <div>{{ app()->getLocale() === 'ar' ? 'أقصى وزن:' : 'Max Weight:' }} <span class="text-white">{{ $vehicle->vehicleType->max_weight_kg }} كجم</span></div>
                    <div>{{ app()->getLocale() === 'ar' ? 'استهلاك الوقود:' : 'Consumption:' }} <span class="text-white">{{ $vehicle->vehicleType->avg_consumption_per_100km }} لتر/100كم</span></div>
                    <div>{{ app()->getLocale() === 'ar' ? 'أجر البداية:' : 'Base Pay:' }} <span class="text-white">{{ $vehicle->vehicleType->base_compensation }} ج.م</span></div>
                </div>
            </div>
        @endif
    </div>

    <!-- Vehicle Documents & Photo Preview -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            {{ app()->getLocale() === 'ar' ? 'مستندات وصور المركبة' : 'Vehicle Documents & Photos' }}
        </h2>

        @php
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
            $vehicleDocs = [
                [
                    'type' => 'vehicle_photo',
                    'key' => $vehicle->vehicle_photo_key,
                    'label' => app()->getLocale() === 'ar' ? 'صورة المركبة' : 'Vehicle Photo',
                ],
                [
                    'type' => 'registration_doc',
                    'key' => $vehicle->registration_doc_key,
                    'label' => app()->getLocale() === 'ar' ? 'رخصة تسيير المركبة' : 'Registration Document',
                ],
                [
                    'type' => 'insurance_doc',
                    'key' => $vehicle->insurance_doc_key,
                    'label' => app()->getLocale() === 'ar' ? 'وثيقة التأمين' : 'Insurance Document',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            @foreach($vehicleDocs as $doc)
                @php
                    $hasDoc = ! empty($doc['key']);
                    $isPdf = $hasDoc && str_ends_with(strtolower($doc['key']), '.pdf');
                    $docUrl = $hasDoc ? route($lp.'admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => $doc['type']]) : null;
                @endphp
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-white">{{ $doc['label'] }}</span>
                        <span class="text-[11px] font-bold {{ $hasDoc ? 'text-emerald-400' : 'text-[#5D7290]' }}">
                            {{ $hasDoc ? (app()->getLocale() === 'ar' ? 'مرفوع' : 'Uploaded') : (app()->getLocale() === 'ar' ? 'غير مرفوع' : 'Missing') }}
                        </span>
                    </div>

                    @if($hasDoc && ! $isPdf)
                        <button type="button"
                                onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($doc['label']) }}', false)"
                                class="h-40 w-full rounded-lg overflow-hidden border border-[#1e3557] hover:border-[#E89725] transition">
                            <img src="{{ $docUrl }}" alt="{{ $doc['label'] }}" class="w-full h-full object-cover">
                        </button>
                    @elseif($hasDoc && $isPdf)
                        <button type="button"
                                onclick="openDriverDocPreview('{{ $docUrl }}', '{{ e($doc['label']) }}', true)"
                                class="h-40 w-full rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 font-mono text-sm font-bold flex flex-col items-center justify-center gap-1 hover:border-[#E89725] transition">
                            <span>PDF</span>
                            <span class="text-[11px] font-sans">{{ app()->getLocale() === 'ar' ? 'اضغط للمعاينة' : 'Click to preview' }}</span>
                        </button>
                    @else
                        <div class="h-40 w-full rounded-lg bg-[#132238] border border-dashed border-[#1e3557] text-[#5D7290] flex items-center justify-center">
                            {{ app()->getLocale() === 'ar' ? 'لا يوجد ملف' : 'No file uploaded' }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

@include('admin.drivers.partials.document-preview-modal')
@endsection

