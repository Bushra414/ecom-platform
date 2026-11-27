@extends('merchant.layout.onboarding')

@section('title', ($merchant->display_name ?? __('merchant.onboarding.portal_title')) . ' — ' . __('merchant.onboarding.hub.meta_title'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $milestones = $progress['milestones'] ?? [];
    $reg = $milestones['registration'] ?? [];
    $pub = $milestones['store_publication'] ?? [];
    $sell = $milestones['online_selling'] ?? [];
    $nextAction = $progress['next_action'] ?? null;
    $primaryStore = $merchant->stores->first();

    // Compute exact completion percentage from milestone steps
    $allSteps = array_merge(
        $reg['steps'] ?? [],
        $pub['steps'] ?? [],
        $sell['steps'] ?? []
    );
    $totalStepsCount = max(count($allSteps), 1);
    $doneStepsCount = count(array_filter($allSteps, fn($s) => !empty($s['done'])));
    $completionPercentage = (int) round(($doneStepsCount / $totalStepsCount) * 100);
    $dashOffset = (int) round(314.159 * (1 - ($completionPercentage / 100)));
@endphp

<!-- Main 2-Column Grid: 68% Main Stage Wizard + 32% Live Preview Sidebar -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Column 1: Main Stage Wizard & Milestone Architecture (8 cols / 67%) -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Command Hero Banner -->
        <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-7 relative overflow-hidden shadow-sm">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold text-[#FEA619] bg-[#FEA619]/10 px-2.5 py-0.5 rounded-md border border-[#FEA619]/25 uppercase tracking-wide">
                            {{ __('merchant.onboarding.portal_badge') }}
                        </span>
                        <span class="text-xs text-slate-400">· {{ $merchant->display_name }}</span>
                        @if($primaryStore)
                            <span class="text-xs text-slate-400">· {{ $primaryStore->name_ar ?? $primaryStore->name_en }}</span>
                        @endif
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                        {{ __('merchant.onboarding.hub.banner_title') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                        {{ __('merchant.onboarding.hub.banner_desc') }}
                    </p>
                </div>
                
                @if($nextAction)
                    <div class="flex-shrink-0 pt-2 sm:pt-0">
                        <a href="{{ route($lp . $nextAction['route']) }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-sm transition-all shadow-md">
                            <span>{{ $nextAction['label'] }}</span>
                            <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- 3 Milestone Architecture Container -->
        <div class="space-y-5">

            <!-- Milestone 1: Merchant Registration & Store Entity -->
            <div class="bg-[#081628] rounded-2xl p-5 sm:p-6 border {{ ($reg['status'] ?? '') === 'completed' ? 'border-emerald-500/40' : 'border-[#1A304E]' }} space-y-4 shadow-sm">
                <div class="flex items-center justify-between border-b border-[#1A304E] pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-sm {{ ($reg['status'] ?? '') === 'completed' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-[#FEA619]/15 text-[#FEA619] border border-[#FEA619]/30' }}">
                            @if(($reg['status'] ?? '') === 'completed')
                                <span class="material-symbols-outlined text-lg">check</span>
                            @else
                                <span class="tabular-nums">1</span>
                            @endif
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-white">{{ $reg['label'] ?? __('merchant.onboarding.hub.m1_label') }}</h2>
                            <p class="text-xs text-slate-400">{{ __('merchant.onboarding.hub.m1_desc') }}</p>
                        </div>
                    </div>

                    <div>
                        @if(($reg['status'] ?? '') === 'completed')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                <span>{{ __('merchant.onboarding.hub.m1_completed') }}</span>
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-[#FEA619]/15 text-[#FEA619] border border-[#FEA619]/30 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FEA619]"></span>
                                <span>{{ __('merchant.onboarding.hub.m1_in_progress') }}</span>
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Steps Checklist -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach($reg['steps'] ?? [] as $step)
                        <div class="p-3 rounded-xl border {{ $step['done'] ? 'bg-[#0B1B30] border-emerald-500/25 text-emerald-300' : 'bg-[#0B1B30]/60 border-[#1A304E] text-slate-400' }} flex items-center gap-2 text-xs">
                            <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-500' }}">
                                {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                            </span>
                            <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-1 flex justify-end">
                    @if(($reg['status'] ?? '') === 'completed')
                        <a href="{{ route($lp.'merchant.onboarding.business') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-xs font-bold text-slate-200 flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-sm text-[#FEA619]">edit</span>
                            <span>{{ __('merchant.onboarding.hub.m1_cta_edit') }}</span>
                        </a>
                    @else
                        <a href="{{ route($lp.'merchant.onboarding.business') }}" class="px-4 py-2 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-xs font-bold text-[#051424] flex items-center gap-1.5 transition-colors">
                            <span>{{ __('merchant.onboarding.hub.m1_cta') }}</span>
                            <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_forward</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Milestone 2: Store Publication & Street Map Pinning -->
            <div class="bg-[#081628] rounded-2xl p-5 sm:p-6 border {{ ($pub['status'] ?? '') === 'completed' ? 'border-emerald-500/40' : 'border-[#1A304E]' }} space-y-4 shadow-sm">
                <div class="flex items-center justify-between border-b border-[#1A304E] pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-sm {{ ($pub['status'] ?? '') === 'completed' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-[#10243E] text-slate-300 border border-[#1A304E]' }}">
                            @if(($pub['status'] ?? '') === 'completed')
                                <span class="material-symbols-outlined text-lg">check</span>
                            @else
                                <span class="tabular-nums">2</span>
                            @endif
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-white">{{ $pub['label'] ?? __('merchant.onboarding.hub.m2_label') }}</h2>
                            <p class="text-xs text-slate-400">{{ __('merchant.onboarding.hub.m2_desc') }}</p>
                        </div>
                    </div>

                    <div>
                        @if(($pub['status'] ?? '') === 'completed')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">store</span>
                                <span>{{ __('merchant.onboarding.hub.m2_published') }}</span>
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-[#10243E] text-slate-300 border border-[#1A304E]">
                                {{ __('merchant.onboarding.hub.m2_pending') }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Steps Checklist -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($pub['steps'] ?? [] as $step)
                        <div class="p-3 rounded-xl border {{ $step['done'] ? 'bg-[#0B1B30] border-emerald-500/25 text-emerald-300' : 'bg-[#0B1B30]/60 border-[#1A304E] text-slate-400' }} flex items-center gap-2 text-xs">
                            <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-500' }}">
                                {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                            </span>
                            <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Actionable Blockers Banner -->
                @if(!empty($pub['blockers']))
                    <div class="bg-amber-950/40 border border-amber-500/30 rounded-xl p-3.5 flex items-start gap-2.5 text-xs text-amber-200">
                        <span class="material-symbols-outlined text-amber-400 text-base mt-0.5 flex-shrink-0">warning</span>
                        <div class="space-y-1">
                            <span class="font-bold text-amber-300">{{ __('merchant.onboarding.hub.m2_blockers_title') }}</span>
                            <ul class="list-disc list-inside space-y-0.5 text-amber-200/90 text-[11px]">
                                @foreach($pub['blockers'] as $blocker)
                                    @if($blocker === 'STORE_PROFILE_INCOMPLETE')
                                        <li>{{ __('merchant.onboarding.hub.m2_blocker_profile') }}</li>
                                    @else
                                        <li>{{ $blocker }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="pt-1 flex items-center justify-end gap-3">
                    @if(($pub['status'] ?? '') === 'completed')
                        <a href="{{ route($lp.'merchant.onboarding.store') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-xs font-bold text-slate-200 flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-sm text-[#FEA619]">edit</span>
                            <span>{{ __('merchant.onboarding.hub.m2_cta_edit') }}</span>
                        </a>
                        @if(($sell['status'] ?? '') !== 'completed' && ($sell['status'] ?? '') !== 'pending_verification')
                            <a href="{{ route($lp.'merchant.onboarding.verification') }}" class="px-4 py-2 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-xs font-bold text-[#051424] flex items-center gap-1.5 transition-colors">
                                <span>{{ __('merchant.onboarding.hub.m2_cta_verification') }}</span>
                                <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_forward</span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route($lp.'merchant.onboarding.store') }}" class="px-4 py-2 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-xs font-bold text-[#051424] flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-sm text-[#051424]">pin_drop</span>
                            <span>{{ __('merchant.onboarding.hub.m2_cta_location') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Milestone 3: Online Selling Activation & KYC Vault -->
            <div class="bg-[#081628] rounded-2xl p-5 sm:p-6 border {{ ($sell['status'] ?? '') === 'completed' ? 'border-emerald-500/40' : 'border-[#1A304E]' }} space-y-4 shadow-sm">
                <div class="flex items-center justify-between border-b border-[#1A304E] pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-sm {{ ($sell['status'] ?? '') === 'completed' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-[#10243E] text-slate-300 border border-[#1A304E]' }}">
                            @if(($sell['status'] ?? '') === 'completed')
                                <span class="material-symbols-outlined text-lg">check</span>
                            @else
                                <span class="tabular-nums">3</span>
                            @endif
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-white">{{ $sell['label'] ?? __('merchant.onboarding.hub.m3_label') }}</h2>
                            <p class="text-xs text-slate-400">{{ __('merchant.onboarding.hub.m3_desc') }}</p>
                        </div>
                    </div>

                    <div>
                        @if(($sell['status'] ?? '') === 'completed')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">verified</span>
                                <span>{{ __('merchant.onboarding.hub.m3_completed') }}</span>
                            </span>
                        @elseif(($sell['status'] ?? '') === 'needs_changes')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">edit_document</span>
                                <span>{{ __('merchant.onboarding.hub.m3_needs_changes') }}</span>
                            </span>
                        @elseif(($sell['status'] ?? '') === 'rejected')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-rose-500/15 text-rose-400 border border-rose-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">cancel</span>
                                <span>{{ __('merchant.onboarding.hub.m3_rejected') }}</span>
                            </span>
                        @elseif(($sell['status'] ?? '') === 'pending_verification')
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-sky-500/15 text-sky-400 border border-sky-500/30 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">schedule</span>
                                <span>{{ __('merchant.onboarding.hub.m3_under_review') }}</span>
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-[#10243E] text-slate-300 border border-[#1A304E]">
                                {{ __('merchant.onboarding.hub.m3_not_submitted') }}
                            </span>
                        @endif
                    </div>
                </div>

                @php
                    $latestReview = $merchant->verificationReviews()->latest()->first();
                @endphp

                <!-- Failed Stage Alert Callouts in Milestone 3 -->
                @if(($sell['status'] ?? '') === 'needs_changes')
                    <div class="bg-amber-950/40 border border-amber-500/30 rounded-xl p-4 text-xs space-y-2 text-amber-200">
                        <div class="flex items-center gap-2 font-bold text-amber-300">
                            <span class="material-symbols-outlined text-base">warning</span>
                            <span>{{ __('merchant.onboarding.hub.m3_needs_changes') }}</span>
                        </div>
                        <p class="text-amber-200/90 leading-relaxed">
                            {{ __('merchant.onboarding.hub.m3_blocker_needs_changes') }}
                        </p>
                        @if($latestReview && $latestReview->reason)
                            <div class="bg-[#0B1B30] p-3 rounded-lg border border-[#1A304E] text-slate-200 text-xs">
                                <span class="font-bold text-[#FEA619] block mb-1">{{ __('merchant.onboarding.hub.m3_reviewer_feedback') }}</span>
                                <p>{{ $latestReview->reason }}</p>
                            </div>
                        @endif
                    </div>
                @elseif(($sell['status'] ?? '') === 'rejected')
                    <div class="bg-rose-950/40 border border-rose-500/30 rounded-xl p-4 text-xs space-y-2 text-rose-200">
                        <div class="flex items-center gap-2 font-bold text-rose-300">
                            <span class="material-symbols-outlined text-base">error</span>
                            <span>{{ __('merchant.onboarding.hub.m3_rejected') }}</span>
                        </div>
                        <p class="text-rose-200/90 leading-relaxed">
                            {{ __('merchant.onboarding.hub.m3_blocker_rejected') }}
                        </p>
                        @if($latestReview && $latestReview->reason)
                            <div class="bg-[#0B1B30] p-3 rounded-lg border border-[#1A304E] text-slate-200 text-xs">
                                <span class="font-bold text-rose-400 block mb-1">{{ __('merchant.onboarding.hub.m3_reviewer_feedback') }}</span>
                                <p>{{ $latestReview->reason }}</p>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Steps Checklist -->
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                    @foreach($sell['steps'] ?? [] as $step)
                        <div class="p-3 rounded-xl border {{ $step['done'] ? 'bg-[#0B1B30] border-emerald-500/25 text-emerald-300' : 'bg-[#0B1B30]/60 border-[#1A304E] text-slate-400' }} flex items-center gap-2 text-xs">
                            <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-500' }}">
                                {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                            </span>
                            <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-1 flex justify-end">
                    @if(($sell['status'] ?? '') === 'needs_changes')
                        <a href="{{ route($lp.'merchant.onboarding.verification') }}" class="px-4 py-2 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-xs font-bold text-[#051424] flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-base">edit_document</span>
                            <span>{{ __('merchant.onboarding.hub.m3_cta_resubmit') }}</span>
                        </a>
                    @elseif(($sell['status'] ?? '') === 'rejected')
                        <a href="tel:+201008894432" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-xs font-bold text-white flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-base">support_agent</span>
                            <span>{{ __('merchant.onboarding.hub.m3_cta_support') }}</span>
                        </a>
                    @elseif(($sell['status'] ?? '') === 'completed' || ($sell['status'] ?? '') === 'pending_verification')
                        <a href="{{ route($lp.'merchant.onboarding.verification') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-xs font-bold text-slate-200 flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-sm text-[#FEA619]">visibility</span>
                            <span>{{ __('merchant.onboarding.hub.m3_cta_manage') }}</span>
                        </a>
                    @else
                        <a href="{{ route($lp.'merchant.onboarding.verification') }}" class="px-4 py-2 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-xs font-bold text-[#051424] flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-base">upload_file</span>
                            <span>{{ __('merchant.onboarding.hub.m3_cta') }}</span>
                        </a>
                    @endif
                </div>
            </div>

        </div>

        <!-- Cairo Pilot District Field Officer Bar -->
        <div class="bg-[#081628] rounded-2xl p-5 border border-[#1A304E] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3.5">
                <div class="relative flex-shrink-0">
                    <div class="w-11 h-11 rounded-xl bg-[#10243E] border border-[#1A304E] flex items-center justify-center text-[#FEA619]">
                        <span class="material-symbols-outlined text-2xl">support_agent</span>
                    </div>
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-[#081628]"></span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-400">{{ __('merchant.onboarding.hub.officer_label') }}</span>
                        <span class="text-xs font-bold text-white">{{ __('merchant.onboarding.hub.officer_name') }}</span>
                    </div>
                    <p class="text-xs text-slate-300 mt-0.5">
                        {{ __('merchant.onboarding.hub.officer_desc') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                <a href="tel:+201008894432" class="px-3.5 py-2 rounded-lg bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-xs font-semibold text-slate-200 flex items-center gap-1.5 transition-colors font-latin">
                    <span class="material-symbols-outlined text-sm text-[#FEA619]">call</span>
                    <span dir="ltr">+20 100 889 4432</span>
                </a>
            </div>
        </div>

    </div>

    <!-- Column 2: Sticky Live Storefront Readiness Preview Sidebar (4 cols / 33%) -->
    <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-20">

        <!-- Readiness Gauge Card -->
        <div class="bg-[#081628] rounded-2xl p-6 border border-[#1A304E] shadow-sm flex flex-col items-center text-center space-y-4">
            <div class="w-full flex items-center justify-between border-b border-[#1A304E] pb-3">
                <div class="flex items-center gap-1.5 text-xs font-semibold text-white">
                    <span class="material-symbols-outlined text-sm text-[#FEA619]">speed</span>
                    <span>{{ __('merchant.onboarding.hub.readiness_gauge_title') }}</span>
                </div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-[#10243E] text-slate-300 border border-[#1A304E]">
                    {{ $completionPercentage }}%
                </span>
            </div>

            <!-- Circular Progress Dial -->
            <div class="relative w-36 h-36 flex items-center justify-center">
                <svg class="w-full h-full transform -rotate-90" viewBox="0 0 120 120">
                    <circle class="text-[#0B1B30] fill-none" cx="60" cy="60" r="50" stroke="currentColor" stroke-width="8"></circle>
                    <circle class="text-[#FEA619] fill-none transition-all duration-700 ease-out"
                            cx="60" cy="60" r="50" stroke="currentColor"
                            stroke-dasharray="314.159"
                            stroke-dashoffset="{{ $dashOffset }}"
                            stroke-linecap="round" stroke-width="8"></circle>
                </svg>
                <div class="absolute flex flex-col items-center justify-center">
                    <span class="text-2xl font-black text-white font-latin tabular-nums">{{ $completionPercentage }}%</span>
                    <span class="text-[11px] text-slate-400 font-medium">{{ __('merchant.onboarding.hub.readiness_done_label') }}</span>
                </div>
            </div>

            <div class="space-y-1">
                <h4 class="text-sm font-bold text-white">
                    @if($completionPercentage >= 100)
                        {{ __('merchant.onboarding.hub.readiness_full') }}
                    @elseif($completionPercentage >= 60)
                        {{ __('merchant.onboarding.hub.readiness_almost') }}
                    @else
                        {{ __('merchant.onboarding.hub.readiness_early') }}
                    @endif
                </h4>
                <p class="text-xs text-slate-400 max-w-xs leading-relaxed">
                    {{ __('merchant.onboarding.hub.readiness_notice') }}
                </p>
            </div>
        </div>

        <!-- Live Storefront Mobile Card Preview -->
        <div class="bg-[#081628] rounded-2xl border border-[#1A304E] overflow-hidden shadow-sm flex flex-col">
            <!-- Header -->
            <div class="p-3.5 bg-[#0B1B30] border-b border-[#1A304E] flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span class="text-xs font-bold text-white">{{ __('merchant.onboarding.hub.preview_title') }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-latin uppercase">Mobile Preview</span>
            </div>

            <!-- Simulated Card Body -->
            <div class="p-4 bg-[#051424] space-y-3.5">
                <!-- Cover Image & Badge -->
                <div class="relative w-full h-36 rounded-xl overflow-hidden bg-[#0B1B30] border border-[#1A304E] flex items-center justify-center">
                    @if($primaryStore && $primaryStore->storefront_photo_url)
                        <img src="{{ $primaryStore->storefront_photo_url }}" alt="{{ $primaryStore->name_ar }}" class="w-full h-full object-cover">
                    @else
                        <!-- High-Craft Architectural Placeholder -->
                        <div class="w-full h-full bg-[#081628] flex flex-col items-center justify-center p-4 text-center">
                            <span class="material-symbols-outlined text-3xl text-slate-500 mb-1">storefront</span>
                            <span class="text-xs text-slate-400 font-medium">{{ __('merchant.onboarding.hub.preview_placeholder_title') }}</span>
                            <span class="text-[10px] text-slate-500">{{ __('merchant.onboarding.hub.preview_placeholder_subtitle') }}</span>
                        </div>
                    @endif

                    <div class="absolute inset-0 bg-gradient-to-t from-[#051424] via-transparent to-transparent opacity-80"></div>

                    <!-- Verified Merchant Seal -->
                    <div class="absolute top-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#051424]/90 backdrop-blur-sm border border-[#1A304E] text-emerald-400 text-[10px] font-bold">
                        <span class="material-symbols-outlined text-xs">verified</span>
                        <span>{{ __('merchant.onboarding.hub.preview_verified_seal') }}</span>
                    </div>

                    <!-- Store Logo & Name on Cover Bottom -->
                    <div class="absolute bottom-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-[#0B1B30] border border-[#1A304E] p-1 flex items-center justify-center shadow">
                            @if($primaryStore && $primaryStore->logo_url)
                                <img src="{{ $primaryStore->logo_url }}" alt="Logo" class="w-full h-full object-contain">
                            @else
                                <span class="font-bold text-xs text-[#FEA619]">{{ mb_substr($merchant->display_name ?? 'M', 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="text-right rtl:text-right ltr:text-left">
                            <h5 class="text-xs font-bold text-white leading-tight drop-shadow">
                                {{ $primaryStore->name_ar ?? $merchant->display_name }}
                            </h5>
                            <span class="text-[10px] text-[#FEA619] font-medium leading-tight block">
                                {{ $primaryStore->name_en ?? $merchant->legal_name ?? 'Shaabyati Certified Merchant' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Location & Logistics -->
                <div class="space-y-1.5 text-xs text-slate-300">
                    <div class="flex items-center gap-1.5 text-slate-300">
                        <span class="material-symbols-outlined text-sm text-[#FEA619] flex-shrink-0">location_on</span>
                        <span class="truncate">{{ $primaryStore->location->address_text ?? __('merchant.onboarding.hub.preview_default_address') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-400 text-[11px]">
                        <span class="material-symbols-outlined text-sm text-slate-500 flex-shrink-0">local_shipping</span>
                        <span>{{ __('merchant.onboarding.hub.preview_logistics') }}</span>
                    </div>
                </div>

                <!-- Badges -->
                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-[#1A304E]">
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.district_tag') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ $merchant->business_type?->label() ?? __('merchant.onboarding.business.type_both') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-[#FEA619] text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.hub.preview_badge_warranty') }}
                    </span>
                </div>
            </div>

            <!-- Actionable Pre-Launch Checklist -->
            <div class="p-4 bg-[#081628] border-t border-[#1A304E] space-y-2.5">
                <span class="text-xs font-bold text-white block">{{ __('merchant.onboarding.hub.checklist_title') }}</span>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center gap-2 {{ ($reg['status'] ?? '') === 'completed' ? 'text-slate-200' : 'text-slate-400' }}">
                        <span class="material-symbols-outlined text-sm {{ ($reg['status'] ?? '') === 'completed' ? 'text-emerald-400' : 'text-slate-500' }}">
                            {{ ($reg['status'] ?? '') === 'completed' ? 'check_circle' : 'radio_button_unchecked' }}
                        </span>
                        <span>{{ __('merchant.onboarding.hub.checklist_item_1') }}</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $primaryStore ? 'text-slate-200' : 'text-slate-400' }}">
                        <span class="material-symbols-outlined text-sm {{ $primaryStore ? 'text-emerald-400' : 'text-slate-500' }}">
                            {{ $primaryStore ? 'check_circle' : 'radio_button_unchecked' }}
                        </span>
                        <span>{{ __('merchant.onboarding.hub.checklist_item_2') }}</span>
                    </div>
                    <div class="flex items-center gap-2 {{ ($sell['status'] ?? '') === 'completed' ? 'text-slate-200' : 'text-slate-400' }}">
                        <span class="material-symbols-outlined text-sm {{ ($sell['status'] ?? '') === 'completed' ? 'text-emerald-400' : 'text-slate-500' }}">
                            {{ ($sell['status'] ?? '') === 'completed' ? 'check_circle' : 'radio_button_unchecked' }}
                        </span>
                        <span>{{ __('merchant.onboarding.hub.checklist_item_3') }}</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
