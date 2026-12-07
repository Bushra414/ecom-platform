@extends('admin.layouts.app')

@section('title', 'Admin MFA Verification')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="max-w-md mx-auto p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
    <h1 class="text-xl font-bold text-white">Two-Factor Authentication Required</h1>
    <p class="text-[#8B9EB7]">Enter the 6-digit code from your authenticator app or one of your recovery codes.</p>

    @if($errors->any())
        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route($lp.'admin.mfa.verify') }}" class="space-y-3">
        @csrf
        <input type="text" name="code" required autofocus placeholder="123456 or XXXX-XXXX" class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono text-center text-base">
        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Verify & Continue</button>
    </form>
</div>
@endsection
