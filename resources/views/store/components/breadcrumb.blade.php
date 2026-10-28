@props([
    'items' => [] // array of ['label' => '...', 'url' => '...']
])

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center text-body-sm text-on-surface-variant py-space-sm overflow-x-auto scrollbar-none">
    <ol class="inline-flex items-center gap-space-xs whitespace-nowrap">
        <!-- Home Link -->
        <li class="inline-flex items-center">
            <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center gap-1 hover:text-primary transition-colors text-on-surface-variant font-medium">
                <span class="material-symbols-outlined text-base">home</span>
                <span>{{ __('Home') }}</span>
            </a>
        </li>

        @foreach ($items as $item)
            <li class="inline-flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-xs text-outline rtl-flip">chevron_right</span>
                @if (!empty($item['url']) && !$loop->last)
                    <a href="{{ $item['url'] }}" class="hover:text-primary transition-colors text-on-surface-variant font-medium">
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="text-on-surface font-bold" aria-current="page">
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
