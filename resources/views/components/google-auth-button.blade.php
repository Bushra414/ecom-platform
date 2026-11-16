@props([
    'href',
    'label',
    'divider' => true,
])

@if ($divider)
    <div class="relative flex items-center my-3.5">
        <div class="grow border-t border-surface-container-highest/50"></div>
        <span class="shrink mx-3 text-[11px] font-medium text-outline">{{ __('auth.or_divider') }}</span>
        <div class="grow border-t border-surface-container-highest/50"></div>
    </div>
@endif

<a href="{{ $href }}"
   {{ $attributes->merge([
       'class' => 'w-full py-2.5 px-5 rounded-lg bg-[#071321] hover:bg-surface-container-high border border-surface-container-highest/80 hover:border-outline/60 text-on-surface font-label-md text-xs sm:text-sm font-semibold transition-all duration-200 flex items-center justify-center gap-2.5 cursor-pointer active:scale-[0.98] shadow-sm',
   ]) }}>
    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12z"/>
        <path fill="#34A853" d="M3.6 7.4l3.2 2.4C7.7 7.8 9.7 6.3 12 6.3c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.4 4.9z"/>
        <path fill="#FBBC05" d="M12 21.5c2.5 0 4.7-.8 6.3-2.3l-2.9-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.5 3.1 4.7 5.3 8.8 5.3z"/>
        <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.3l2.9 2.4c1.7-1.6 2.9-4 2.9-8z"/>
    </svg>
    <span>{{ $label }}</span>
</a>

