@extends('admin.layouts.app')

@section('title', 'Admin TOTP MFA Setup')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="max-w-lg mx-auto p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
    <h1 class="text-xl font-bold text-white">Administrator TOTP Authenticator Setup</h1>
    <p class="text-[#8B9EB7]">Add this secret key to Google Authenticator, Authy, or 1Password, then enter the generated 6-digit code below.</p>

    @if($errors->any())
        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300">{{ $errors->first() }}</div>
    @endif

    <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-2">
        <div class="text-[#8B9EB7]">Manual Secret Key:</div>
        <div class="font-mono text-sm font-bold text-[#E89725] select-all break-all">{{ $secret }}</div>
        <div class="text-[#8B9EB7] pt-2">Provisioning URI:</div>
        <div class="font-mono text-[11px] text-white select-all break-all">{{ $uri }}</div>
    </div>

    <form method="POST" action="{{ route($lp.'admin.mfa.enable') }}" class="space-y-3">
        @csrf
        <div>
            <label class="block text-[#8B9EB7] mb-1">6-Digit Authenticator Code</label>
            <input type="text" name="code" required maxlength="6" pattern="\d{6}" class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono text-center text-lg tracking-widest">
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Verify & Activate MFA</button>
    </form>
</div>
@endsection
