@props([
    'active' => true,
    'variant' => 'store',
    'spacing' => 'mb-4',
])

@php
    $messages = [];

    if ($active) {
        if (filled(session('error'))) {
            $messages[] = session('error');
        }

        if (isset($errors) && $errors->any()) {
            foreach ($errors->all() as $error) {
                $messages[] = $error;
            }
        }

        $messages = array_values(array_unique($messages));
    }

    $containerClasses = match ($variant) {
        'admin' => "{$spacing} p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-medium",
        default => "{$spacing} p-3.5 rounded-lg bg-error-container/30 border border-error/40 text-error text-xs font-medium",
    };

    $iconClasses = match ($variant) {
        'admin' => 'w-4 h-4 text-rose-400 shrink-0 mt-0.5',
        default => 'w-4 h-4 text-error shrink-0 mt-0.5',
    };
@endphp

@if (count($messages) > 0)
    <div role="alert" {{ $attributes->merge(['class' => $containerClasses]) }}>
        <div class="flex items-start gap-2.5">
            <svg class="{{ $iconClasses }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <div class="flex-1 space-y-1">
                @if (count($messages) === 1)
                    <p class="leading-relaxed">{{ $messages[0] }}</p>
                @else
                    <p class="font-semibold">{{ __('auth.error_summary_heading') }}</p>
                    <ul class="list-disc list-inside space-y-0.5 opacity-95">
                        @foreach ($messages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endif
