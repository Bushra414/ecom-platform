/**
 * Shopping Streets Marketplace — Client Interactivity
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Password Visibility Toggle
    document.querySelectorAll('.input-toggle-btn').forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            // Swap icon
            const eyeIcon = button.querySelector('.icon-eye');
            const eyeOffIcon = button.querySelector('.icon-eye-off');
            if (eyeIcon && eyeOffIcon) {
                if (isPassword) {
                    eyeIcon.style.display = 'none';
                    eyeOffIcon.style.display = 'block';
                } else {
                    eyeIcon.style.display = 'block';
                    eyeOffIcon.style.display = 'none';
                }
            }
        });
    });

    // 2. Clickable Demo Credentials Helper
    document.querySelectorAll('.demo-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            const identifier = pill.getAttribute('data-identifier');
            const password = pill.getAttribute('data-password');

            const identifierInput = document.getElementById('identifier');
            const passwordInput = document.getElementById('password');

            if (identifierInput && identifier) {
                identifierInput.value = identifier;
            }
            if (passwordInput && password) {
                passwordInput.value = password;
            }
        });
    });

    // 3. Form Submit State (prevents double submits)
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', (e) => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.hasAttribute('data-no-disable')) {
                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.7';
                submitBtn.style.cursor = 'wait';
                const processingText = submitBtn.getAttribute('data-processing-text')
                    || (document.documentElement.lang === 'ar' ? 'جاري المعالجة...' : 'Processing...');
                submitBtn.innerHTML = `
                    <svg class="spin-icon" style="animation: spin 1s linear infinite; display: inline-block; width: 1.25rem; height: 1.25rem; margin-inline-end: 0.5rem;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>${processingText}</span>
                `;
            }
        });
    });

    // 4. Auto-dismiss alerts after 5s
    document.querySelectorAll('.alert-auto-dismiss').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });

    // 5. S Ribbon Page Loader
    (function initSRibbonLoader() {
        const loader = document.getElementById('s-ribbon-loader');
        if (!loader) return;

        const TOTAL_MS = 3100;
        const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
        const prefersReduced = mediaQuery ? mediaQuery.matches : false;

        const S_LENGTH = 3001;
        const UPPER_ORANGE_LENGTH = 475;
        const LOWER_ORANGE_LENGTH = 220;
        const NAVY_1_LENGTH = 615;
        const NAVY_2_LENGTH = 890;
        const NAVY_3_LENGTH = 755;

        const outlinePaths = loader.querySelectorAll('.s-outline-path');
        const upperOrangePath = loader.querySelector('.s-mask-upper-orange');
        const lowerOrangePath = loader.querySelector('.s-mask-lower-orange');
        const orangeFullRect = loader.querySelector('.s-mask-orange-full');
        const orangeImage = loader.querySelector('.s-loader-orange-img');

        const navy1Path = loader.querySelector('.s-mask-navy-1');
        const navy2Path = loader.querySelector('.s-mask-navy-2');
        const navy3Path = loader.querySelector('.s-mask-navy-3');
        const navyFullRect = loader.querySelector('.s-mask-navy-full');
        const navyImage = loader.querySelector('.s-loader-navy-img');

        const finalImage = loader.querySelector('.s-loader-final');
        const sparkGroup = loader.querySelector('.s-loader-spark');
        const sheenRect = loader.querySelector('.s-loader-sheen-rect');
        const logoContainer = loader.querySelector('.s-loader-logo');

        const easeInOut = (t) => t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
        const snappy = (t) => {
            const clamped = Math.max(0, Math.min(1, t));
            return 1 - Math.pow(1 - clamped, 2.4);
        };

        function finish() {
            if (loader.classList.contains('is-fading') || loader.classList.contains('is-hidden')) return;
            loader.classList.add('is-fading');
            setTimeout(() => {
                loader.classList.add('is-hidden');
            }, 460);
        }

        if (prefersReduced) {
            if (orangeImage) orangeImage.style.opacity = '1';
            if (navyImage) navyImage.style.opacity = '1';
            if (finalImage) finalImage.style.opacity = '1';
            if (orangeFullRect) orangeFullRect.style.display = 'block';
            if (navyFullRect) navyFullRect.style.display = 'block';
            outlinePaths.forEach(p => p.setAttribute('stroke-dashoffset', '0'));
            setTimeout(finish, 600);
            return;
        }

        let startTime = null;

        function tick(now) {
            if (!startTime) startTime = now;
            const elapsed = now - startTime;
            const p = Math.max(0, Math.min(1, elapsed / TOTAL_MS));

            // 1. Outline (p: 0.00 to 0.34)
            const outlineRaw = p <= 0 ? 0 : p >= 0.34 ? 1 : p / 0.34;
            const easedOutline = easeInOut(outlineRaw);
            const dashOffset = S_LENGTH * (1 - easedOutline);
            outlinePaths.forEach(el => el.setAttribute('stroke-dashoffset', dashOffset));

            // Lead Spark (p: 0.00 to 0.06)
            if (sparkGroup) {
                if (p < 0.06) {
                    sparkGroup.style.display = 'block';
                    const startSparkScale = p < 0.03 ? 0.3 + (p / 0.03) * 0.9 : 1.2 - ((p - 0.03) / 0.03) * 0.3;
                    sparkGroup.setAttribute('transform', `translate(802.745, 241.5) scale(${startSparkScale}) translate(-802.745, -241.5)`);
                } else {
                    sparkGroup.style.display = 'none';
                }
            }

            // 2. Orange Fill (p: 0.32 to 0.54)
            if (orangeImage) {
                orangeImage.style.opacity = p >= 0.32 ? '1' : '0';
            }
            if (p >= 0.32) {
                const uORaw = p >= 0.48 ? 1 : (p - 0.32) / 0.16;
                const lORaw = p <= 0.40 ? 0 : p >= 0.54 ? 1 : (p - 0.40) / 0.14;
                if (upperOrangePath) upperOrangePath.setAttribute('stroke-dashoffset', UPPER_ORANGE_LENGTH * (1 - snappy(uORaw)));
                if (lowerOrangePath) lowerOrangePath.setAttribute('stroke-dashoffset', LOWER_ORANGE_LENGTH * (1 - snappy(lORaw)));
                if (orangeFullRect) orangeFullRect.style.display = p >= 0.54 ? 'block' : 'none';
            }

            // 3. Navy Ribbon Fill (p: 0.52 to 0.84)
            if (navyImage) {
                navyImage.style.opacity = p >= 0.52 ? '1' : '0';
            }
            if (p >= 0.52) {
                const n1Raw = p >= 0.66 ? 1 : (p - 0.52) / 0.14;
                const n2Raw = p <= 0.58 ? 0 : p >= 0.76 ? 1 : (p - 0.58) / 0.18;
                const n3Raw = p <= 0.68 ? 0 : p >= 0.84 ? 1 : (p - 0.68) / 0.16;
                if (navy1Path) navy1Path.setAttribute('stroke-dashoffset', NAVY_1_LENGTH * (1 - snappy(n1Raw)));
                if (navy2Path) navy2Path.setAttribute('stroke-dashoffset', NAVY_2_LENGTH * (1 - snappy(n2Raw)));
                if (navy3Path) navy3Path.setAttribute('stroke-dashoffset', NAVY_3_LENGTH * (1 - snappy(n3Raw)));
                if (navyFullRect) navyFullRect.style.display = p >= 0.84 ? 'block' : 'none';
            }

            // 4. Final Transparent Emblem (p >= 0.84)
            if (finalImage) {
                if (p >= 0.88) {
                    finalImage.style.opacity = '1';
                } else if (p >= 0.84) {
                    finalImage.style.opacity = String((p - 0.84) / 0.04);
                } else {
                    finalImage.style.opacity = '0';
                }
            }

            // 5. Specular Sheen (p: 0.84 to 0.96)
            if (sheenRect) {
                if (p >= 0.84 && p <= 0.96) {
                    const highlightProg = (p - 0.84) / 0.12;
                    const highlightX = -280 + highlightProg * 1480;
                    const highlightOpacity = Math.sin(highlightProg * Math.PI) * 0.48;
                    sheenRect.setAttribute('x', highlightX);
                    sheenRect.setAttribute('transform', `rotate(28, ${highlightX + 90}, 512)`);
                    sheenRect.setAttribute('opacity', highlightOpacity);
                } else {
                    sheenRect.setAttribute('opacity', '0');
                }
            }

            // 6. Scale settle (p: 0.92 to 1.00)
            if (logoContainer) {
                if (p >= 0.92) {
                    const settleProg = (p - 0.92) / 0.08;
                    const currentScale = 1 + (1 - settleProg) * 0.015;
                    logoContainer.style.transform = `scale(${currentScale})`;
                } else {
                    logoContainer.style.transform = 'scale(1.015)';
                }
            }

            if (elapsed < TOTAL_MS) {
                requestAnimationFrame(tick);
            } else {
                if (logoContainer) logoContainer.style.transform = 'scale(1)';
                setTimeout(finish, 180);
            }
        }

        // Safety fallback timeout after 6s
        setTimeout(finish, 6000);

        requestAnimationFrame(tick);
    })();
});
