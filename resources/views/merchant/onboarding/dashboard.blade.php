@extends('merchant.layout.onboarding')

@section('title', __('Onboarding Overview') . ' — ' . ($merchant->display_name ?? ''))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $milestones = $progress['milestones'] ?? [];
    $reg = $milestones['registration'] ?? [];
    $pub = $milestones['store_publication'] ?? [];
    $sell = $milestones['online_selling'] ?? [];
    $nextAction = $progress['next_action'] ?? null;
@endphp

<!-- Hero Banner -->
<div class="bg-gradient-to-r from-slate-900 via-slate-900 to-slate-800 rounded-2xl p-6 border border-slate-800 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-xl">
    <div>
        <div class="flex items-center gap-2 mb-2">
            <span class="text-xs uppercase font-extrabold tracking-wider text-amber-500 bg-amber-500/10 px-2.5 py-0.5 rounded-full border border-amber-500/20">
                {{ __('Onboarding Portal') }}
            </span>
            <span class="text-xs text-slate-400">· {{ $merchant->display_name }}</span>
            @if($primaryStore = $merchant->stores->first())
                <span class="text-xs text-amber-400">· {{ $primaryStore->name_ar ?? $primaryStore->name_en }}</span>
            @endif
        </div>
        <h1 class="text-2xl font-extrabold text-white">
            {{ __('Welcome, :name! Let\'s get your store ready for shoppers.', ['name' => auth()->user()->name]) }}
        </h1>
        <p class="text-xs text-slate-400 mt-1 max-w-2xl leading-relaxed">
            {{ __('Follow the 3 guided milestones below to register your physical storefront, list authentic products from the shared catalog, and activate your store for public discovery.') }}
        </p>
    </div>

    @if($nextAction)
        <a href="{{ route($lp . $nextAction['route']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition-all shadow-lg shadow-amber-500/20 whitespace-nowrap">
            <span>{{ $nextAction['label'] }}</span>
            <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
        </a>
    @endif
</div>

<!-- 3 Milestones Grid -->
<div class="space-y-6">

    <!-- Milestone 1: Merchant Registration -->
    <div class="bg-slate-900 rounded-2xl p-6 border {{ $reg['status'] === 'completed' ? 'border-emerald-500/40 bg-slate-900/90' : 'border-slate-800' }} space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm {{ $reg['status'] === 'completed' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                    @if($reg['status'] === 'completed')
                        <span class="material-symbols-outlined text-base">check</span>
                    @else
                        1
                    @endif
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">{{ $reg['label'] ?? __('Merchant Registration') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('Set up your business entity and physical storefront in an active commercial district.') }}</p>
                </div>
            </div>

            <div>
                @if($reg['status'] === 'completed')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">check_circle</span>
                        {{ __('Completed') }}
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                        {{ __('In Progress') }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Steps list -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach($reg['steps'] ?? [] as $step)
                <div class="p-3.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-950/20 border-emerald-500/20 text-emerald-300' : 'bg-slate-800/40 border-slate-700/60 text-slate-400' }} flex items-center gap-2.5 text-xs">
                    <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-400' }}">
                        {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                    </span>
                    <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>

        @if($reg['status'] !== 'completed')
            <div class="pt-2 flex justify-end">
                <a href="{{ route($lp.'merchant.onboarding.store') }}" class="text-xs text-amber-400 hover:text-amber-300 font-bold flex items-center gap-1">
                    <span>{{ __('Continue Store Setup') }}</span>
                    <span class="material-symbols-outlined text-xs rtl:rotate-180">arrow_forward</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Milestone 2: Store Publication -->
    <div class="bg-slate-900 rounded-2xl p-6 border {{ $pub['status'] === 'completed' ? 'border-emerald-500/40' : 'border-slate-800' }} space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm {{ $pub['status'] === 'completed' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700' }}">
                    @if($pub['status'] === 'completed')
                        <span class="material-symbols-outlined text-base">check</span>
                    @else
                        2
                    @endif
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">{{ $pub['label'] ?? __('Store Publication') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('Complete store location, submit your first product listing, and await admin approval for public visibility.') }}</p>
                </div>
            </div>

            <div>
                @if($pub['status'] === 'completed')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">store</span>
                        {{ __('Published & Live') }}
                    </span>
                @elseif($pub['status'] === 'pending_moderation')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-500/15 text-sky-400 border border-sky-500/30 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">hourglass_empty</span>
                        {{ __('Under Review') }}
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-800 text-slate-400 border border-slate-700">
                        {{ __('Pending First Listing') }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Steps list -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            @foreach($pub['steps'] ?? [] as $step)
                <div class="p-3.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-950/20 border-emerald-500/20 text-emerald-300' : 'bg-slate-800/40 border-slate-700/60 text-slate-400' }} flex items-center gap-2.5 text-xs">
                    <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-400' }}">
                        {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                    </span>
                    <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>

        <!-- Actionable Blockers Banner -->
        @if(!empty($pub['blockers']))
            <div class="bg-amber-950/30 border border-amber-500/20 rounded-xl p-3.5 flex items-start gap-2.5 text-xs text-amber-300">
                <span class="material-symbols-outlined text-amber-400 text-base mt-0.5">warning</span>
                <div class="space-y-1">
                    <span class="font-bold">{{ __('Requirements to publish your store:') }}</span>
                    <ul class="list-disc list-inside space-y-0.5 text-amber-200/90 text-xs">
                        @foreach($pub['blockers'] as $blocker)
                            @if($blocker === 'STORE_PROFILE_INCOMPLETE')
                                <li>{{ __('Complete store profile and physical address') }}</li>
                            @elseif($blocker === 'FIRST_LISTING_NOT_SUBMITTED')
                                <li>{{ __('Submit your first product listing from the shared catalog') }}</li>
                            @elseif($blocker === 'LISTING_MODERATION_PENDING')
                                <li>{{ __('Your first product is in the review queue; approval will automatically publish your store') }}</li>
                            @else
                                <li>{{ $blocker }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="pt-2 flex justify-end gap-3">
            <a href="{{ route($lp.'merchant.onboarding.listing') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-sm text-amber-400">add_circle</span>
                <span>{{ __('Add / Manage Products') }}</span>
            </a>
        </div>
    </div>

    <!-- Milestone 3: Online Selling Activation -->
    <div class="bg-slate-900 rounded-2xl p-6 border {{ $sell['status'] === 'completed' ? 'border-emerald-500/40' : 'border-slate-800' }} space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm {{ $sell['status'] === 'completed' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700' }}">
                    @if($sell['status'] === 'completed')
                        <span class="material-symbols-outlined text-base">check</span>
                    @else
                        3
                    @endif
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">{{ $sell['label'] ?? __('Online Selling Activation') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('Submit verification documents (National ID, Commercial Register) to unlock customer online checkout.') }}</p>
                </div>
            </div>

            <div>
                @if($sell['status'] === 'completed')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">verified</span>
                        {{ __('Payment Enabled') }}
                    </span>
                @elseif($sell['status'] === 'pending_verification')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-500/15 text-sky-400 border border-sky-500/30 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">pending</span>
                        {{ __('Documents Under Review') }}
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-800 text-slate-400 border border-slate-700">
                        {{ __('Not Submitted') }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Steps list -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            @foreach($sell['steps'] ?? [] as $step)
                <div class="p-3.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-950/20 border-emerald-500/20 text-emerald-300' : 'bg-slate-800/40 border-slate-700/60 text-slate-400' }} flex items-center gap-2.5 text-xs">
                    <span class="material-symbols-outlined text-base {{ $step['done'] ? 'text-emerald-400' : 'text-slate-400' }}">
                        {{ $step['done'] ? 'check_circle' : 'radio_button_unchecked' }}
                    </span>
                    <span class="font-medium {{ $step['done'] ? 'text-slate-200' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>

        <div class="pt-2 flex justify-end gap-3">
            <a href="{{ route($lp.'merchant.onboarding.verification') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-sm text-amber-400">upload_file</span>
                <span>{{ __('Submit Verification Documents') }}</span>
            </a>
        </div>
    </div>

</div>
@endsection

