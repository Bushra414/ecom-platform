/**
 * Shaabyati Platform Animated Loader Controller
 * Handles animated SVG awning/dots and full-page / table / inline loading states.
 */
(function () {
    'use strict';

    // 1. Ensure animation & hidden CSS rules exist even if loaded dynamically
    var styleId = 'shaabyati-loader-styles';
    if (!document.getElementById(styleId)) {
        var styleEl = document.createElement('style');
        styleEl.id = styleId;
        styleEl.textContent = [
            '#shaabyati-loader {',
            '    position: fixed;',
            '    inset: 0;',
            '    z-index: 9999;',
            '    display: flex;',
            '    align-items: center;',
            '    justify-content: center;',
            '    background: #0E1B2E;',
            '    transition: opacity .35s ease, visibility .35s ease;',
            '}',
            '.shaabyati-loader-container {',
            '    transition: opacity .35s ease, visibility .35s ease;',
            '}',
            '.shaabyati-loader-container.is-hidden,',
            '#shaabyati-loader.is-hidden {',
            '    opacity: 0 !important;',
            '    visibility: hidden !important;',
            '    pointer-events: none !important;',
            '}',
            '.shaabyati-loader-container .sl-logo,',
            '#shaabyati-loader .sl-logo {',
            '    width: min(34vw, 180px);',
            '    height: auto;',
            '    overflow: visible;',
            '}',
            '.sl-s,',
            '.shaabyati-loader-container .sl-s,',
            '#shaabyati-loader .sl-s {',
            '    transform-box: fill-box !important;',
            '    transform-origin: 50% 0 !important;',
            '    animation: sl-roll 1.2s ease-in-out infinite !important;',
            '    animation-delay: calc(var(--i) * .1s) !important;',
            '}',
            '.sl-d,',
            '.shaabyati-loader-container .sl-d,',
            '#shaabyati-loader .sl-d {',
            '    transform-box: fill-box !important;',
            '    transform-origin: 50% 50% !important;',
            '    animation: sl-pop 1.2s ease-in-out infinite !important;',
            '    animation-delay: calc(var(--i) * .15s) !important;',
            '}',
            '@keyframes sl-roll {',
            '    0%, 100% { transform: scaleY(1); }',
            '    40% { transform: scaleY(.55); }',
            '    70% { transform: scaleY(1.08); }',
            '}',
            '@keyframes sl-pop {',
            '    0%, 100% { transform: scale(1); opacity: 1; }',
            '    40% { transform: scale(.4); opacity: .45; }',
            '}',
            '@media (prefers-reduced-motion: reduce) {',
            '    .sl-s, .sl-d,',
            '    .shaabyati-loader-container .sl-s,',
            '    .shaabyati-loader-container .sl-d,',
            '    #shaabyati-loader .sl-s,',
            '    #shaabyati-loader .sl-d {',
            '        animation: none !important;',
            '    }',
            '}'
        ].join('\n');
        if (document.head) {
            document.head.appendChild(styleEl);
        } else {
            document.addEventListener('DOMContentLoaded', function () {
                if (!document.getElementById(styleId) && document.head) {
                    document.head.appendChild(styleEl);
                }
            });
        }
    }

    // 2. Global Controller API
    window.ShaabyatiLoader = {
        show: function (targetId) {
            var el = targetId ? document.getElementById(targetId) : document.getElementById('shaabyati-loader');
            if (el) {
                el.style.display = 'flex';
                el.classList.remove('is-hidden');
                // Force reflow to ensure CSS transition triggers cleanly
                void el.offsetWidth;
                el.style.opacity = '1';
                el.style.visibility = 'visible';
                el.style.pointerEvents = 'auto';
            }
        },
        hide: function (targetId) {
            var el = targetId ? document.getElementById(targetId) : document.getElementById('shaabyati-loader');
            if (el) {
                el.classList.add('is-hidden');
                el.style.opacity = '0';
                el.style.pointerEvents = 'none';
                setTimeout(function () {
                    if (el.classList.contains('is-hidden')) {
                        el.style.visibility = 'hidden';
                        el.style.display = 'none';
                    }
                }, 350);
            }
        },
        toggle: function (targetId, shouldShow) {
            if (shouldShow) {
                this.show(targetId);
            } else {
                this.hide(targetId);
            }
        }
    };

    // 3. Reliable Window Loader auto-dismiss
    function initWindowLoader() {
        var loader = document.getElementById('shaabyati-loader');
        if (!loader) return;

        function hidePageLoader() {
            window.ShaabyatiLoader.hide('shaabyati-loader');
        }

        // Fast dismiss if page is already ready
        if (document.readyState === 'complete') {
            setTimeout(hidePageLoader, 50);
        } else if (document.readyState === 'interactive') {
            setTimeout(hidePageLoader, 150);
        }

        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(hidePageLoader, 150);
        });

        window.addEventListener('load', function () {
            setTimeout(hidePageLoader, 50);
        });

        window.addEventListener('pageshow', function (event) {
            hidePageLoader();
        });

        // Fail-safe timeout: never let the loader block the screen longer than 850ms
        setTimeout(hidePageLoader, 850);
    }

    // 4. Form hooks for async & standard submits
    function initFormHooks() {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (form && form.getAttribute('data-no-loader') !== 'true') {
                var targetLoaderId = form.getAttribute('data-loader-id');
                if (targetLoaderId) {
                    window.ShaabyatiLoader.show(targetLoaderId);
                } else if (form.getAttribute('data-loading') === 'true' || form.id === 'decision-form' || form.id === 'login-form') {
                    window.ShaabyatiLoader.show();
                }
            }
        }, true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initWindowLoader();
            initFormHooks();
        });
    } else {
        initWindowLoader();
        initFormHooks();
    }
})();
