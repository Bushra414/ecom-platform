/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import React, { useEffect, useRef, useState, useCallback } from 'react';
import { SRibbonLogo } from './SRibbonLogo';

export type LoaderPhase = 1 | 2 | 3 | 4 | 'complete';

export interface SRibbonLoaderProps {
  /**
   * If true, signals the underlying application or data is ready.
   * The loader will wait for both the 3.1s drawing animation to complete AND isAppReady to be true
   * before fading out over 350-450ms. Defaults to true.
   */
  isAppReady?: boolean;
  /**
   * Callback fired whenever the loader transitions between phases:
   * 1 (0-0.3s), 2 (0.3-2.2s), 3 (1.2-2.6s), 4 (2.6-3.1s), 'complete' (3.1s+)
   */
  onPhaseChange?: (phase: LoaderPhase) => void;
  /**
   * Callback fired when the animation sequence has completed.
   */
  onAnimationFinished?: () => void;
  /**
   * Callback fired after the overlay has fully faded out and is unmounted.
   */
  onDismissed?: () => void;
  /**
   * Speed multiplier: 1 = normal (3.1s), 0.5 = 2x slower, 0.25 = 4x slower.
   */
  speed?: number;
  /**
   * Whether to force reduced motion (skips drawing animation and displays complete logo).
   */
  forceReducedMotion?: boolean;
  /**
   * Visual guides / debugging mode
   */
  showGuides?: boolean;
  /**
   * Size of logo in pixels
   */
  logoSize?: number;
  /**
   * Whether to render as fullscreen overlay (`fixed inset-0 z-50`) or contained inline (`relative`).
   */
  fullscreen?: boolean;
  /**
   * Auto-dismiss after completion and fade-out
   */
  autoDismiss?: boolean;
  /**
   * Manual scrubber progress override (0 to 1). If defined, pauses automatic time-based playback.
   */
  scrubberProgress?: number | null;
  /**
   * Maximum duration in ms to hold the loader before force-completing (safeguard)
   */
  timeoutMs?: number;
}

export const SRibbonLoader: React.FC<SRibbonLoaderProps> = ({
  isAppReady = true,
  onPhaseChange,
  onAnimationFinished,
  onDismissed,
  speed = 1.0,
  forceReducedMotion = false,
  showGuides = false,
  logoSize = 280,
  fullscreen = true,
  autoDismiss = true,
  scrubberProgress = null,
  timeoutMs = 7000,
}) => {
  // Detect OS prefers-reduced-motion
  const [prefersReducedMotion, setPrefersReducedMotion] = useState(false);

  useEffect(() => {
    if (typeof window !== 'undefined' && window.matchMedia) {
      const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
      setPrefersReducedMotion(mediaQuery.matches);

      const handler = (e: MediaQueryListEvent) => setPrefersReducedMotion(e.matches);
      mediaQuery.addEventListener('change', handler);
      return () => mediaQuery.removeEventListener('change', handler);
    }
  }, []);

  const effectiveReducedMotion = forceReducedMotion || prefersReducedMotion;

  // Animation timeline state
  const TOTAL_DURATION_MS = 3100; // 3.1s total duration
  const [elapsedMs, setElapsedMs] = useState(effectiveReducedMotion ? TOTAL_DURATION_MS : 0);
  const [currentPhase, setCurrentPhase] = useState<LoaderPhase>(effectiveReducedMotion ? 'complete' : 1);
  const [isAnimationDone, setIsAnimationDone] = useState(effectiveReducedMotion);
  const [isFadingOut, setIsFadingOut] = useState(false);
  const [isUnmounted, setIsUnmounted] = useState(false);

  const startTimeRef = useRef<number | null>(null);
  const rafIdRef = useRef<number | null>(null);
  const timeoutIdRef = useRef<number | null>(null);
  const currentPhaseRef = useRef<LoaderPhase>(currentPhase);
  currentPhaseRef.current = currentPhase;

  // Compute progress [0, 1]
  const computedProgress =
    scrubberProgress !== null && scrubberProgress !== undefined
      ? scrubberProgress
      : effectiveReducedMotion
      ? 1
      : Math.min(1, elapsedMs / TOTAL_DURATION_MS);

  // Update phase according to timing specifications:
  // Phase 1 (0–0.3s => elapsedMs < 300)
  // Phase 2 (0.3–2.2s => 300 <= elapsedMs < 2200)
  // Phase 3 (1.2–2.6s overlap => 1200 <= elapsedMs < 2600)
  // Phase 4 (2.6–3.1s => 2600 <= elapsedMs < 3100)
  // Complete (>= 3100ms)
  const computePhaseFromTime = useCallback((timeMs: number): LoaderPhase => {
    if (timeMs >= TOTAL_DURATION_MS) return 'complete';
    if (timeMs < 300) return 1;
    if (timeMs >= 2600) return 4;
    if (timeMs >= 1200) return 3; // Phase 3 begins at 1.2s
    return 2;
  }, [TOTAL_DURATION_MS]);

  // Main Animation Loop
  useEffect(() => {
    if (effectiveReducedMotion) {
      setElapsedMs(TOTAL_DURATION_MS);
      setCurrentPhase('complete');
      setIsAnimationDone(true);
      onPhaseChange?.('complete');
      onAnimationFinished?.();
      return;
    }

    if (scrubberProgress !== null && scrubberProgress !== undefined) {
      const scrubbedTime = scrubberProgress * TOTAL_DURATION_MS;
      setElapsedMs(scrubbedTime);
      const newPhase = computePhaseFromTime(scrubbedTime);
      setCurrentPhase(newPhase);
      onPhaseChange?.(newPhase);
      if (scrubberProgress >= 1 && !isAnimationDone) {
        setIsAnimationDone(true);
        onAnimationFinished?.();
      }
      return;
    }

    // Safety timeout to avoid blocking indefinitely
    if (timeoutMs > 0) {
      timeoutIdRef.current = window.setTimeout(() => {
        setIsAnimationDone(true);
        setCurrentPhase('complete');
        onPhaseChange?.('complete');
        onAnimationFinished?.();
      }, timeoutMs);
    }

    startTimeRef.current = performance.now() - (elapsedMs / speed);

    const step = (now: number) => {
      if (!startTimeRef.current) startTimeRef.current = now;
      const rawElapsed = (now - startTimeRef.current) * speed;
      const boundedElapsed = Math.min(TOTAL_DURATION_MS, rawElapsed);
      setElapsedMs(boundedElapsed);

      const nextPhase = computePhaseFromTime(boundedElapsed);
      if (nextPhase !== currentPhaseRef.current) {
        setCurrentPhase(nextPhase);
        onPhaseChange?.(nextPhase);
      }

      if (rawElapsed >= TOTAL_DURATION_MS) {
        setIsAnimationDone(true);
        setCurrentPhase('complete');
        onPhaseChange?.('complete');
        onAnimationFinished?.();
      } else {
        rafIdRef.current = requestAnimationFrame(step);
      }
    };

    rafIdRef.current = requestAnimationFrame(step);

    return () => {
      if (rafIdRef.current) cancelAnimationFrame(rafIdRef.current);
      if (timeoutIdRef.current) clearTimeout(timeoutIdRef.current);
    };
  }, [
    effectiveReducedMotion,
    scrubberProgress,
    speed,
    timeoutMs,
    computePhaseFromTime,
    onPhaseChange,
    onAnimationFinished,
  ]);

  // Transition out when both animation has finished AND application is ready
  useEffect(() => {
    if (isAnimationDone && isAppReady && autoDismiss && !isFadingOut && !isUnmounted) {
      // Begin 400ms smooth fade out transition
      const fadeTimer = setTimeout(() => {
        setIsFadingOut(true);
        // After fade out completes (400ms), unmount
        const dismissTimer = setTimeout(() => {
          setIsUnmounted(true);
          onDismissed?.();
        }, 450);
        return () => clearTimeout(dismissTimer);
      }, 150); // slight breathing pause after settle
      return () => clearTimeout(fadeTimer);
    }
  }, [isAnimationDone, isAppReady, autoDismiss, isFadingOut, isUnmounted, onDismissed]);

  if (isUnmounted) {
    return null;
  }

  const containerClasses = fullscreen
    ? `fixed inset-0 z-50 flex items-center justify-center backdrop-blur-xl bg-slate-950/80 transition-opacity duration-400 ease-out ${
        isFadingOut ? 'opacity-0 pointer-events-none' : 'opacity-100'
      }`
    : `relative w-full h-full min-h-[420px] flex items-center justify-center transition-opacity duration-400 ${
        isFadingOut ? 'opacity-0' : 'opacity-100'
      }`;

  return (
    <div
      className={containerClasses}
      role="status"
      aria-live="polite"
      aria-label="Loading application"
    >
      <div className="flex flex-col items-center justify-center p-6 text-center select-none">
        {/* Exact S Outline Animation (Outline Only) */}
        <SRibbonLogo
          progress={computedProgress}
          size={logoSize}
          reducedMotion={effectiveReducedMotion}
          showGuides={showGuides}
        />
      </div>
    </div>
  );
};
