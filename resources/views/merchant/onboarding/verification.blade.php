@extends('merchant.layout.onboarding')

@section('title', __('Business Verification Documents'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $status = $merchant->verification_status?->value ?? 'not_submitted';
@endphp

<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="space-y-1">
        <div class="flex items-center gap-2 text-xs text-amber-500 font-bold uppercase tracking-wider">
            <span>{{ __('Stage 6 of 6') }}</span>
            <span>·</span>
            <span>{{ __('Legal Identity & Verification') }}</span>
        </div>
        <h1 class="text-2xl font-extrabold text-white">{{ __('Business Identity Verification') }}</h1>
        <p class="text-xs text-slate-400">
            {{ __('Upload required business documentation to verify your identity and enable online customer payments. All files are encrypted and stored in private storage.') }}
        </p>
    </div>

    <!-- Status Banner -->
    <div class="p-4 rounded-2xl border flex items-center justify-between gap-4 {{ match($status) {
        'approved' => 'bg-emerald-950/40 border-emerald-500/40 text-emerald-300',
        'pending' => 'bg-sky-950/40 border-sky-500/40 text-sky-300',
        'needs_changes' => 'bg-amber-950/40 border-amber-500/40 text-amber-300',
        'rejected' => 'bg-rose-950/40 border-rose-500/40 text-rose-300',
        default => 'bg-slate-900 border-slate-800 text-slate-300',
    } }}">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-2xl {{ match($status) {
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
                <h3 class="text-xs font-bold uppercase tracking-wider">{{ __('Verification Status') }}</h3>
                <p class="text-sm font-extrabold text-white">
                    {{ match($status) {
                        'approved' => __('Approved — Business Identity Verified'),
                        'pending' => __('Pending Review — Under Investigation by Compliance'),
                        'needs_changes' => __('Changes Required — Please re-upload corrected documents'),
                        'rejected' => __('Rejected — Verification declined'),
                        default => __('Not Submitted — Required for online payments'),
                    } }}
                </p>
            </div>
        </div>
    </div>

    <!-- Reviewer Explanations / Notes if rejected or needs changes -->
    @if($reviews->isNotEmpty())
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
            <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider">{{ __('Review History & Feedback') }}</h3>
            <div class="divide-y divide-slate-800">
                @foreach($reviews as $rev)
                    <div class="py-2.5 space-y-1 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-200 capitalize">{{ $rev->decision }}</span>
                            <span class="text-slate-500 text-[11px]">{{ $rev->created_at?->diffForHumans() }}</span>
                        </div>
                        @if($rev->reason)
                            <p class="text-slate-300 bg-slate-800/60 p-2.5 rounded-lg border border-slate-700/60 font-mono text-[11px]">
                                {{ $rev->reason }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Upload Form -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
        <form action="{{ route($lp.'merchant.onboarding.verification.save') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <!-- National ID Card -->
            <div class="space-y-1.5">
                <label for="national_id_file" class="block text-xs font-bold text-slate-300">
                    {{ __('National ID Card (بطاقة الرقم القومي للمالك / المفوض)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="file"
                       name="national_id_file"
                       id="national_id_file"
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-slate-950 hover:file:bg-amber-400">
                <p class="text-[11px] text-slate-500">{{ __('Clear front and back photo or PDF scan (max 10MB).') }}</p>
            </div>

            <!-- Commercial Register -->
            <div class="space-y-1.5">
                <label for="commercial_register_file" class="block text-xs font-bold text-slate-300">
                    {{ __('Commercial Register (السجل التجاري الساري)') }}
                </label>
                <input type="file"
                       name="commercial_register_file"
                       id="commercial_register_file"
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-slate-950 hover:file:bg-amber-400">
            </div>

            <!-- Tax Card -->
            <div class="space-y-1.5">
                <label for="tax_card_file" class="block text-xs font-bold text-slate-300">
                    {{ __('Tax Card (البطاقة الضريبية)') }}
                </label>
                <input type="file"
                       name="tax_card_file"
                       id="tax_card_file"
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-slate-950 hover:file:bg-amber-400">
            </div>

            <!-- Additional Proof -->
            <div class="space-y-1.5">
                <label for="other_file" class="block text-xs font-bold text-slate-300">
                    {{ __('Electricity/Utility Bill or Shop Lease (إيصال مرافق أو عقد إيجار المحل)') }}
                </label>
                <input type="file"
                       name="other_file"
                       id="other_file"
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-slate-950 hover:file:bg-amber-400">
            </div>

            <!-- Uploaded Documents List -->
            @if($documents->isNotEmpty())
                <div class="pt-3 border-t border-slate-800 space-y-2">
                    <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider">{{ __('Uploaded Documents on Record') }}</h4>
                    <div class="space-y-1.5">
                        @foreach($documents as $doc)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm text-slate-400">description</span>
                                    <span class="font-medium text-slate-200">{{ $doc->original_filename ?? $doc->document_type }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $doc->status === 'approved' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-700 text-slate-300' }}">
                                    {{ $doc->status }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Submit Action -->
            <div class="pt-4 flex items-center justify-between border-t border-slate-800">
                <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors">
                    {{ __('Back to Overview') }}
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition-all shadow-md flex items-center gap-2">
                    <span>{{ __('Upload & Submit for Review') }}</span>
                    <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

