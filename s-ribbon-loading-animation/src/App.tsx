/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import React, { useState, useEffect, useRef } from 'react';
import {
  Play,
  Pause,
  RotateCcw,
  Sliders,
  Code2,
  Check,
  Copy,
  Sparkles,
  Layers,
  Flame,
  ArrowRight,
  ShieldCheck,
  Palette,
} from 'lucide-react';
import {
  SRibbonLogo,
  EXACT_S_OUTLINE_PATH,
  EXACT_S_OUTLINE_LENGTH,
  START_NODE,
  ORANGE_ONLY_IMAGE_PATH,
  NAVY_ONLY_IMAGE_PATH,
  TRANSPARENT_LOGO_IMAGE_PATH,
} from './components/SRibbonLogo';

export default function App() {
  // Animation playback state
  const [isPlaying, setIsPlaying] = useState(true);
  const [playbackSpeed, setPlaybackSpeed] = useState<number>(1.0);
  const [currentTimeSec, setCurrentTimeSec] = useState<number>(0);
  const [isLooping, setIsLooping] = useState(true);

  // Styling & layer fill controls
  const [strokeWidth, setStrokeWidth] = useState<number>(14);
  const [strokeColor, setStrokeColor] = useState<string>('#FFFFFF');
  const [glowEffect, setGlowEffect] = useState<boolean>(true);
  const [showLeadSpark, setShowLeadSpark] = useState<boolean>(true);
  const [enableOrangeFill, setEnableOrangeFill] = useState<boolean>(true);
  const [enableNavyFill, setEnableNavyFill] = useState<boolean>(true);
  const [enableHighlight, setEnableHighlight] = useState<boolean>(true);
  const [zoomLevel, setZoomLevel] = useState<number>(1);

  // Alignment & inspection
  const [showReferenceUnderlay, setShowReferenceUnderlay] = useState<boolean>(false);
  const [underlayOpacity, setUnderlayOpacity] = useState<number>(0.25);
  const [showGuides, setShowGuides] = useState<boolean>(false);
  const [canvasBg, setCanvasBg] = useState<'obsidian' | 'checkerboard' | 'slate' | 'light'>('obsidian');

  // Tab & feedback
  const [activeTab, setActiveTab] = useState<'stages' | 'controls' | 'code'>('stages');
  const [copiedSnippet, setCopiedSnippet] = useState(false);

  // Total Duration: 3.0s cinematic sequence
  // 0.0s – 1.0s: Outline draws from right shoulder
  // 1.0s – 1.6s: Golden orange facets fill along curves
  // 1.6s – 2.5s: Dark navy 3D ribbon body fills the rest of the letter
  // 2.5s – 3.0s: Specular highlight sheen across entire emblem & settle
  const TOTAL_DURATION_SEC = 3.0;
  const lastTimeRef = useRef<number | null>(null);

  // Animation frame loop
  useEffect(() => {
    if (!isPlaying) {
      lastTimeRef.current = null;
      return;
    }

    let animationFrameId: number;
    const animate = (timestamp: number) => {
      if (!lastTimeRef.current) lastTimeRef.current = timestamp;
      const deltaSec = ((timestamp - lastTimeRef.current) / 1000) * playbackSpeed;
      lastTimeRef.current = timestamp;

      setCurrentTimeSec((prev) => {
        const next = prev + deltaSec;
        if (next >= TOTAL_DURATION_SEC) {
          if (isLooping) {
            return 0; // seamless restart
          }
          setIsPlaying(false);
          return TOTAL_DURATION_SEC;
        }
        return next;
      });

      animationFrameId = requestAnimationFrame(animate);
    };

    animationFrameId = requestAnimationFrame(animate);
    return () => cancelAnimationFrame(animationFrameId);
  }, [isPlaying, playbackSpeed, isLooping]);

  const normalizedProgress = Math.max(0, Math.min(1, currentTimeSec / TOTAL_DURATION_SEC));

  const getStageDescription = (t: number) => {
    if (t < 0.15) {
      return {
        stage: 1,
        title: 'Stage 1 · Outline Spark',
        desc: 'White stroke emerges at the right shoulder node (802, 241).',
        badge: 'Outline: 0%',
        color: 'text-blue-400',
      };
    }
    if (t < 1.0) {
      const pct = Math.round((t / 1.0) * 100);
      return {
        stage: 1,
        title: 'Stage 1 · Drawing S Outline from Right',
        desc: 'Calligraphic stroke tracing the complete 3001px outer silhouette of the S.',
        badge: `Outline: ${pct}%`,
        color: 'text-blue-400',
      };
    }
    if (t < 1.6) {
      return {
        stage: 2,
        title: 'Stage 2 · Golden Orange Ribbon Fill',
        desc: 'Upper fold sweeps smoothly from right to left, and lower crescent seals.',
        badge: 'Orange Filled',
        color: 'text-amber-400',
      };
    }
    if (t < 2.5) {
      const pct = Math.round(((t - 1.6) / 0.9) * 100);
      return {
        stage: 3,
        title: 'Stage 3 · Dark Navy Ribbon Body (Rest of Letter)',
        desc: 'Deep textured 3D navy ribbon cascades from top fold through diagonal waist to base.',
        badge: `Navy Fill: ${pct}%`,
        color: 'text-indigo-400',
      };
    }
    return {
      stage: 4,
      title: 'Stage 4 · Complete Logo Reveal & Specular Sheen',
      desc: 'Silky specular sheen glides across the complete dimensional letter S.',
      badge: '100% Complete',
      color: 'text-emerald-400',
    };
  };

  const currentStageInfo = getStageDescription(currentTimeSec);

  const jumpToTime = (t: number) => {
    setIsPlaying(false);
    setCurrentTimeSec(t);
  };

  const copyCodeToClipboard = () => {
    const snippet = `// Complete "S" Ribbon Logo Loader Component
import React from 'react';
import { SRibbonLogo } from './components/SRibbonLogo';

export function SLogoLoader({ progress = 1, size = 320 }) {
  // progress 0.00 to 0.34: Outline draws from right shoulder
  // progress 0.32 to 0.54: Orange ribbon facets fill
  // progress 0.52 to 0.84: Dark navy ribbon body fills rest of the letter
  // progress 0.84 to 1.00: Specular highlight sheen & final settle
  return (
    <SRibbonLogo
      progress={progress}
      size={size}
      enableOrangeFill={true}
      enableNavyFill={true}
      strokeColor="#FFFFFF"
      strokeWidth={14}
    />
  );
}`;
    navigator.clipboard.writeText(snippet);
    setCopiedSnippet(true);
    setTimeout(() => setCopiedSnippet(false), 2000);
  };

  const getCanvasBackgroundStyle = () => {
    switch (canvasBg) {
      case 'checkerboard':
        return {
          backgroundColor: '#18181b',
          backgroundImage:
            'linear-gradient(45deg, #27272a 25%, transparent 25%), linear-gradient(-45deg, #27272a 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #27272a 75%), linear-gradient(-45deg, transparent 75%, #27272a 75%)',
          backgroundSize: '20px 20px',
          backgroundPosition: '0 0, 0 10px, 10px -10px, -10px 0px',
        };
      case 'slate':
        return { backgroundColor: '#1e293b' };
      case 'light':
        return { backgroundColor: '#f8fafc' };
      case 'obsidian':
      default:
        return { backgroundColor: '#090d16' };
    }
  };

  return (
    <div className="min-h-screen bg-[#070b14] text-slate-100 flex flex-col font-sans selection:bg-[#FEA619] selection:text-slate-950">
      {/* ---------------- TOP HEADER ---------------- */}
      <header className="border-b border-slate-800/80 bg-[#070b14]/90 backdrop-blur-md sticky top-0 z-40">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center p-1.5 shadow-inner">
              <SRibbonLogo
                progress={1}
                size={28}
                strokeWidth={22}
                glowEffect={false}
                showLeadSpark={false}
                enableOrangeFill={true}
                enableNavyFill={true}
              />
            </div>
            <div>
              <div className="font-semibold text-white tracking-tight text-base flex items-center gap-2">
                <span>"S" Complete Ribbon Logo Animation</span>
                <span className="text-xs px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 font-mono border border-emerald-500/30">
                  Full Letter Filled
                </span>
              </div>
              <p className="text-xs text-slate-400 hidden sm:block">
                Outline draws from right → Orange fills → Navy ribbon fills rest of letter → Specular sheen
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2 sm:gap-3">
            <button
              onClick={() => {
                setCurrentTimeSec(0);
                setIsPlaying(true);
              }}
              className="px-3.5 py-1.5 text-xs font-semibold bg-white text-slate-950 hover:bg-slate-100 rounded-lg transition-colors flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer"
            >
              <RotateCcw className="w-3.5 h-3.5" />
              <span>Replay Sequence</span>
            </button>
          </div>
        </div>
      </header>

      {/* ---------------- MAIN WORKSPACE ---------------- */}
      <main className="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex flex-col gap-6">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          {/* LEFT: Viewport Canvas (7 cols) */}
          <div className="lg:col-span-7 flex flex-col gap-3">
            <div
              className="border border-slate-800 rounded-2xl p-6 relative flex flex-col items-center justify-center min-h-[500px] overflow-hidden shadow-2xl transition-colors duration-300"
              style={getCanvasBackgroundStyle()}
            >
              {/* Top Viewport Toolbar */}
              <div className="absolute top-4 left-4 right-4 flex items-center justify-between text-xs text-slate-400 pointer-events-none">
                <div className="flex items-center gap-2 bg-slate-900/90 px-3 py-1 rounded-md border border-slate-800 backdrop-blur-sm shadow-sm">
                  <span
                    className={`w-2 h-2 rounded-full animate-pulse ${
                      currentTimeSec < 1.0
                        ? 'bg-blue-400'
                        : currentTimeSec < 1.6
                        ? 'bg-[#FEA619]'
                        : currentTimeSec < 2.5
                        ? 'bg-indigo-400'
                        : 'bg-emerald-400'
                    }`}
                  />
                  <span className="font-mono text-slate-200">
                    {currentTimeSec.toFixed(2)}s / {TOTAL_DURATION_SEC}s
                  </span>
                  <span className="text-slate-600">|</span>
                  <span className="font-mono text-slate-400">
                    {currentStageInfo.badge}
                  </span>
                </div>

                <div className="flex items-center gap-2 pointer-events-auto">
                  {/* Background Presets */}
                  <div className="bg-slate-900/90 p-0.5 rounded-lg border border-slate-800 flex items-center shadow-sm">
                    {[
                      { key: 'obsidian', label: 'Dark' },
                      { key: 'slate', label: 'Slate' },
                      { key: 'checkerboard', label: 'Grid' },
                      { key: 'light', label: 'Light' },
                    ].map((bg) => (
                      <button
                        key={bg.key}
                        onClick={() => setCanvasBg(bg.key as any)}
                        className={`px-2 py-0.5 text-[11px] rounded transition-colors cursor-pointer ${
                          canvasBg === bg.key
                            ? 'bg-slate-800 text-white font-medium shadow-xs'
                            : 'text-slate-400 hover:text-slate-200'
                        }`}
                      >
                        {bg.label}
                      </button>
                    ))}
                  </div>

                  {/* Zoom controls */}
                  <div className="bg-slate-900/90 p-0.5 rounded-lg border border-slate-800 flex items-center shadow-sm">
                    <button
                      onClick={() => setZoomLevel((z) => Math.max(0.75, z - 0.25))}
                      className="px-2 py-0.5 text-xs text-slate-400 hover:text-white rounded hover:bg-slate-800/50"
                      title="Zoom Out"
                    >
                      -
                    </button>
                    <span className="px-1 text-[11px] font-mono text-slate-300">
                      {Math.round(zoomLevel * 100)}%
                    </span>
                    <button
                      onClick={() => setZoomLevel((z) => Math.min(2.0, z + 0.25))}
                      className="px-2 py-0.5 text-xs text-slate-400 hover:text-white rounded hover:bg-slate-800/50"
                      title="Zoom In"
                    >
                      +
                    </button>
                  </div>
                </div>
              </div>

              {/* The Live Outline + Fill Component */}
              <div
                className="transition-transform duration-100 ease-out flex items-center justify-center my-6"
                style={{ transform: `scale(${zoomLevel})` }}
              >
                <SRibbonLogo
                  progress={normalizedProgress}
                  size={320}
                  strokeColor={strokeColor}
                  strokeWidth={strokeWidth}
                  glowEffect={glowEffect}
                  showLeadSpark={showLeadSpark}
                  enableOrangeFill={enableOrangeFill}
                  enableNavyFill={enableNavyFill}
                  enableHighlight={enableHighlight}
                  showReferenceOverlay={showReferenceUnderlay}
                  referenceOverlayOpacity={underlayOpacity}
                  showGuides={showGuides}
                />
              </div>

              {/* Bottom status callout */}
              <div className="w-full bg-slate-950/90 backdrop-blur-md border border-slate-800 rounded-xl p-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mt-auto shadow-lg">
                <div className="flex items-center gap-2.5">
                  <div className="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center shrink-0">
                    <Flame className={`w-3.5 h-3.5 ${currentStageInfo.color}`} />
                  </div>
                  <div>
                    <h4 className={`text-xs font-semibold ${currentStageInfo.color}`}>
                      {currentStageInfo.title}
                    </h4>
                    <p className="text-[11px] text-slate-400">
                      {currentStageInfo.desc}
                    </p>
                  </div>
                </div>

                <div className="text-[11px] font-mono shrink-0 self-end sm:self-center flex items-center gap-1.5">
                  <span className="inline-block w-2 h-2 rounded-full bg-emerald-400" />
                  <span className="text-emerald-400">Rest of Letter: Active</span>
                </div>
              </div>
            </div>

            {/* Playback & Scrubber Console */}
            <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 flex flex-col gap-3 shadow-lg">
              <div className="flex items-center justify-between flex-wrap gap-2">
                <div className="flex items-center gap-2">
                  <button
                    onClick={() => {
                      if (currentTimeSec >= TOTAL_DURATION_SEC) {
                        setCurrentTimeSec(0);
                      }
                      setIsPlaying(!isPlaying);
                    }}
                    className={`px-3.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer ${
                      isPlaying
                        ? 'bg-amber-500 text-slate-950'
                        : 'bg-white text-slate-900 hover:bg-slate-200'
                    }`}
                  >
                    {isPlaying ? (
                      <>
                        <Pause className="w-3.5 h-3.5" />
                        <span>Pause</span>
                      </>
                    ) : (
                      <>
                        <Play className="w-3.5 h-3.5 fill-current" />
                        <span>{currentTimeSec >= TOTAL_DURATION_SEC ? 'Replay' : 'Play'}</span>
                      </>
                    )}
                  </button>

                  <button
                    onClick={() => {
                      setIsPlaying(false);
                      setCurrentTimeSec(0);
                    }}
                    className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Reset to 0.0s"
                  >
                    <RotateCcw className="w-4 h-4" />
                  </button>

                  <div className="h-4 w-px bg-slate-800 mx-1" />

                  {/* Playback Speed */}
                  <div className="flex items-center bg-slate-950 p-0.5 rounded-lg border border-slate-800 text-[11px]">
                    {[
                      { label: '0.25x', speed: 0.25 },
                      { label: '0.5x', speed: 0.5 },
                      { label: '1.0x', speed: 1.0 },
                    ].map((item) => (
                      <button
                        key={item.label}
                        onClick={() => setPlaybackSpeed(item.speed)}
                        className={`px-2 py-0.5 rounded transition-colors cursor-pointer ${
                          playbackSpeed === item.speed
                            ? 'bg-slate-800 text-white font-medium shadow-xs'
                            : 'text-slate-400 hover:text-slate-200'
                        }`}
                      >
                        {item.label}
                      </button>
                    ))}
                  </div>
                </div>

                {/* Looping toggle */}
                <label className="flex items-center gap-2 text-xs text-slate-300 cursor-pointer select-none">
                  <input
                    type="checkbox"
                    checked={isLooping}
                    onChange={(e) => setIsLooping(e.target.checked)}
                    className="rounded border-slate-700 bg-slate-800 text-amber-500 focus:ring-0 w-3.5 h-3.5"
                  />
                  <span>Loop Animation</span>
                </label>
              </div>

              {/* Scrubber slider */}
              <div className="flex flex-col gap-1 pt-1">
                <input
                  type="range"
                  min="0"
                  max={TOTAL_DURATION_SEC}
                  step="0.01"
                  value={currentTimeSec}
                  onChange={(e) => {
                    setIsPlaying(false);
                    setCurrentTimeSec(parseFloat(e.target.value));
                  }}
                  className="w-full h-2 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-[#FEA619]"
                />

                {/* Stage timeline markers */}
                <div className="grid grid-cols-3 gap-2 text-[11px] pt-1">
                  <div className="p-1.5 rounded bg-slate-950/60 border border-slate-800/80 text-blue-300 flex items-center justify-between">
                    <span className="font-semibold truncate">1. Outline (0–1.0s)</span>
                    <span className="font-mono text-slate-500 text-[10px] shrink-0">Right Start</span>
                  </div>
                  <div className="p-1.5 rounded bg-slate-950/60 border border-slate-800/80 text-amber-300 flex items-center justify-between">
                    <span className="font-semibold truncate">2. Orange (1.0–1.6s)</span>
                    <span className="font-mono text-amber-500 text-[10px] shrink-0">Facets</span>
                  </div>
                  <div className="p-1.5 rounded bg-slate-950/60 border border-slate-800/80 text-indigo-300 flex items-center justify-between">
                    <span className="font-semibold truncate">3. Navy (1.6–2.5s)</span>
                    <span className="font-mono text-indigo-400 text-[10px] shrink-0">Rest of S</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          {/* RIGHT: Step-by-Step Stage Controls & Styling (5 cols) */}
          <div className="lg:col-span-5 flex flex-col gap-4">
            <div className="flex items-center gap-1 p-1 bg-slate-900 border border-slate-800 rounded-xl">
              <button
                onClick={() => setActiveTab('stages')}
                className={`flex-1 py-1.5 text-xs font-medium rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${
                  activeTab === 'stages'
                    ? 'bg-slate-800 text-white shadow-xs'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                <Flame className="w-3.5 h-3.5 text-[#FEA619]" />
                <span>Sequence Steps</span>
              </button>

              <button
                onClick={() => setActiveTab('controls')}
                className={`flex-1 py-1.5 text-xs font-medium rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${
                  activeTab === 'controls'
                    ? 'bg-slate-800 text-white shadow-xs'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                <Sliders className="w-3.5 h-3.5" />
                <span>Layers & Style</span>
              </button>

              <button
                onClick={() => setActiveTab('code')}
                className={`flex-1 py-1.5 text-xs font-medium rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${
                  activeTab === 'code'
                    ? 'bg-slate-800 text-white shadow-xs'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                <Code2 className="w-3.5 h-3.5" />
                <span>Code</span>
              </button>
            </div>

            {/* TAB CONTENT: STEP JUMPS */}
            {activeTab === 'stages' && (
              <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 flex flex-col gap-4">
                <div>
                  <h3 className="text-sm font-semibold text-white flex items-center gap-2">
                    <Flame className="w-4 h-4 text-[#FEA619]" />
                    <span>Complete Sequential Breakdown</span>
                  </h3>
                  <p className="text-xs text-slate-400 mt-0.5">
                    Click any step to jump straight to that moment in the sequence.
                  </p>
                </div>

                <div className="flex flex-col gap-2">
                  <button
                    onClick={() => jumpToTime(0.05)}
                    className="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700 text-left transition-colors flex items-center justify-between cursor-pointer"
                  >
                    <div>
                      <div className="text-xs font-semibold text-blue-400">1. Outline Start (0.05s)</div>
                      <div className="text-[11px] text-slate-400 mt-0.5">Pen spark on right shoulder</div>
                    </div>
                    <ArrowRight className="w-4 h-4 text-slate-600" />
                  </button>

                  <button
                    onClick={() => jumpToTime(0.95)}
                    className="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700 text-left transition-colors flex items-center justify-between cursor-pointer"
                  >
                    <div>
                      <div className="text-xs font-semibold text-blue-300">2. Outline Complete (0.95s)</div>
                      <div className="text-[11px] text-slate-400 mt-0.5">Outer S contour sealed</div>
                    </div>
                    <ArrowRight className="w-4 h-4 text-slate-600" />
                  </button>

                  <button
                    onClick={() => jumpToTime(1.4)}
                    className="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700 text-left transition-colors flex items-center justify-between cursor-pointer"
                  >
                    <div>
                      <div className="text-xs font-semibold text-[#FEA619]">3. Orange Facets Fill (1.4s)</div>
                      <div className="text-[11px] text-slate-400 mt-0.5">Upper fold & lower crescent</div>
                    </div>
                    <ArrowRight className="w-4 h-4 text-slate-600" />
                  </button>

                  <button
                    onClick={() => jumpToTime(1.95)}
                    className="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700 text-left transition-colors flex items-center justify-between cursor-pointer"
                  >
                    <div>
                      <div className="text-xs font-semibold text-indigo-400">4. Navy Ribbon Cascades (1.95s)</div>
                      <div className="text-[11px] text-slate-400 mt-0.5">Diagonal waist & base sweep</div>
                    </div>
                    <ArrowRight className="w-4 h-4 text-slate-600" />
                  </button>

                  <button
                    onClick={() => jumpToTime(2.7)}
                    className="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700 text-left transition-colors flex items-center justify-between cursor-pointer"
                  >
                    <div>
                      <div className="text-xs font-semibold text-emerald-400">5. Specular Sheen & Complete (2.7s)</div>
                      <div className="text-[11px] text-slate-400 mt-0.5">Full pixel-accurate logo revealed</div>
                    </div>
                    <Check className="w-4 h-4 text-emerald-400" />
                  </button>
                </div>

                <div className="p-3 rounded-xl bg-emerald-950/20 border border-emerald-900/30 text-emerald-200 text-xs flex items-start gap-2">
                  <ShieldCheck className="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" />
                  <span>
                    The entire ribbon letter S is now completely animated: outline first, orange second, navy third, finishing in the exact original artwork.
                  </span>
                </div>
              </div>
            )}

            {/* TAB CONTENT: CONTROLS */}
            {activeTab === 'controls' && (
              <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 flex flex-col gap-4">
                <div>
                  <h3 className="text-sm font-semibold text-white flex items-center gap-2">
                    <Sliders className="w-4 h-4 text-blue-400" />
                    <span>Layer Toggles & Styling</span>
                  </h3>
                </div>

                {/* Orange Fill Toggle */}
                <label className="flex items-center justify-between p-3 rounded-xl bg-slate-950/60 border border-slate-800 cursor-pointer">
                  <div className="flex items-center gap-2.5">
                    <span className="w-3 h-3 rounded-full bg-[#FEA619]" />
                    <span className="text-xs font-semibold text-white">Orange Color Fill Layer</span>
                  </div>
                  <input
                    type="checkbox"
                    checked={enableOrangeFill}
                    onChange={(e) => setEnableOrangeFill(e.target.checked)}
                    className="rounded border-slate-700 bg-slate-800 text-amber-500 focus:ring-0"
                  />
                </label>

                {/* Navy Fill Toggle (Rest of letter) */}
                <label className="flex items-center justify-between p-3 rounded-xl bg-slate-950/60 border border-slate-800 cursor-pointer">
                  <div className="flex items-center gap-2.5">
                    <span className="w-3 h-3 rounded-full bg-indigo-500" />
                    <span className="text-xs font-semibold text-white">Navy Ribbon Body (Rest of Letter)</span>
                  </div>
                  <input
                    type="checkbox"
                    checked={enableNavyFill}
                    onChange={(e) => setEnableNavyFill(e.target.checked)}
                    className="rounded border-slate-700 bg-slate-800 text-indigo-500 focus:ring-0"
                  />
                </label>

                {/* Outline Stroke Width */}
                <div className="flex flex-col gap-2 p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                  <div className="flex items-center justify-between text-xs font-medium text-slate-200">
                    <span>Outline Stroke Thickness</span>
                    <span className="font-mono text-blue-400">{strokeWidth}px</span>
                  </div>
                  <input
                    type="range"
                    min="6"
                    max="28"
                    step="1"
                    value={strokeWidth}
                    onChange={(e) => setStrokeWidth(parseInt(e.target.value))}
                    className="w-full h-1.5 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-blue-500"
                  />
                </div>

                {/* Highlight Sheen Toggle */}
                <label className="flex items-center justify-between p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 cursor-pointer">
                  <span className="text-xs font-medium text-slate-200">
                    Specular Highlight Light Sheen
                  </span>
                  <input
                    type="checkbox"
                    checked={enableHighlight}
                    onChange={(e) => setEnableHighlight(e.target.checked)}
                    className="rounded border-slate-700 bg-slate-800 text-amber-500 focus:ring-0"
                  />
                </label>

                {/* Underlay toggle */}
                <label className="flex items-center justify-between p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 cursor-pointer">
                  <span className="text-xs font-medium text-slate-200">
                    Reference Emblem Ghost Underlay
                  </span>
                  <input
                    type="checkbox"
                    checked={showReferenceUnderlay}
                    onChange={(e) => setShowReferenceUnderlay(e.target.checked)}
                    className="rounded border-slate-700 bg-slate-800 text-blue-500 focus:ring-0"
                  />
                </label>
              </div>
            )}

            {/* TAB CONTENT: CODE */}
            {activeTab === 'code' && (
              <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 flex flex-col gap-4">
                <div className="flex items-center justify-between">
                  <div>
                    <h3 className="text-sm font-semibold text-white">Component Snippet</h3>
                    <p className="text-xs text-slate-400 mt-0.5">
                      Full drawing & fill sequence ready to use.
                    </p>
                  </div>
                  <button
                    onClick={copyCodeToClipboard}
                    className="px-2.5 py-1 text-xs font-medium rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 flex items-center gap-1.5 transition-colors cursor-pointer"
                  >
                    {copiedSnippet ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                    <span>{copiedSnippet ? 'Copied!' : 'Copy Code'}</span>
                  </button>
                </div>

                <pre className="p-3 rounded-xl bg-slate-950 border border-slate-800 text-[11px] font-mono text-slate-300 overflow-x-auto leading-relaxed">
{`<SRibbonLogo
  progress={progress} // 0.0 to 1.0
  size={320}
  strokeWidth={${strokeWidth}}
  enableOrangeFill={true}
  enableNavyFill={true}
/>`}
                </pre>

                <div className="pt-2 border-t border-slate-800 text-[11px] text-slate-400 space-y-1">
                  <div>
                    <span className="font-semibold text-slate-300">Orange Layer:</span>{' '}
                    <code className="text-amber-400">{ORANGE_ONLY_IMAGE_PATH}</code>
                  </div>
                  <div>
                    <span className="font-semibold text-slate-300">Navy Layer:</span>{' '}
                    <code className="text-indigo-400">{NAVY_ONLY_IMAGE_PATH}</code>
                  </div>
                  <div>
                    <span className="font-semibold text-slate-300">Full Emblem:</span>{' '}
                    <code className="text-emerald-400">{TRANSPARENT_LOGO_IMAGE_PATH}</code>
                  </div>
                </div>
              </div>
            )}
          </div>
        </div>

        {/* ---------------- METRICS ---------------- */}
        <section className="mt-2 pt-6 border-t border-slate-800/80">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div className="p-4 rounded-xl bg-slate-900/80 border border-slate-800">
              <div className="text-xs text-slate-400">Step 1: Outline</div>
              <div className="text-base font-bold text-blue-400 mt-1">Right Shoulder Start</div>
              <div className="text-[11px] text-slate-400 mt-1">
                3001px exact vector contour
              </div>
            </div>

            <div className="p-4 rounded-xl bg-slate-900/80 border border-slate-800">
              <div className="text-xs text-slate-400">Step 2: Accent Facets</div>
              <div className="text-base font-bold text-amber-400 mt-1">Golden Orange</div>
              <div className="text-[11px] text-slate-400 mt-1">
                Upper fold + lower crescent
              </div>
            </div>

            <div className="p-4 rounded-xl bg-slate-900/80 border border-slate-800">
              <div className="text-xs text-slate-400">Step 3: Rest of Letter</div>
              <div className="text-base font-bold text-indigo-400 mt-1">3D Navy Ribbon</div>
              <div className="text-[11px] text-slate-400 mt-1">
                Upper back fold, waist & base
              </div>
            </div>

            <div className="p-4 rounded-xl bg-slate-900/80 border border-slate-800">
              <div className="text-xs text-slate-400">Step 4: Completion</div>
              <div className="text-base font-bold text-emerald-400 mt-1">Pixel-Accurate</div>
              <div className="text-[11px] text-slate-400 mt-1">
                Specular sheen & scale settle
              </div>
            </div>
          </div>
        </section>
      </main>
    </div>
  );
}
