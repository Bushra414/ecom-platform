@props([
    'variant' => 'fullscreen', // 'fullscreen' | 'table' | 'overlay' | 'inline'
    'size' => null,           // 'sm' (48px) | 'md' (80px) | 'lg' (120px) | 'fullscreen' (180px) | custom string
    'id' => null,
    'hidden' => null,
    'message' => null,
    'class' => '',
])

@php
    $elementId = $id ?? ($variant === 'fullscreen' ? 'shaabyati-loader' : 'loader-' . \Illuminate\Support\Str::random(8));
    $isInitiallyHidden = $hidden ?? ($variant !== 'fullscreen');

    $svgWidth = match($size) {
        'sm' => '48px',
        'md' => '80px',
        'lg' => '120px',
        'fullscreen' => 'min(34vw, 180px)',
        default => match($variant) {
            'fullscreen' => 'min(34vw, 180px)',
            'table', 'overlay' => '80px',
            'inline' => '48px',
            default => is_numeric($size) ? $size . 'px' : ($size ?? '80px'),
        }
    };

    $containerClasses = match($variant) {
        'fullscreen' => 'fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#0E1B2E]',
        'table', 'overlay' => 'absolute inset-0 z-30 flex flex-col items-center justify-center bg-[#0E1B2E]/85 backdrop-blur-xs rounded-2xl',
        'inline' => 'inline-flex flex-col items-center justify-center p-2',
        default => 'flex flex-col items-center justify-center',
    };
@endphp

<div id="{{ $elementId }}"
     role="status"
     aria-live="polite"
     aria-label="{{ $message ?? 'Loading' }}"
     class="shaabyati-loader-container {{ $containerClasses }} {{ $isInitiallyHidden ? 'is-hidden' : '' }} {{ $class }}"
     style="{{ $isInitiallyHidden ? 'display: none;' : '' }}"
     {{ $attributes }}>
    <svg class="sl-logo" style="width: {{ $svgWidth }}; height: auto; overflow: visible;" viewBox="36 32.71 184 186.58" role="img" aria-label="Shaabyati">
        {{-- Arabic Lettering Base --}}
        <path d="M 179.14,143.7 L 195,135.28 L 195,163.5 Q 195,173.57 188.87,179.25 Q 183.62,184.29 174.98,184.5 L 162.73,184.5 Q 155.29,184.5 150.04,180.78 Q 145.12,184.29 138.01,184.5 L 125.87,184.5 Q 123.24,184.5 120.29,183.96 Q 117.99,194.24 109.35,200.04 Q 101.58,205.29 90.75,205.29 Q 75.66,205.29 67.45,194.68 Q 61,186.47 61,175.32 Q 61,167 64.83,160.55 L 79.92,157.38 Q 75.88,164.6 75.88,172.69 Q 75.88,180.46 79.98,185.22 Q 84.08,189.97 90.75,189.97 Q 105.19,189.97 105.19,176.96 L 105.19,148.84 L 121.05,140.42 L 121.05,162.85 Q 121.05,166.46 122.42,167.82 Q 123.79,169.19 127.29,169.19 L 135.82,169.19 Q 139.32,169.19 140.69,167.82 Q 142.06,166.46 142.06,162.85 L 142.06,146.22 L 158.03,137.9 L 158.03,162.85 Q 158.03,166.46 159.39,167.82 Q 160.76,169.19 164.26,169.19 L 172.9,169.19 Q 176.4,169.19 177.77,167.82 Q 179.14,166.46 179.14,162.85 L 179.14,143.7" fill="#ffffff"/>
        
        {{-- Popping Diacritical Dots (Orange) --}}
        <path class="sl-d" style="--i:0" d="M 150.37,108.48 Q 146.98,108.48 145.01,106.46 Q 143.04,104.43 143.04,101.04 Q 143.04,93.71 150.37,93.71 Q 157.7,93.71 157.7,101.04 Q 157.7,104.43 155.73,106.46 Q 153.76,108.48 150.37,108.48 " fill="#E89725"/>
        <path class="sl-d" style="--i:1" d="M 141.4,126.2 Q 137.68,126.2 135.44,123.9 Q 133.2,121.61 133.2,117.89 Q 133.2,114.28 135.44,112.03 Q 137.68,109.79 141.4,109.79 Q 145.01,109.79 147.2,111.98 Q 149.39,114.17 149.39,117.89 Q 149.39,121.72 147.2,123.96 Q 145.01,126.2 141.4,126.2 " fill="#E89725"/>
        <path class="sl-d" style="--i:2" d="M 151.46,117.89 Q 151.46,114.28 153.71,112.03 Q 155.95,109.79 159.67,109.79 Q 163.28,109.79 165.47,111.98 Q 167.65,114.17 167.65,117.89 Q 167.65,121.72 165.47,123.96 Q 163.28,126.2 159.67,126.2 Q 155.95,126.2 153.71,123.9 Q 151.46,121.61 151.46,117.89" fill="#E89725"/>
        
        {{-- Rolling Awning Stripes (Alternating Orange & Cream) --}}
        <path class="sl-s" style="--i:0" d="M43 63.71L43 46.71H77L77 63.71A17 17 0 0 1 43 63.71Z" fill="#E89725"/>
        <path class="sl-s" style="--i:1" d="M77 63.71L77 46.71H111L111 63.71A17 17 0 0 1 77 63.71Z" fill="#F6EBD6"/>
        <path class="sl-s" style="--i:2" d="M111 63.71L111 46.71H145L145 63.71A17 17 0 0 1 111 63.71Z" fill="#E89725"/>
        <path class="sl-s" style="--i:3" d="M145 63.71L145 46.71H179L179 63.71A17 17 0 0 1 145 63.71Z" fill="#F6EBD6"/>
        <path class="sl-s" style="--i:4" d="M179 63.71L179 46.71H213L213 63.71A17 17 0 0 1 179 63.71Z" fill="#E89725"/>
    </svg>

    @if($message)
        <p class="text-xs font-semibold text-[#F6EBD6] mt-3 tracking-wide animate-pulse">{{ $message }}</p>
    @endif
</div>

@once
<style id="shaabyati-loader-styles">
#shaabyati-loader {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0E1B2E;
    transition: opacity .35s ease, visibility .35s ease;
}
.shaabyati-loader-container {
    transition: opacity .35s ease, visibility .35s ease;
}
.shaabyati-loader-container.is-hidden,
#shaabyati-loader.is-hidden {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}
.shaabyati-loader-container .sl-logo,
#shaabyati-loader .sl-logo {
    width: min(34vw, 180px);
    height: auto;
    overflow: visible;
}
.sl-s,
.shaabyati-loader-container .sl-s,
#shaabyati-loader .sl-s {
    transform-box: fill-box !important;
    transform-origin: 50% 0 !important;
    animation: sl-roll 1.2s ease-in-out infinite !important;
    animation-delay: calc(var(--i) * .1s) !important;
}
.sl-d,
.shaabyati-loader-container .sl-d,
#shaabyati-loader .sl-d {
    transform-box: fill-box !important;
    transform-origin: 50% 50% !important;
    animation: sl-pop 1.2s ease-in-out infinite !important;
    animation-delay: calc(var(--i) * .15s) !important;
}
@keyframes sl-roll {
    0%, 100% { transform: scaleY(1); }
    40% { transform: scaleY(.55); }
    70% { transform: scaleY(1.08); }
}
@keyframes sl-pop {
    0%, 100% { transform: scale(1); opacity: 1; }
    40% { transform: scale(.4); opacity: .45; }
}
@media (prefers-reduced-motion: reduce) {
    .sl-s,
    .sl-d,
    .shaabyati-loader-container .sl-s,
    .shaabyati-loader-container .sl-d,
    #shaabyati-loader .sl-s,
    #shaabyati-loader .sl-d {
        animation: none !important;
    }
}
</style>
<noscript>
<style>
#shaabyati-loader,
.shaabyati-loader-container { display: none !important; }
</style>
</noscript>
@endonce
