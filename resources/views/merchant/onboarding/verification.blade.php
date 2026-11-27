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

        <!-- Interactive Multi-Step Stepper Navigation -->
        @include('merchant.onboarding.partials.stepper', ['currentStep' => 3, 'merchant' => $merchant])

        <!-- Stage Header -->
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                {{ __('merchant.onboarding.verification.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
                {{ __('merchant.onboarding.verification.desc') }}
            </p>
        </div>

        <!-- Verification Status Banner & Failed Stage Alerts -->
        @if($status === 'needs_changes')
            <div class="bg-amber-950/60 border border-amber-500/50 rounded-2xl p-5 space-y-3 text-amber-200 shadow-md">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-amber-400 text-2xl flex-shrink-0 mt-0.5">edit_document</span>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-white">{{ __('merchant.onboarding.verification.needs_changes_banner_title') }}</h3>
                        <p class="text-xs text-amber-200/90 leading-relaxed">{{ __('merchant.onboarding.verification.needs_changes_banner_desc') }}</p>
                    </div>
                </div>
                @if($reviews->isNotEmpty() && $reviews->first()->reason)
                    <div class="bg-[#0B1B30] border border-amber-500/30 rounded-xl p-3.5 text-xs text-slate-200 space-y-1">
                        <span class="text-[11px] font-bold text-[#FEA619] uppercase tracking-wider block">{{ __('merchant.onboarding.hub.m3_reviewer_feedback') }}</span>
                        <p class="text-xs text-white leading-relaxed">{{ $reviews->first()->reason }}</p>
                    </div>
                @endif
            </div>
        @elseif($status === 'rejected')
            <div class="bg-rose-950/60 border border-rose-500/50 rounded-2xl p-5 space-y-3 text-rose-200 shadow-md">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-rose-400 text-2xl flex-shrink-0 mt-0.5">cancel</span>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-white">{{ __('merchant.onboarding.verification.rejected_banner_title') }}</h3>
                        <p class="text-xs text-rose-200/90 leading-relaxed">{{ __('merchant.onboarding.verification.rejected_banner_desc') }}</p>
                    </div>
                </div>
                @if($reviews->isNotEmpty() && $reviews->first()->reason)
                    <div class="bg-[#0B1B30] border border-rose-500/30 rounded-xl p-3.5 text-xs text-slate-200 space-y-1">
                        <span class="text-[11px] font-bold text-rose-400 uppercase tracking-wider block">{{ __('merchant.onboarding.hub.m3_reviewer_feedback') }}</span>
                        <p class="text-xs text-white leading-relaxed">{{ $reviews->first()->reason }}</p>
                    </div>
                @endif
            </div>
        @else
            <div class="p-4 sm:p-5 rounded-2xl border flex items-center justify-between gap-4 {{ match($status) {
                'approved' => 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200',
                'pending' => 'bg-sky-950/40 border-sky-500/40 text-sky-200',
                default => 'bg-[#081628] border-[#1A304E] text-slate-300',
            } }}">
                <div class="flex items-center gap-3.5">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl {{ match($status) {
                        'approved' => 'text-emerald-400',
                        'pending' => 'text-sky-400',
                        default => 'text-slate-400',
                    } }}">
                        {{ match($status) {
                            'approved' => 'verified_user',
                            'pending' => 'schedule',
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
        @endif

        <!-- Document Upload Form -->
        <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-7 shadow-sm">
            <form action="{{ route($lp.'merchant.onboarding.verification.save') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Progressive Compliance: Primary Fast-Track National ID Card Block -->
                <div class="p-5 rounded-2xl border border-[#FEA619]/30 bg-[#0B1B30] space-y-3.5 relative overflow-hidden shadow-sm">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#FEA619]/15 border border-[#FEA619]/30 flex items-center justify-center text-[#FEA619] flex-shrink-0">
                                <span class="material-symbols-outlined text-xl">badge</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-white">{{ __('merchant.onboarding.verification.doc_national_id_title') }} <span class="text-rose-500">*</span></h3>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/25 font-bold">
                                        {{ __('merchant.onboarding.verification.doc_national_id_fasttrack_badge') }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.verification.doc_national_id_hint') }}</span>
                            </div>
                        </div>
                        <span class="text-[10px] px-2.5 py-1 rounded-md bg-[#10243E] text-slate-300 border border-[#1A304E] font-medium self-start sm:self-auto">
                            {{ __('merchant.onboarding.verification.doc_national_id_badge') }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-300 leading-relaxed">
                        {{ __('merchant.onboarding.verification.doc_national_id_fasttrack_desc') }}
                    </p>

                    <div class="pt-1">
                        <input type="file"
                               name="national_id_file"
                               id="national_id_file"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424] cursor-pointer">
                        @error('national_id_file')
                            <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                @php
                    $hasOptionalErrors = $errors->has('commercial_register_file') || $errors->has('tax_card_file') || $errors->has('other_file');
                    $hasOptionalOld = old('commercial_register_file') || old('tax_card_file') || old('other_file');
                    $isOptionalOpen = $hasOptionalErrors || $hasOptionalOld;
                @endphp

                <!-- Progressive Accordion: Unlock Higher Limits & Optional Compliance Docs -->
                <div class="rounded-2xl border border-[#1A304E] bg-[#0B1B30]/60 overflow-hidden">
                    <button type="button"
                            onclick="toggleOptionalDocsAccordion()"
                            class="w-full p-4 sm:p-5 flex items-center justify-between text-right rtl:text-right ltr:text-left hover:bg-[#10243E]/40 transition-colors cursor-pointer select-none">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-[#10243E] flex items-center justify-center text-slate-300 flex-shrink-0">
                                <span class="material-symbols-outlined text-lg">verified</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs sm:text-sm font-bold text-white">{{ __('merchant.onboarding.verification.optional_accordion_title') }}</h4>
                                    <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-[#FEA619] border border-[#1A304E] font-medium hidden sm:inline">
                                        {{ __('merchant.onboarding.verification.optional_accordion_badge') }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400 block mt-0.5">{{ __('merchant.onboarding.verification.optional_accordion_subtitle') }}</span>
                            </div>
                        </div>
                        <span id="optional-accordion-icon" class="material-symbols-outlined text-slate-400 transition-transform duration-200 {{ $isOptionalOpen ? 'rotate-180' : '' }}">
                            expand_more
                        </span>
                    </button>

                    <div id="optional-docs-body" class="{{ $isOptionalOpen ? '' : 'hidden' }} p-4 sm:p-5 border-t border-[#1A304E] space-y-4 bg-[#081628]/60">
                        <p class="text-xs text-slate-300 leading-relaxed">
                            {{ __('merchant.onboarding.verification.optional_accordion_desc') }}
                        </p>

                        <!-- Optional 1: Commercial Register -->
                        <div class="p-3.5 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-base text-[#FEA619]">description</span>
                                    <h5 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_cr_title') }}</h5>
                                </div>
                                <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_cr_hint') }}</span>
                            </div>
                            <input type="file"
                                   name="commercial_register_file"
                                   id="commercial_register_file"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                        </div>

                        <!-- Optional 2: Tax Card -->
                        <div class="p-3.5 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-base text-[#FEA619]">receipt_long</span>
                                    <h5 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_tax_title') }}</h5>
                                </div>
                                <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_tax_hint') }}</span>
                            </div>
                            <input type="file"
                                   name="tax_card_file"
                                   id="tax_card_file"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                        </div>

                        <!-- Optional 3: Premises Lease or Utility -->
                        <div class="p-3.5 rounded-xl border border-[#1A304E] bg-[#0B1B30] space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-base text-[#FEA619]">store</span>
                                    <h5 class="text-xs font-bold text-white">{{ __('merchant.onboarding.verification.doc_other_title') }}</h5>
                                </div>
                                <span class="text-[10px] text-slate-400">{{ __('merchant.onboarding.verification.doc_other_hint') }}</span>
                            </div>
                            <input type="file"
                                   name="other_file"
                                   id="other_file"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                        </div>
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
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold {{ $doc->status === 'approved' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($doc->status === 'rejected' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-[#10243E] text-slate-300 border border-[#1A304E]') }}">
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
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-[#1A304E]">
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                            <span>{{ __('merchant.onboarding.common.back_to_hub') }}</span>
                        </a>
                        <span class="text-slate-600">|</span>
                        <a href="{{ route($lp.'merchant.onboarding.store') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm rtl:rotate-180">chevron_left</span>
                            <span>{{ __('merchant.onboarding.common.previous_step') }}</span>
                        </a>
                    </div>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-sm transition-all shadow-md flex items-center gap-2">
                        <span class="material-symbols-outlined text-base">cloud_upload</span>
                        <span>{{ $status === 'needs_changes' ? __('merchant.onboarding.verification.resubmit_btn') : __('merchant.onboarding.verification.submit_btn') }}</span>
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

@push('scripts')
<script>
    function toggleOptionalDocsAccordion() {
        const body = document.getElementById('optional-docs-body');
        const icon = document.getElementById('optional-accordion-icon');
        if (body.classList.contains('hidden')) {
            body.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            body.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }
</script>
@endpush
@endsection
