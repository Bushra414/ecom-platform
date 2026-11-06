@extends('customer.layouts.app')

@section('customer_title', __('customer.nav.settings'))

@section('customer_content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $userPrefs = $preferences ?? [];
    $securityPrefs = $userPrefs['security'] ?? [];
@endphp

<div class="space-y-8">
    <!-- Top Settings Banner -->
    <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">
                    {{ __('customer.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-[#E89725] font-semibold">{{ __('customer.nav.settings') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <svg class="w-7 h-7 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>{{ __('customer.nav.settings') }}</span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1 max-w-2xl">
                {{ __('customer.profile.subtitle') }}
            </p>
        </div>

        <!-- Quick Anchor Navigation Pills -->
        <div class="flex items-center gap-2 flex-wrap">
            <a href="#profile" class="px-3.5 py-1.5 rounded-xl bg-[#0a1424] hover:bg-[#182a45] text-xs font-semibold text-[#8B9EB7] hover:text-white border border-[#1e3557] transition-colors">
                {{ __('customer.settings_tabs.profile') }}
            </a>
            <a href="#security" class="px-3.5 py-1.5 rounded-xl bg-[#0a1424] hover:bg-[#182a45] text-xs font-semibold text-[#8B9EB7] hover:text-white border border-[#1e3557] transition-colors">
                {{ __('customer.settings_tabs.security') }}
            </a>
            <a href="#delete-account" class="px-3.5 py-1.5 rounded-xl bg-[#0a1424] hover:bg-red-500/10 text-xs font-semibold text-red-400 hover:text-red-300 border border-red-500/30 transition-colors">
                {{ __('customer.settings_tabs.delete_account') }}
            </a>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- SECTION 1: Personal Profile & Verification -->
    <!-- ========================================== -->
    <div id="profile" class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md scroll-mt-28 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-[#1e3557]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#182a45] text-[#E89725] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">{{ __('customer.profile.title') }}</h2>
                    <p class="text-xs text-[#8B9EB7]">{{ __('customer.profile.subtitle') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-mono font-medium bg-[#102d24] text-[#34d399] border border-[#1b4d3e]">
                ✓ {{ __('customer.verified_account') }}
            </span>
        </div>

        <form action="{{ route($lp.'customer.settings.profile.update') }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-semibold text-white mb-1.5">
                        {{ __('customer.profile.full_name') }} <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                </div>

                <!-- Egyptian Phone -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-white">
                            {{ __('customer.profile.phone') }} <span class="text-red-400">*</span>
                        </label>
                        <span class="text-[10px] text-[#34d399] font-mono font-semibold">
                            ✓ {{ __('customer.profile.phone_verified') }}
                        </span>
                    </div>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required placeholder="+20 1X XXXX XXXX"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725] transition-colors">
                    <span class="text-[11px] text-[#5D7290] mt-1 block">{{ __('customer.profile.phone_help') }}</span>
                </div>

                <!-- Email -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-white">
                            {{ __('customer.profile.email') }} <span class="text-red-400">*</span>
                        </label>
                        <span class="text-[10px] text-[#34d399] font-mono font-semibold">
                            ✓ {{ __('customer.profile.email_verified') }}
                        </span>
                    </div>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725] transition-colors">
                </div>

                <!-- National ID / Tax Number -->
                <div>
                    <label class="block text-xs font-semibold text-white mb-1.5">
                        {{ __('customer.profile.national_id') }}
                    </label>
                    <input type="text" name="national_id" value="{{ old('national_id', $userPrefs['national_id'] ?? '') }}" maxlength="14" placeholder="14-digit Egyptian National ID"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725] transition-colors">
                    <span class="text-[11px] text-[#5D7290] mt-1 block">{{ __('customer.profile.national_id_help') }}</span>
                </div>

                <!-- Gender -->
                <div>
                    <label class="block text-xs font-semibold text-white mb-1.5">
                        {{ __('customer.profile.gender') }}
                    </label>
                    <select name="gender" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                        <option value="">{{ __('customer.profile.gender_optional') }}</option>
                        <option value="male" @selected(old('gender', $userPrefs['gender'] ?? '') === 'male')>{{ __('customer.profile.male') }}</option>
                        <option value="female" @selected(old('gender', $userPrefs['gender'] ?? '') === 'female')>{{ __('customer.profile.female') }}</option>
                    </select>
                </div>

                <!-- Date of Birth -->
                <div>
                    <label class="block text-xs font-semibold text-white mb-1.5">
                        {{ __('customer.profile.birthdate') }}
                    </label>
                    <input type="date" name="birthdate" value="{{ old('birthdate', $userPrefs['birthdate'] ?? '') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-xs font-bold text-[#0E1B2E] transition-colors shadow-sm">
                    {{ __('customer.profile.save_btn') }}
                </button>
            </div>
        </form>
    </div>

    <!-- ======================================================== -->
    <!-- SECTION 2: Security & Password                           -->
    <!-- ======================================================== -->
    <div id="security" class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md scroll-mt-28 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-[#1e3557]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#182a45] text-[#E89725] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">{{ __('customer.security.title') }}</h2>
                    <p class="text-xs text-[#8B9EB7]">{{ __('customer.security.subtitle') }}</p>
                </div>
            </div>
        </div>

        <form action="{{ route($lp.'customer.settings.security.update') }}" method="POST" class="space-y-6">
            @csrf

            <!-- 1-Click OTP Login Option -->
            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-white block">{{ __('customer.security.otp_login_title') }}</span>
                    <span class="text-[11px] text-[#8B9EB7] block">{{ __('customer.security.otp_login_desc') }}</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="otp_login_preferred" value="1" @checked(old('otp_login_preferred', $securityPrefs['otp_login_preferred'] ?? false))
                        class="sr-only peer">
                    <div class="w-11 h-6 bg-[#182a45] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#E89725]"></div>
                </label>
            </div>

            <!-- Password Change Inputs -->
            <div class="space-y-4 pt-2">
                <span class="text-xs font-bold text-white block">
                    {{ __('Change Password (leave empty to keep current password)') }}
                </span>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Current Password -->
                    <div>
                        <label class="block text-xs font-medium text-[#8B9EB7] mb-1.5">
                            {{ __('customer.security.current_password') }}
                        </label>
                        <input type="password" name="current_password"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                    </div>

                    <!-- New Password -->
                    <div>
                        <label class="block text-xs font-medium text-[#8B9EB7] mb-1.5">
                            {{ __('customer.security.new_password') }}
                        </label>
                        <input type="password" name="new_password"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                    </div>

                    <!-- Confirm New Password -->
                    <div>
                        <label class="block text-xs font-medium text-[#8B9EB7] mb-1.5">
                            {{ __('customer.security.password_confirm') }}
                        </label>
                        <input type="password" name="new_password_confirmation"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725] transition-colors">
                    </div>
                </div>
                <span class="text-[11px] text-[#5D7290] block">{{ __('customer.security.password_rules') }}</span>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-xs font-bold text-[#0E1B2E] transition-colors shadow-sm">
                    {{ __('customer.security.save_btn') }}
                </button>
            </div>
        </form>
    </div>

    <!-- ======================================================== -->
    <!-- SECTION 3: Danger Zone - Permanent Account Deletion      -->
    <!-- ======================================================== -->
    <div id="delete-account" class="bg-[#132238] rounded-2xl border border-red-500/30 p-6 shadow-md scroll-mt-28 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-[#1e3557]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-500/10 text-red-400 flex items-center justify-center border border-red-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-red-400">{{ __('customer.delete.title') }}</h2>
                    <p class="text-xs text-[#8B9EB7]">{{ __('customer.delete.subtitle') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-mono font-medium bg-red-950/40 text-red-400 border border-red-500/30">
                ⚠ {{ __('Irreversible Action') }}
            </span>
        </div>

        <!-- Warning and Consequences Card -->
        <div class="p-5 rounded-2xl bg-red-950/20 border border-red-500/30 space-y-3">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div class="space-y-1.5">
                    <h3 class="text-xs font-bold text-red-300">
                        {{ __('customer.delete.warning_title') }}
                    </h3>
                    <p class="text-xs text-[#8B9EB7] leading-relaxed">
                        {{ __('customer.delete.warning_desc') }}
                    </p>
                </div>
            </div>

            <div class="pt-2 border-t border-red-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <span class="text-[11px] text-[#8B9EB7]">
                    {{ __('Explicit password verification and phrase confirmation required.') }}
                </span>
                <button type="button" onclick="openDeleteModal()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-xs font-bold text-white shadow-lg shadow-red-950/50 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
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
    <div class="relative w-full max-w-lg bg-[#132238] border border-red-500/40 rounded-2xl p-6 shadow-2xl space-y-5 animate-in fade-in duration-200">
        <!-- Modal Header -->
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#1e3557]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-500/10 text-red-400 flex items-center justify-center border border-red-500/30 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">{{ __('customer.delete.modal_title') }}</h3>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">{{ __('customer.delete.modal_desc') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeDeleteModal()" class="text-[#8B9EB7] hover:text-white p-1 rounded-lg hover:bg-[#182a45]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form action="{{ route($lp.'customer.settings.destroy') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Current Password -->
            <div>
                <label class="block text-xs font-semibold text-white mb-1.5">
                    {{ __('customer.delete.current_password') }} <span class="text-red-400">*</span>
                </label>
                <input type="password" name="current_password" required placeholder="{{ __('customer.delete.current_password_placeholder') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border @error('current_password') border-red-500 @else border-[#1e3557] @enderror text-white text-xs outline-none focus:border-red-400 transition-colors">
                @error('current_password')
                    <span class="text-[11px] text-red-400 mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <!-- Confirmation Keyword -->
            <div>
                <label class="block text-xs font-semibold text-white mb-1.5">
                    {{ __('customer.delete.confirmation_keyword_label') }} <span class="text-red-400">*</span>
                </label>
                <input type="text" name="confirmation" required placeholder="{{ __('customer.delete.confirmation_keyword_placeholder') }}" autocomplete="off"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border @error('confirmation') border-red-500 @else border-[#1e3557] @enderror text-white text-xs font-mono outline-none focus:border-red-400 transition-colors">
                @error('confirmation')
                    <span class="text-[11px] text-red-400 mt-1 block font-medium">{{ $message }}</span>
                @enderror
                <span class="text-[10px] text-[#5D7290] mt-1 block font-mono">
                    {{ app()->getLocale() === 'ar' ? 'اكتب كلمة (حذف) أو (DELETE) بالضبط لتأكيد الإجراء' : 'Type "DELETE" in all capitals to confirm.' }}
                </span>
            </div>

            <!-- Modal Action Buttons -->
            <div class="pt-3 border-t border-[#1e3557] flex items-center justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()"
                    class="px-4 py-2.5 rounded-xl bg-[#182a45] hover:bg-[#203658] text-xs font-medium text-[#8B9EB7] hover:text-white border border-[#1e3557] transition-colors">
                    {{ __('customer.delete.cancel') }}
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-xs font-bold text-white shadow-md shadow-red-950/40 transition-colors">
                    {{ __('customer.delete.confirm_btn') }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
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
