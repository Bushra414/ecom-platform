@extends('customer.layouts.app')

@section('customer_title', __('customer.nav.settings'))

@section('customer_content')
@php
    $currentLocale = app()->getLocale();
    $isAr = $currentLocale === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $userPrefs = $preferences ?? [];
    $securityPrefs = $userPrefs['security'] ?? [];
@endphp

<div class="space-y-6">
    <!-- Breadcrumb & Top Actions Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-[#1c2d42]">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a class="hover:text-[#fea619] transition-colors" href="{{ route($lp.'customer.dashboard') }}">{{ __('customer.portal_title') }}</a>
                <span>/</span>
                <span class="text-[#fea619] font-medium">{{ __('customer.settings_tabs.profile') }}</span>
            </div>
            <h1 class="text-xl font-bold text-white">
                {{ __('customer.nav.settings') }}
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('customer.profile.subtitle') }}
            </p>
        </div>

        <!-- Quick Anchor Navigation Pills -->
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <a href="#profile" class="px-3.5 py-1.5 rounded-lg bg-[#0d1c2d] hover:bg-[#162638] text-xs font-semibold text-slate-300 hover:text-white border border-[#1c2d42] transition-colors">
                {{ __('customer.settings_tabs.profile') }}
            </a>
            <a href="#security" class="px-3.5 py-1.5 rounded-lg bg-[#0d1c2d] hover:bg-[#162638] text-xs font-semibold text-slate-300 hover:text-white border border-[#1c2d42] transition-colors">
                {{ __('customer.settings_tabs.security') }}
            </a>
            <a href="#delete-account" class="px-3.5 py-1.5 rounded-lg bg-[#0d1c2d] hover:bg-red-500/10 text-xs font-semibold text-red-400 hover:text-red-300 border border-red-500/20 transition-colors">
                {{ __('customer.settings_tabs.delete_account') }}
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PROFILE FORM: Contact Information & Personal Information (Stitch Modules) -->
    <!-- ========================================================================= -->
    <form id="profile" action="{{ route($lp.'customer.settings.profile.update') }}" method="POST" class="space-y-6 scroll-mt-28">
        @csrf

        <!-- CARD 1: Contact Information (Stitch Module) -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-5 flex flex-col gap-4 shadow-sm">
            <div class="flex items-center justify-between border-b border-[#1c2d42] pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#162638] text-[#fea619] flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg">contact_mail</span>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white">{{ $isAr ? 'بيانات التواصل وتأكيد الحساب' : 'Contact Information' }}</h2>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 text-[11px] text-[#22c55e] font-medium">
                    <span class="material-symbols-outlined text-sm">verified</span>
                    <span>{{ __('customer.verified_account') }}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <!-- Email Address -->
                <div class="flex flex-col gap-1.5">
                    <label class="font-semibold text-slate-300">
                        {{ __('customer.profile.email') }} <span class="text-red-400">*</span>
                    </label>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <span class="material-symbols-outlined text-slate-500 text-lg me-2.5 shrink-0">mail</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-mono shadow-none ring-0 focus:ring-0 focus:outline-none placeholder:text-slate-500">
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-[#22c55e] mt-0.5">
                        <span class="material-symbols-outlined text-sm">check_circle</span>
                        <span class="text-[11px] font-medium">{{ __('customer.profile.email_verified') }}</span>
                    </div>
                </div>

                <!-- Egyptian Mobile Number -->
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <label class="font-semibold text-slate-300">
                            {{ __('customer.profile.phone') }} <span class="text-red-400">*</span>
                        </label>
                        <span class="text-[10px] text-[#fea619] font-medium flex items-center gap-0.5">
                            <span class="material-symbols-outlined text-xs">verified</span>
                            <span>{{ __('customer.profile.phone_verified') }}</span>
                        </span>
                    </div>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <span class="flex items-center gap-1.5 text-xs text-slate-300 me-2.5 pe-2.5 border-e border-[#1c2d42] font-semibold shrink-0">
                            <span>🇪🇬</span>
                            <span dir="ltr">+20</span>
                        </span>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required placeholder="1012345678" dir="ltr"
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-mono tracking-wider shadow-none ring-0 focus:ring-0 focus:outline-none placeholder:text-slate-500">
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5">{{ __('customer.profile.phone_help') }}</span>
                </div>
            </div>
        </div>

        <!-- CARD 2: Personal Information Form (Stitch Module) -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-5 flex flex-col gap-4 shadow-sm">
            <div class="flex items-center justify-between border-b border-[#1c2d42] pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#162638] text-[#fea619] flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg">badge</span>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white">{{ __('customer.profile.title') }}</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">{{ __('customer.profile.subtitle') }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <!-- First Name & Last Name -->
                <div class="flex flex-col gap-1.5">
                    <label class="font-semibold text-slate-300">
                        {{ __('First Name') }} <span class="text-red-400">*</span>
                    </label>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" required
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-medium shadow-none ring-0 focus:ring-0 focus:outline-none placeholder:text-slate-500">
                        <span class="material-symbols-outlined text-slate-400 text-base ms-2 shrink-0">edit</span>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="font-semibold text-slate-300">
                        {{ __('Last Name') }}
                    </label>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}"
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-medium shadow-none ring-0 focus:ring-0 focus:outline-none placeholder:text-slate-500">
                        <span class="material-symbols-outlined text-slate-400 text-base ms-2 shrink-0">edit</span>
                    </div>
                </div>

                <!-- Birthday with Calendar Icon -->
                <div class="flex flex-col gap-1.5">
                    <label class="font-semibold text-slate-300">
                        {{ __('customer.profile.birthdate') }}
                    </label>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <input type="date" name="birthdate" value="{{ old('birthdate', $userPrefs['birthdate'] ?? '') }}"
                            style="color-scheme: dark;"
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-medium shadow-none ring-0 focus:ring-0 focus:outline-none">
                    </div>
                </div>

                <!-- Gender Selector Buttons (Stitch Interactive Segmented Controller) -->
                @php $currentGender = old('gender', $userPrefs['gender'] ?? ''); @endphp
                <div class="flex flex-col gap-1.5">
                    <label class="font-semibold text-slate-300">
                        {{ __('customer.profile.gender') }}
                    </label>
                    <input type="hidden" name="gender" id="genderInput" value="{{ $currentGender }}">
                    <div class="grid grid-cols-2 gap-2.5 h-10">
                        <button type="button" id="genderMale"
                            class="flex items-center justify-center gap-1.5 rounded-xl text-xs font-bold transition-all shadow-sm cursor-pointer {{ $currentGender === 'male' ? 'bg-[#fea619] text-[#091426]' : 'bg-[#051424] border border-[#1c2d42] text-slate-300 hover:text-white hover:bg-[#162638] font-medium' }}">
                            <span class="material-symbols-outlined text-base">male</span>
                            <span>{{ __('customer.profile.male') }}</span>
                        </button>
                        <button type="button" id="genderFemale"
                            class="flex items-center justify-center gap-1.5 rounded-xl text-xs font-bold transition-all shadow-sm cursor-pointer {{ $currentGender === 'female' ? 'bg-[#fea619] text-[#091426]' : 'bg-[#051424] border border-[#1c2d42] text-slate-300 hover:text-white hover:bg-[#162638] font-medium' }}">
                            <span class="material-symbols-outlined text-base">female</span>
                            <span>{{ __('customer.profile.female') }}</span>
                        </button>
                    </div>
                </div>

                <!-- National ID / Tax Number -->
                <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label class="font-semibold text-slate-300">
                        {{ __('customer.profile.national_id') }}
                    </label>
                    <div class="relative flex items-center bg-[#051424] border border-[#1c2d42] rounded-xl px-3.5 py-2.5 focus-within:border-[#fea619] focus-within:ring-2 focus-within:ring-[#fea619]/20 transition-all">
                        <span class="material-symbols-outlined text-slate-500 text-lg me-2.5 shrink-0">badge</span>
                        <input type="text" name="national_id" value="{{ old('national_id', $userPrefs['national_id'] ?? '') }}" maxlength="14" placeholder="14-digit Egyptian National ID"
                            class="w-full bg-transparent border-0 p-0 text-xs text-white font-mono shadow-none ring-0 focus:ring-0 focus:outline-none placeholder:text-slate-500">
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5">{{ __('customer.profile.national_id_help') }}</span>
                </div>
            </div>

            <!-- Save CTA Row (Stitch Bottom Action Bar) -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[#1c2d42]">
                <span class="text-[11px] text-slate-400">
                    {{ $isAr ? 'آخر تحديث للحساب: ' : 'Last updated: ' }}
                    <strong class="text-slate-300 font-semibold">{{ $user->updated_at ? $user->updated_at->format('d M Y, H:i') : now()->format('d M Y') }}</strong>
                </span>
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="reset" class="w-full sm:w-auto px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors cursor-pointer">
                        {{ $isAr ? 'إلغاء التغييرات' : 'Discard Changes' }}
                    </button>
                    <button type="submit" id="updateProfileBtn"
                        class="w-full sm:w-auto min-w-[160px] h-10 bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold uppercase tracking-wider rounded-lg px-5 shadow-lg active:scale-95 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base font-bold">save</span>
                        <span>{{ __('customer.profile.save_btn') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- ======================================================== -->
    <!-- SECTION 2: Security & Password                           -->
    <!-- ======================================================== -->
    <div id="security" class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-5 sm:p-6 scroll-mt-28 space-y-5 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-[#1c2d42]">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#162638] text-[#fea619] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-lg">lock</span>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white">{{ __('customer.security.title') }}</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ __('customer.security.subtitle') }}</p>
                </div>
            </div>
        </div>

        <form action="{{ route($lp.'customer.settings.security.update') }}" method="POST" class="space-y-5 text-xs">
            @csrf

            <!-- 1-Click OTP Login Option -->
            <div class="p-4 rounded-xl bg-[#051424] border border-[#1c2d42] flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <span class="font-bold text-white block">{{ __('customer.security.otp_login_title') }}</span>
                    <span class="text-[11px] text-slate-400 block">{{ __('customer.security.otp_login_desc') }}</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="otp_login_preferred" value="1" @checked(old('otp_login_preferred', $securityPrefs['otp_login_preferred'] ?? false))
                        class="sr-only peer">
                    <div class="w-11 h-6 bg-[#162638] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#fea619]"></div>
                </label>
            </div>

            <!-- Password Change Inputs -->
            @php
                $hasPassword = ! empty($user->password_hash);
            @endphp
            <div class="space-y-3 pt-1">
                <span class="font-bold text-white block">
                    {{ $hasPassword
                        ? __('Change Password (leave empty to keep current password)')
                        : (app()->getLocale() === 'ar' ? 'تعيين كلمة مرور للحساب (اختياري)' : 'Set Account Password (optional)') }}
                </span>

                <div class="grid grid-cols-1 {{ $hasPassword ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-4">
                    @if ($hasPassword)
                        <!-- Current Password -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1.5">
                                {{ __('customer.security.current_password') }}
                            </label>
                            <input type="password" name="current_password"
                                class="w-full px-3.5 py-2.5 rounded-lg bg-[#051424] border border-[#1c2d42] text-white outline-none focus:border-[#fea619] transition-colors">
                        </div>
                    @endif

                    <!-- New Password -->
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1.5">
                            {{ __('customer.security.new_password') }}
                        </label>
                        <input type="password" name="new_password"
                            class="w-full px-3.5 py-2.5 rounded-lg bg-[#051424] border border-[#1c2d42] text-white outline-none focus:border-[#fea619] transition-colors">
                    </div>

                    <!-- Confirm New Password -->
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1.5">
                            {{ __('customer.security.password_confirm') }}
                        </label>
                        <input type="password" name="new_password_confirmation"
                            class="w-full px-3.5 py-2.5 rounded-lg bg-[#051424] border border-[#1c2d42] text-white outline-none focus:border-[#fea619] transition-colors">
                    </div>
                </div>
                <span class="text-[11px] text-slate-400 block">{{ __('customer.security.password_rules') }}</span>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-[#fea619] hover:bg-[#e69512] text-xs font-bold text-[#091426] transition-colors shadow-sm cursor-pointer">
                    {{ __('customer.security.save_btn') }}
                </button>
            </div>
        </form>
    </div>

    <!-- ======================================================== -->
    <!-- SECTION 3: Danger Zone - Permanent Account Deletion      -->
    <!-- ======================================================== -->
    <div id="delete-account" class="bg-[#0d1c2d] border border-red-500/20 rounded-xl p-5 sm:p-6 scroll-mt-28 space-y-5 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-[#1c2d42]">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-red-500/10 text-red-400 flex items-center justify-center border border-red-500/20 shrink-0">
                    <span class="material-symbols-outlined text-lg">delete_forever</span>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-red-400">{{ __('customer.delete.title') }}</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ __('customer.delete.subtitle') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-medium bg-red-950/40 text-red-400 border border-red-500/20">
                <span class="material-symbols-outlined text-xs">warning</span>
                <span>{{ __('Irreversible Action') }}</span>
            </span>
        </div>

        <!-- Warning and Consequences Card -->
        <div class="p-4 sm:p-5 rounded-xl bg-red-950/20 border border-red-500/20 space-y-3">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-red-400 text-lg shrink-0 mt-0.5">warning</span>
                <div class="space-y-1">
                    <h3 class="text-xs font-bold text-red-300">
                        {{ __('customer.delete.warning_title') }}
                    </h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        {{ __('customer.delete.warning_desc') }}
                    </p>
                </div>
            </div>

            <div class="pt-2 border-t border-red-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <span class="text-[11px] text-slate-400">
                    {{ __('Explicit password verification and phrase confirmation required.') }}
                </span>
                <button type="button" onclick="openDeleteModal()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-xs font-bold text-white transition-colors shrink-0 cursor-pointer shadow-md">
                    <span class="material-symbols-outlined text-base">delete</span>
                    <span>{{ __('customer.delete.delete_btn') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: Explicit Confirmation for Account Deletion         -->
<!-- ======================================================== -->
<div id="delete-modal" class="{{ $errors->has('current_password') || $errors->has('confirmation') ? '' : 'hidden' }} fixed inset-0 z-50 overflow-y-auto bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="relative w-full max-w-lg bg-[#0d1c2d] border border-red-500/30 rounded-xl p-5 sm:p-6 space-y-4 shadow-2xl">
        <!-- Modal Header -->
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#1c2d42]">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-red-500/10 text-red-400 flex items-center justify-center border border-red-500/20 shrink-0">
                    <span class="material-symbols-outlined text-lg">warning</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">{{ __('customer.delete.modal_title') }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">{{ __('customer.delete.modal_desc') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeDeleteModal()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-[#162638] transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <form action="{{ route($lp.'customer.settings.destroy') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            @if (! empty($user->password_hash))
                <!-- Current Password -->
                <div>
                    <label class="block font-semibold text-slate-300 mb-1.5">
                        {{ __('customer.delete.current_password') }} <span class="text-red-400">*</span>
                    </label>
                    <input type="password" name="current_password" required placeholder="{{ __('customer.delete.current_password_placeholder') }}"
                        class="w-full px-3.5 py-2.5 rounded-lg bg-[#051424] border @error('current_password') border-red-500 @else border-[#1c2d42] @enderror text-white outline-none focus:border-red-400 transition-colors">
                    @error('current_password')
                        <span class="text-[11px] text-red-400 mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <!-- Confirmation Keyword -->
            <div>
                <label class="block font-semibold text-slate-300 mb-1.5">
                    {{ __('customer.delete.confirmation_keyword_label') }} <span class="text-red-400">*</span>
                </label>
                <input type="text" name="confirmation" required placeholder="{{ __('customer.delete.confirmation_keyword_placeholder') }}" autocomplete="off"
                    class="w-full px-3.5 py-2.5 rounded-lg bg-[#051424] border @error('confirmation') border-red-500 @else border-[#1c2d42] @enderror text-white font-mono outline-none focus:border-red-400 transition-colors">
                @error('confirmation')
                    <span class="text-[11px] text-red-400 mt-1 block font-medium">{{ $message }}</span>
                @enderror
                <span class="text-[11px] text-slate-400 mt-1 block font-mono">
                    {{ app()->getLocale() === 'ar' ? 'اكتب كلمة (حذف) أو (DELETE) بالضبط لتأكيد الإجراء' : 'Type "DELETE" in all capitals to confirm.' }}
                </span>
            </div>

            <!-- Modal Action Buttons -->
            <div class="pt-3 border-t border-[#1c2d42] flex items-center justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()"
                    class="px-4 py-2 rounded-lg bg-[#162638] hover:bg-[#20364d] text-xs font-semibold text-slate-300 hover:text-white border border-[#1c2d42] transition-colors cursor-pointer">
                    {{ __('customer.delete.cancel') }}
                </button>
                <button type="submit"
                    class="px-5 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-xs font-bold text-white transition-colors cursor-pointer shadow-md">
                    {{ __('customer.delete.confirm_btn') }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Gender toggle segmented controller
        const maleBtn = document.getElementById('genderMale');
        const femaleBtn = document.getElementById('genderFemale');
        const genderInput = document.getElementById('genderInput');

        const activeClass = 'flex items-center justify-center gap-1.5 rounded-lg text-xs font-bold transition-all shadow-sm cursor-pointer bg-[#fea619] text-[#091426]';
        const inactiveClass = 'flex items-center justify-center gap-1.5 rounded-lg text-xs font-bold transition-all shadow-sm cursor-pointer bg-[#051424] border border-[#1c2d42] text-slate-300 hover:text-white hover:bg-[#162638] font-medium';

        if (maleBtn && femaleBtn && genderInput) {
            maleBtn.addEventListener('click', () => {
                genderInput.value = 'male';
                maleBtn.className = activeClass;
                femaleBtn.className = inactiveClass;
            });

            femaleBtn.addEventListener('click', () => {
                genderInput.value = 'female';
                femaleBtn.className = activeClass;
                maleBtn.className = inactiveClass;
            });
        }
    });

    function openDeleteModal() {
        const modal = document.getElementById('delete-modal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeDeleteModal() {
        const modal = document.getElementById('delete-modal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    // Close on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteModal();
        }
    });
</script>
@endsection
