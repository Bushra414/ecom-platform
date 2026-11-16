@extends('merchant.layout.onboarding')

@section('title', __('merchant.onboarding.verification.meta_title'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $status = $merchant->verification_status?->value ?? 'not_submitted';
@endphp

<!-- Main 2-Column Grid: 68% Main Stage Wizard + 32% Live Preview Sidebar -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Column 1: Main Stage Wizard Form (8 cols / 67%) -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Stepper Header -->
        <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs text-[#FEA619] font-bold uppercase tracking-wider">
                <span class="px-2 py-0.5 rounded bg-[#FEA619]/10 border border-[#FEA619]/20">{{ __('merchant.onboarding.verification.stepper_stage') }}</span>
                <span class="text-slate-500">·</span>
                <span class="text-slate-300">{{ __('merchant.onboarding.verification.stepper_title') }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                {{ __('merchant.onboarding.verification.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
                {{ __('merchant.onboarding.verification.desc') }}
            </p>
        </div>

        <!-- Verification Status Banner -->
        <div class="p-4 sm:p-5 rounded-2xl border flex items-center justify-between gap-4 {{ match($status) {
            'approved' => 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200',
            'pending' => 'bg-sky-950/40 border-sky-500/40 text-sky-200',
            'needs_changes' => 'bg-amber-950/40 border-amber-500/40 text-amber-200',
            'rejected' => 'bg-rose-950/40 border-rose-500/40 text-rose-200',
            default => 'bg-[#081628] border-[#1A304E] text-slate-300',
        } }}">
            <div class="flex items-center gap-3.5">
                <span class="material-symbols-outlined text-2xl sm:text-3xl {{ match($status) {
                    'approved' => 'text-emerald-400',
                    'pending' => 'text-sky-400',
                    'needs_changes' => 'text-amber-400',
                    'rejected' => 'text-rose-400',
                    default => 'text-slate-400',
                } }}">
                    {{ match($status) {
                        'approved' => 'verified_user',
                        'pending' => 'schedule',
                        'needs_changes' => 'edit_document',
                        'rejected' => 'cancel',
                        default => 'help_outline',
                    } }}
                </span>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('merchant.onboarding.verification.status_label') }}</h3>
                    <p class="text-sm font-bold text-white mt-0.5">
                        {{ __('merchant.onboarding.verification.status_' . $status) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Reviewer Feedback / History (if changes requested) -->
        @if($reviews->isNotEmpty())
            <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-5 space-y-3 shadow-sm">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#FEA619]">rate_review</span>
                    <span>{{ __('merchant.onboarding.verification.review_history_title') }}</span>
                </h3>
                <div class="divide-y divide-[#1A304E]">
                    @foreach($reviews as $rev)
                        <div class="py-3 space-y-1 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white capitalize">
                                    {{ $rev->decision === 'needs_changes' ? __('merchant.onboarding.verification.decision_needs_changes') : ($rev->decision === 'approved' ? __('merchant.onboarding.verification.decision_approved') : $rev->decision) }}
                                </span>
                                <span class="text-slate-400 text-[11px] font-latin">{{ $rev->created_at?->diffForHumans() }}</span>
                            </div>
                            @if($rev->reason)
                                <p class="text-slate-200 bg-[#0B1B30] p-3 rounded-xl border border-[#1A304E] text-xs leading-relaxed">
                                    {{ $rev->reason }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Document Upload Form -->
        <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-7 shadow-sm">
            <form action="{{ route($lp.'merchant.onboarding.verification.save') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- 2x2 Bento KYC Vault Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <!-- Document 1: National ID Card -->
                    <div class="p-4 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-lg">badge</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_national_id_title') }} <span class="text-rose-500">*</span></h4>
                                    <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_national_id_hint') }}</span>
                                </div>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-slate-300 border border-[#1A304E]">{{ __('merchant.onboarding.verification.doc_national_id_badge') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-snug">
                            {{ __('merchant.onboarding.verification.doc_national_id_desc') }}
                        </p>
                        <input type="file"
                               name="national_id_file"
                               id="national_id_file"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                    </div>

                    <!-- Document 2: Commercial Register -->
                    <div class="p-4 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-lg">description</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_cr_title') }}</h4>
                                    <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_cr_hint') }}</span>
                                </div>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-[#FEA619] border border-[#1A304E]">{{ __('merchant.onboarding.verification.doc_cr_badge') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-snug">
                            {{ __('merchant.onboarding.verification.doc_cr_desc') }}
                        </p>
                        <input type="file"
                               name="commercial_register_file"
                               id="commercial_register_file"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                    </div>

                    <!-- Document 3: Tax Card -->
                    <div class="p-4 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-lg">receipt_long</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_tax_title') }}</h4>
                                    <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_tax_hint') }}</span>
                                </div>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-slate-300 border border-[#1A304E]">{{ __('merchant.onboarding.verification.doc_tax_badge') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-snug">
                            {{ __('merchant.onboarding.verification.doc_tax_desc') }}
                        </p>
                        <input type="file"
                               name="tax_card_file"
                               id="tax_card_file"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                    </div>

                    <!-- Document 4: Shop Lease or Utility Bill -->
                    <div class="p-4 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-lg">store</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_other_title') }}</h4>
                                    <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_other_hint') }}</span>
                                </div>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-slate-300 border border-[#1A304E]">{{ __('merchant.onboarding.verification.doc_other_badge') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-snug">
                            {{ __('merchant.onboarding.verification.doc_other_desc') }}
                        </p>
                        <input type="file"
                               name="other_file"
                               id="other_file"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                    </div>

                </div>

                <!-- Uploaded Documents on Record -->
                @if($documents->isNotEmpty())
                    <div class="pt-3 border-t border-[#1A304E] space-y-2.5">
                        <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider">{{ __('merchant.onboarding.verification.uploaded_records_title') }}</h4>
                        <div class="space-y-1.5">
                            @foreach($documents as $doc)
                                <div class="flex items-center justify-between p-3 rounded-xl bg-[#0B1B30] border border-[#1A304E] text-xs">
                                    <div class="flex items-center gap-2.5">
                                        <span class="material-symbols-outlined text-base text-[#FEA619]">description</span>
                                        <div>
                                            <span class="font-medium text-white block">{{ $doc->original_filename ?? $doc->document_type }}</span>
                                            <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_type_prefix') }} {{ match($doc->document_type) {
                                                'national_id' => __('merchant.onboarding.verification.doc_type_national_id'),
                                                'commercial_register' => __('merchant.onboarding.verification.doc_type_cr'),
                                                'tax_card' => __('merchant.onboarding.verification.doc_type_tax'),
                                                default => __('merchant.onboarding.verification.doc_type_other'),
                                            } }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold {{ $doc->status === 'approved' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-[#10243E] text-slate-300 border border-[#1A304E]' }}">
                                        {{ match($doc->status) {
                                            'approved' => __('merchant.onboarding.verification.status_doc_approved'),
                                            'pending' => __('merchant.onboarding.verification.status_doc_pending'),
                                            'rejected' => __('merchant.onboarding.verification.status_doc_rejected'),
                                            default => $doc->status,
                                        } }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Submit Action Buttons -->
                <div class="pt-4 flex items-center justify-between border-t border-[#1A304E]">
                    <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                        <span>{{ __('merchant.onboarding.common.back_to_hub') }}</span>
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-sm transition-all shadow-md flex items-center gap-2">
                        <span class="material-symbols-outlined text-base">cloud_upload</span>
                        <span>{{ __('merchant.onboarding.verification.submit_btn') }}</span>
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Column 2: Sticky Live Storefront Readiness Preview Sidebar (4 cols / 33%) -->
    <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-20">

        <!-- Legal Compliance & Protection Card -->
        <div class="bg-[#081628] rounded-2xl border border-[#1A304E] p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-2 text-xs font-bold text-white border-b border-[#1A304E] pb-3">
                <span class="material-symbols-outlined text-base text-[#FEA619]">policy</span>
                <span>{{ __('merchant.onboarding.verification.compliance_title') }}</span>
            </div>

            <div class="space-y-3 text-xs text-slate-300 leading-relaxed">
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-sm text-emerald-400 mt-0.5 flex-shrink-0">check_circle</span>
                    <p>{{ __('merchant.onboarding.verification.compliance_point_1') }}</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-sm text-emerald-400 mt-0.5 flex-shrink-0">check_circle</span>
                    <p>{{ __('merchant.onboarding.verification.compliance_point_2') }}</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-sm text-emerald-400 mt-0.5 flex-shrink-0">check_circle</span>
                    <p>{{ __('merchant.onboarding.verification.compliance_point_3') }}</p>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-[#0B1B30] border border-[#1A304E] space-y-1">
                <span class="text-xs font-bold text-white block">{{ __('merchant.onboarding.verification.review_sla_title') }}</span>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    {{ __('merchant.onboarding.verification.review_sla_desc') }}
                </p>
            </div>
        </div>

        <!-- Support Assistance -->
        <div class="bg-[#081628] rounded-2xl border border-[#1A304E] p-5 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-xs font-bold text-white">
                <span class="material-symbols-outlined text-sm text-[#FEA619]">contact_support</span>
                <span>{{ __('merchant.onboarding.verification.support_title') }}</span>
            </div>
            <p class="text-xs text-slate-300 leading-relaxed">
                {{ __('merchant.onboarding.verification.support_desc') }}
            </p>
            <a href="tel:+201008894432" class="w-full py-2 rounded-xl bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-xs font-bold text-slate-200 flex items-center justify-center gap-1.5 transition-colors font-latin">
                <span class="material-symbols-outlined text-sm text-[#FEA619]">call</span>
                <span dir="ltr">+20 100 889 4432</span>
            </a>
        </div>

    </div>

</div>
@endsection
