@props([
    'pagination'
])

@php
    $currentPage = $pagination['current_page'] ?? 1;
    $lastPage = $pagination['last_page'] ?? 1;
@endphp

@if ($lastPage > 1)
    <nav aria-label="{{ __('Page navigation') }}" class="flex items-center justify-center gap-1.5 py-space-xl">
        <!-- Previous Page Link -->
        @if ($currentPage > 1)
            <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage - 1]) }}"
               class="flex items-center justify-center px-3 py-2 text-xs font-bold rounded-lg bg-surface-container-low hover:bg-primary hover:text-on-primary text-on-surface transition-colors shadow-sm gap-1">
                <span class="material-symbols-outlined text-sm rtl-flip">arrow_back</span>
                <span>{{ __('Previous') }}</span>
            </a>
        @else
            <span class="flex items-center justify-center px-3 py-2 text-xs font-bold rounded-lg bg-surface-container/50 text-outline cursor-not-allowed gap-1">
                <span class="material-symbols-outlined text-sm rtl-flip">arrow_back</span>
                <span>{{ __('Previous') }}</span>
            </span>
        @endif

        <!-- Page Numbers -->
        @for ($i = 1; $i <= $lastPage; $i++)
            @if ($i === $currentPage)
                <span class="w-8 h-8 flex items-center justify-center text-xs font-extrabold rounded-lg bg-primary text-on-primary shadow-sm" aria-current="page">
                    {{ $i }}
                </span>
            @else
                <a href="{{ request()->fullUrlWithQuery(['page' => $i]) }}"
                   class="w-8 h-8 flex items-center justify-center text-xs font-bold rounded-lg bg-surface-container-low hover:bg-surface-container-high text-on-surface transition-colors">
                    {{ $i }}
                </a>
            @endif
        @endfor

        <!-- Next Page Link -->
        @if ($currentPage < $lastPage)
            <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage + 1]) }}"
               class="flex items-center justify-center px-3 py-2 text-xs font-bold rounded-lg bg-surface-container-low hover:bg-primary hover:text-on-primary text-on-surface transition-colors shadow-sm gap-1">
                <span>{{ __('Next') }}</span>
                <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
            </a>
        @else
            <span class="flex items-center justify-center px-3 py-2 text-xs font-bold rounded-lg bg-surface-container/50 text-outline cursor-not-allowed gap-1">
                <span>{{ __('Next') }}</span>
                <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
            </span>
        @endif
    </nav>
@endif
