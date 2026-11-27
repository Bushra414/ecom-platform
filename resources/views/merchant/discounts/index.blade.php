@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'العروض والتخفيضات' : 'Discounts & Offers')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ $isAr ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ $isAr ? 'العروض والتخفيضات' : 'Discounts & Offers' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[#FEA619] text-2xl">percent</span>
                <span>{{ $isAr ? 'عروض وتخفيضات المتجر' : 'Store Discounts & Promotions' }}</span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ $isAr
                    ? "إدارة نسب الخصومات الترويجية وتطبيقها مباشرة على منتجات متجر {$activeStore->name}."
                    : "Manage percentage-based promotional discounts applied to products in {$activeStore->name}." }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route($lp.'merchant.discounts.create') }}"
               class="px-4 py-2.5 rounded-xl font-bold text-xs bg-[#FEA619] hover:bg-[#fea619]/90 text-[#0E1B2E] transition shadow-sm flex items-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-base">add_circle</span>
                <span>{{ $isAr ? 'إنشاء خصم جديد' : 'Create New Discount' }}</span>
            </a>
        </div>
    </div>

    <!-- Active Store Context Banner -->
    <div class="p-3.5 rounded-xl bg-[#132238] border border-[#1e3557] flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs">
            <span class="material-symbols-outlined text-[#FEA619] text-lg">storefront</span>
            <span class="text-slate-300">{{ $isAr ? 'المتجر النشط للعروض:' : 'Active Store for Discounts:' }}</span>
            <strong class="text-white font-bold">{{ $activeStore->name }}</strong>
            <span class="text-[10px] text-[#8B9EB7]">({{ $activeStore->storeType?->name ?? 'Standard' }})</span>
        </div>
        <a href="{{ route($lp.'merchant.stores.index') }}" class="text-xs text-[#FEA619] hover:underline flex items-center gap-1 font-semibold">
            <span>{{ $isAr ? 'إدارة المتاجر' : 'Manage Stores' }}</span>
            <span class="material-symbols-outlined text-xs rtl:rotate-180">arrow_forward</span>
        </a>
    </div>

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center gap-2.5">
            <span class="material-symbols-outlined text-base shrink-0">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs flex items-center gap-2.5">
            <span class="material-symbols-outlined text-base shrink-0">error</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Discounts Table -->
    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden shadow-sm">
        @if($discounts->isEmpty())
            <div class="p-12 text-center space-y-4">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-[#FEA619]/10 border border-[#FEA619]/20 flex items-center justify-center text-[#FEA619]">
                    <span class="material-symbols-outlined text-3xl">local_offer</span>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">{{ $isAr ? 'لا توجد عروض أو تخفيضات نشطة حالياً' : 'No Discounts Created Yet' }}</h3>
                    <p class="text-xs text-[#8B9EB7] mt-1 max-w-md mx-auto">
                        {{ $isAr
                            ? 'يمكنك إنشاء خصم بنسبة مئوية (مثل 10% أو 25%) وتطبيقه على منتج واحد أو عدة منتجات لتشجيع المشترين وزيادة المبيعات.'
                            : 'Create percentage-based discounts (e.g. 10% or 25%) and apply them to specific listings to boost customer orders.' }}
                    </p>
                </div>
                <div class="pt-2">
                    <a href="{{ route($lp.'merchant.discounts.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#fea619]/90 text-[#0E1B2E] font-bold text-xs transition">
                        <span class="material-symbols-outlined text-base">add</span>
                        <span>{{ $isAr ? 'إنشاء أول خصم للمتجر' : 'Create First Discount' }}</span>
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left rtl:text-right text-xs">
                    <thead class="bg-[#0E1B2E] text-[#8B9EB7] border-b border-[#1e3557] text-[11px] uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3.5 px-4">{{ $isAr ? 'العرض ونسبة الخصم' : 'Discount / Promo' }}</th>
                            <th class="py-3.5 px-4">{{ $isAr ? 'المنتجات المشمولة' : 'Target Products' }}</th>
                            <th class="py-3.5 px-4">{{ $isAr ? 'فترة السريان' : 'Schedule' }}</th>
                            <th class="py-3.5 px-4 text-center">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                            <th class="py-3.5 px-4 text-end">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557] text-slate-200">
                        @foreach($discounts as $discount)
                            @php
                                $isActiveNow = $discount->isCurrentlyActive();
                            @endphp
                            <tr class="hover:bg-[#182a45]/50 transition">
                                <!-- Title & Percentage -->
                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-11 h-11 rounded-xl bg-[#FEA619]/10 border border-[#FEA619]/25 flex flex-col items-center justify-center text-[#FEA619] shrink-0 font-bold font-mono">
                                            <span class="text-xs leading-none">{{ (int) $discount->discount_percentage }}%</span>
                                            <span class="text-[9px] uppercase leading-none mt-0.5">{{ $isAr ? 'خصم' : 'OFF' }}</span>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-white text-xs">
                                                {{ $discount->title ?: ($isAr ? 'عرض ترويجي' : 'Promotional Offer') }}
                                            </h4>
                                            <span class="text-[10px] text-[#8B9EB7] font-mono">
                                                ID: {{ substr($discount->public_id, -8) }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Target Products -->
                                <td class="py-4 px-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md bg-[#0E1B2E] border border-[#1e3557] text-[11px] font-bold text-white">
                                                {{ $discount->listings_count }} {{ $isAr ? 'منتج' : 'product(s)' }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-[#8B9EB7] truncate max-w-xs">
                                            {{ $discount->listings->pluck('variant.product.name_ar')->filter()->take(2)->join('، ') }}
                                            @if($discount->listings_count > 2)
                                                <span class="text-slate-500">+{{ $discount->listings_count - 2 }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Schedule -->
                                <td class="py-4 px-4 text-[11px] text-[#8B9EB7]">
                                    @if($discount->starts_at || $discount->ends_at)
                                        <div class="space-y-0.5">
                                            @if($discount->starts_at)
                                                <div>{{ $isAr ? 'من:' : 'From:' }} {{ $discount->starts_at->format('Y-m-d') }}</div>
                                            @endif
                                            @if($discount->ends_at)
                                                <div>{{ $isAr ? 'إلى:' : 'To:' }} {{ $discount->ends_at->format('Y-m-d') }}</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-emerald-400 font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span>{{ $isAr ? 'مستمر دائماً' : 'Always Active' }}</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Status Toggle -->
                                <td class="py-4 px-4 text-center">
                                    <form method="POST" action="{{ route($lp.'merchant.discounts.toggle', $discount) }}" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer flex items-center gap-1 mx-auto {{ $isActiveNow ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/20' : 'bg-slate-700/50 text-slate-400 border border-slate-600/50 hover:bg-slate-700' }}"
                                                title="{{ $isAr ? 'انقر لتغيير الحالة' : 'Click to toggle status' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $isActiveNow ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                                            <span>{{ $isActiveNow ? ($isAr ? 'مفعل ونشط' : 'Active') : ($isAr ? 'متوقف مؤقتاً' : 'Paused') }}</span>
                                        </button>
                                    </form>
                                </td>

                                <!-- Actions -->
                                <td class="py-4 px-4 text-end">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route($lp.'merchant.discounts.edit', $discount) }}"
                                           class="p-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] hover:border-[#FEA619] text-slate-300 hover:text-[#FEA619] transition"
                                           title="{{ $isAr ? 'تعديل الخصم' : 'Edit Discount' }}">
                                            <span class="material-symbols-outlined text-base">edit</span>
                                        </a>

                                        <form method="POST" action="{{ route($lp.'merchant.discounts.destroy', $discount) }}"
                                              onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من حذف هذا الخصم؟ سيتم إلغاء تطبيقه على جميع المنتجات فوراً.' : 'Are you sure you want to delete this discount? It will be removed from all attached listings immediately.' }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] hover:border-red-500 text-slate-300 hover:text-red-400 transition cursor-pointer"
                                                    title="{{ $isAr ? 'حذف الخصم' : 'Delete Discount' }}">
                                                <span class="material-symbols-outlined text-base">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($discounts->hasPages())
                <div class="p-4 border-t border-[#1e3557]">
                    {{ $discounts->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
