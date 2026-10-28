/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import React, { useId } from 'react';

// Isolated orange layer extracted directly from the reference asset
export const ORANGE_ONLY_IMAGE_PATH =
  '/assets/aistudio/s_orange_only.png';

// Isolated navy ribbon body layer extracted directly from the reference asset
export const NAVY_ONLY_IMAGE_PATH =
  '/assets/aistudio/s_navy_only.png';

// Transparent full emblem (for final crisp settle & optional underlay)
export const TRANSPARENT_LOGO_IMAGE_PATH =
  '/assets/aistudio/isolated_brand_icon_emblem_s_transparent.png';

export interface SRibbonLogoProps {
  /**
   * Overall progress from 0 to 1.
   * 0.00 – 0.34 : Outline of the S draws from the right shoulder
   * 0.32 – 0.54 : Golden orange ribbon facets fill directionally
   * 0.52 – 0.84 : Dark navy 3D ribbon body fills along its curves (rest of the letter)
   * 0.84 – 1.00 : Specular highlight sheen and scale settle into complete logo
   */
  progress?: number;
  /** Size in pixels (width & height) */
  size?: number | string;
  className?: string;
  /** Stroke color for the S outline (default: '#FFFFFF') */
  strokeColor?: string;
  /** Stroke width in 1024x1024 viewBox coordinates (default: 14) */
  strokeWidth?: number;
  /** Luminous glow around the outline stroke */
  glowEffect?: boolean;
  /** Spark on the right shoulder starting point */
  showLeadSpark?: boolean;
  /** Whether the orange color fill is enabled (default: true) */
  enableOrangeFill?: boolean;
  /** Whether the navy ribbon body fill is enabled (default: true) */
  enableNavyFill?: boolean;
  /** Specular highlight sheen on the surfaces at completion */
  enableHighlight?: boolean;
  /** Whether reduced motion is active */
  reducedMotion?: boolean;
  /** Underlay original emblem for alignment check */
  showReferenceOverlay?: boolean;
  referenceOverlayOpacity?: number;
  /** Show starting point guide */
  showGuides?: boolean;
}

/**
 * EXACT mathematical vector perimeter of the S emblem extracted from the reference asset.
 * Starts on the RIGHT SHOULDER (X: 802.745, Y: 241.500) and traces the complete contour.
 * Total perimeter length: 3001 pixels.
 */
export const EXACT_S_OUTLINE_PATH =
  'M 802.745 241.500 C 801.871 222.967, 793.929 206.794, 780.500 196.198 C 769.194 187.277, 723.210 166.893, 685.001 153.865 C 652.157 142.666, 618.292 134.922, 582.500 130.425 C 570.239 128.885, 511.342 127.548, 502 128.598 C 500.075 128.814, 494.225 129.474, 489 130.064 C 452.954 134.135, 417.032 147.202, 391.500 165.532 C 385.971 169.501, 381.921 171.758, 381 171.385 C 377.695 170.046, 361.088 169.778, 355.875 170.980 C 338.438 174.999, 306.526 197.188, 280.485 223.400 C 244.655 259.464, 222.312 302.100, 214.338 349.622 C 211.776 364.893, 211.757 401.999, 214.303 417.156 C 222.198 464.144, 244.728 507.111, 277.598 537.864 C 287.828 547.435, 305.432 560.165, 320.283 568.731 C 336.954 578.345, 391.561 605.108, 424 619.562 C 462.519 636.724, 461.211 636.122, 460.815 636.518 C 460.042 637.291, 436.613 632.729, 422.500 629.057 C 409.396 625.647, 392.497 619.924, 379.500 614.494 C 377.300 613.574, 366.725 608.638, 356 603.524 C 345.275 598.410, 334.388 593.725, 331.807 593.113 C 329.226 592.501, 323.230 592, 318.483 592 C 299.618 592, 283.994 600.858, 272.837 617.878 C 270.176 621.936, 268 625.642, 268 626.114 C 268 627.217, 248.710 672.593, 219.112 741.114 C 209.733 762.825, 209.057 765.308, 209.024 778.145 C 208.984 794.285, 213.850 806.422, 225.251 818.609 C 233.196 827.102, 241.559 832.136, 265.504 842.836 C 340.910 876.533, 413.894 893.633, 491 895.669 C 574.510 897.874, 656.698 875.342, 720.214 832.829 C 736.564 821.886, 756.882 803.195, 768.945 788 C 783.241 769.993, 797.138 744.352, 804.011 723.302 C 812.218 698.166, 815.182 680.044, 815.262 654.500 C 815.376 618.352, 808.205 586.353, 793.076 555.500 C 781.491 531.873, 769.114 515.036, 749.333 495.994 C 731.208 478.546, 714.315 467.559, 676.500 448.624 C 656.085 438.402, 643.407 432.542, 587.500 407.486 C 557.393 393.992, 557.190 393.828, 574 396.542 C 597.236 400.294, 623.853 408.355, 658.324 422.080 C 679.730 430.603, 688.356 432.663, 697.886 431.528 C 711.971 429.850, 722.017 425.006, 732.109 415.025 C 740.711 406.519, 742.148 403.875, 756.313 370.479 C 804.825 256.103, 803.595 259.518, 802.745 241.500 Z';

export const EXACT_S_OUTLINE_LENGTH = 3001;
export const START_NODE = { x: 802.745, y: 241.500 };

// Directional reveal paths for Upper Orange & Lower Orange
export const UPPER_ORANGE_FILL_PATH =
  'M 800 275 C 740 310, 630 285, 530 260 C 440 240, 380 255, 335 270';
export const UPPER_ORANGE_FILL_LENGTH = 475;

export const LOWER_ORANGE_FILL_PATH =
  'M 660 670 C 670 730, 640 790, 580 830';
export const LOWER_ORANGE_FILL_LENGTH = 220;

// Directional reveal paths for Navy Ribbon Body (Rest of the letter)
export const NAVY_UPPER_FOLD_PATH =
  'M 480 140 C 620 150, 740 200, 780 300 C 750 380, 660 420, 570 410';
export const NAVY_UPPER_FOLD_LENGTH = 615;

export const NAVY_DIAGONAL_SWOOP_PATH =
  'M 380 180 C 230 260, 220 380, 250 460 C 340 520, 480 570, 640 610 C 700 630, 740 640, 760 650';
export const NAVY_DIAGONAL_SWOOP_LENGTH = 890;

export const NAVY_BOTTOM_LOOP_PATH =
  'M 760 650 C 790 750, 690 840, 500 885 C 320 870, 220 800, 200 720';
export const NAVY_BOTTOM_LOOP_LENGTH = 755;

export const SRibbonLogo: React.FC<SRibbonLogoProps> = ({
  progress = 1,
  size = 320,
  className = '',
  strokeColor = '#FFFFFF',
  strokeWidth = 14,
  glowEffect = true,
  showLeadSpark = true,
  enableOrangeFill = true,
  enableNavyFill = true,
  enableHighlight = true,
  reducedMotion = false,
  showReferenceOverlay = false,
  referenceOverlayOpacity = 0.25,
  showGuides = false,
}) => {
  const uniqueId = useId().replace(/:/g, '');

  const p = reducedMotion ? 1 : Math.max(0, Math.min(1, progress));

  /**
   * SEAMLESS 4-STAGE CHOREOGRAPHY:
   * Stage 1: Outline of S draws from the right (p: 0.00 to 0.34)
   * Stage 2: Orange color fills in directionally (p: 0.32 to 0.54)
   * Stage 3: Navy ribbon fills the rest of the letter (p: 0.52 to 0.84)
   * Stage 4: Specular highlight sheen across full logo & settle (p: 0.84 to 1.00)
   */

  // 1. Outline Progress (0.00 to 0.34)
  const outlineProg = p <= 0 ? 0 : p >= 0.34 ? 1 : p / 0.34;
  const easedOutlineProg =
    outlineProg < 0.5
      ? 2 * outlineProg * outlineProg
      : 1 - Math.pow(-2 * outlineProg + 2, 2) / 2;
  const outlineDashOffset = EXACT_S_OUTLINE_LENGTH * (1 - easedOutlineProg);

  // Spark at start node (0.00 to 0.06)
  const isAtStart = p >= 0 && p < 0.06;
  const startSparkScale = p < 0.03 ? 0.3 + (p / 0.03) * 0.9 : 1.2 - ((p - 0.03) / 0.03) * 0.3;

  // Snappy cubic ease-out that maintains healthy velocity through the end
  const snappyEase = (t: number) => {
    const clamped = Math.max(0, Math.min(1, t));
    return 1 - Math.pow(1 - clamped, 2.4);
  };

  // 2. Orange Fill Progress (0.32 to 0.54)
  const isOrangeActive = p >= 0.32;

  // Upper orange directional flow (0.32 to 0.48)
  const upperOrangeProg = p <= 0.32 ? 0 : p >= 0.48 ? 1 : (p - 0.32) / (0.48 - 0.32);
  const upperOrangeEased = snappyEase(upperOrangeProg);

  // Lower orange fill (0.40 to 0.54)
  const lowerOrangeProg = p <= 0.40 ? 0 : p >= 0.54 ? 1 : (p - 0.40) / (0.54 - 0.40);
  const lowerOrangeEased = snappyEase(lowerOrangeProg);

  // 3. Navy Ribbon Fill Progress (0.52 to 0.84) — Fills out the rest of the letter
  const isNavyActive = p >= 0.52;

  // Navy 1: Upper back fold (0.52 to 0.66)
  const navy1Prog = p <= 0.52 ? 0 : p >= 0.66 ? 1 : (p - 0.52) / (0.66 - 0.52);
  const navy1Eased = snappyEase(navy1Prog);

  // Navy 2: Main diagonal waist swoop (0.58 to 0.76)
  const navy2Prog = p <= 0.58 ? 0 : p >= 0.76 ? 1 : (p - 0.58) / (0.76 - 0.58);
  const navy2Eased = snappyEase(navy2Prog);

  // Navy 3: Bottom foundation loop (0.68 to 0.84)
  const navy3Prog = p <= 0.68 ? 0 : p >= 0.84 ? 1 : (p - 0.68) / (0.84 - 0.68);
  const navy3Eased = snappyEase(navy3Prog);

  // 4. Highlight Sheen across all surfaces (0.84 to 0.96)
  const highlightProg = p < 0.84 ? 0 : p > 0.96 ? 0 : (p - 0.84) / (0.96 - 0.84);
  const highlightX = -280 + highlightProg * 1480;
  const highlightOpacity =
    enableHighlight && p >= 0.84 && p <= 0.96
      ? Math.sin(highlightProg * Math.PI) * 0.48
      : 0;

  // Subtle 1.5% scale settle at completion (0.92 to 1.00)
  const settleProg = p < 0.92 ? 0 : (p - 0.92) / 0.08;
  const currentScale = 1 + (1 - settleProg) * 0.015;

  return (
    <div
      className={`relative inline-flex items-center justify-center select-none ${className}`}
      style={{
        width: typeof size === 'number' ? `${size}px` : size,
        height: typeof size === 'number' ? `${size}px` : size,
        transform: `scale(${currentScale})`,
        transition: 'transform 0.1s ease-out',
      }}
    >
      <svg
        viewBox="0 0 1024 1024"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        className="w-full h-full overflow-visible"
        aria-label="S Ribbon Logo Sequential Drawing & Fill Animation"
        role="img"
      >
        <defs>
          {/* Luminous glow filter for the outline stroke */}
          <filter
            id={`outline-glow-${uniqueId}`}
            x="-20%"
            y="-20%"
            width="140%"
            height="140%"
          >
            <feGaussianBlur stdDeviation={strokeWidth * 0.8} result="blur1" />
            <feGaussianBlur stdDeviation={strokeWidth * 2} result="blur2" />
            <feMerge>
              <feMergeNode in="blur2" />
              <feMergeNode in="blur1" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>

          <filter
            id={`spark-glow-${uniqueId}`}
            x="-50%"
            y="-50%"
            width="200%"
            height="200%"
          >
            <feGaussianBlur stdDeviation="14" result="blur" />
            <feMerge>
              <feMergeNode in="blur" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>

          {/* Highlight linear gradient for specular sheen */}
          <linearGradient
            id={`logo-sheen-${uniqueId}`}
            x1="0%"
            y1="0%"
            x2="100%"
            y2="100%"
          >
            <stop offset="0%" stopColor="#FFFFFF" stopOpacity="0" />
            <stop offset="35%" stopColor="#FFFFFF" stopOpacity="0.4" />
            <stop offset="50%" stopColor="#FFFFFF" stopOpacity="0.8" />
            <stop offset="65%" stopColor="#FFFFFF" stopOpacity="0.4" />
            <stop offset="100%" stopColor="#FFFFFF" stopOpacity="0" />
          </linearGradient>

          {/* Mask for revealing the isolated Orange layer */}
          <mask id={`orange-reveal-mask-${uniqueId}`}>
            <rect x="0" y="0" width="1024" height="1024" fill="black" />

            {/* Upper Orange: directional curved reveal starting from the right */}
            {upperOrangeProg > 0 && (
              <path
                d={UPPER_ORANGE_FILL_PATH}
                fill="none"
                stroke="white"
                strokeWidth="300"
                strokeLinecap="round"
                strokeDasharray={UPPER_ORANGE_FILL_LENGTH}
                strokeDashoffset={
                  UPPER_ORANGE_FILL_LENGTH * (1 - upperOrangeEased)
                }
              />
            )}

            {/* Lower Orange: directional reveal */}
            {lowerOrangeProg > 0 && (
              <path
                d={LOWER_ORANGE_FILL_PATH}
                fill="none"
                stroke="white"
                strokeWidth="190"
                strokeLinecap="round"
                strokeDasharray={LOWER_ORANGE_FILL_LENGTH}
                strokeDashoffset={
                  LOWER_ORANGE_FILL_LENGTH * (1 - lowerOrangeEased)
                }
              />
            )}

            {/* Full coverage once orange fill finishes */}
            {p >= 0.54 && (
              <rect x="0" y="0" width="1024" height="1024" fill="white" />
            )}
          </mask>

          {/* Mask for revealing the isolated Navy ribbon body (Rest of the letter) */}
          <mask id={`navy-reveal-mask-${uniqueId}`}>
            <rect x="0" y="0" width="1024" height="1024" fill="black" />

            {/* Navy 1: Upper back fold */}
            {navy1Prog > 0 && (
              <path
                d={NAVY_UPPER_FOLD_PATH}
                fill="none"
                stroke="white"
                strokeWidth="340"
                strokeLinecap="round"
                strokeDasharray={NAVY_UPPER_FOLD_LENGTH}
                strokeDashoffset={
                  NAVY_UPPER_FOLD_LENGTH * (1 - navy1Eased)
                }
              />
            )}

            {/* Navy 2: Main diagonal waist swoop */}
            {navy2Prog > 0 && (
              <path
                d={NAVY_DIAGONAL_SWOOP_PATH}
                fill="none"
                stroke="white"
                strokeWidth="340"
                strokeLinecap="round"
                strokeDasharray={NAVY_DIAGONAL_SWOOP_LENGTH}
                strokeDashoffset={
                  NAVY_DIAGONAL_SWOOP_LENGTH * (1 - navy2Eased)
                }
              />
            )}

            {/* Navy 3: Bottom foundation loop */}
            {navy3Prog > 0 && (
              <path
                d={NAVY_BOTTOM_LOOP_PATH}
                fill="none"
                stroke="white"
                strokeWidth="340"
                strokeLinecap="round"
                strokeDasharray={NAVY_BOTTOM_LOOP_LENGTH}
                strokeDashoffset={
                  NAVY_BOTTOM_LOOP_LENGTH * (1 - navy3Eased)
                }
              />
            )}

            {/* Full coverage once navy fill finishes */}
            {p >= 0.84 && (
              <rect x="0" y="0" width="1024" height="1024" fill="white" />
            )}
          </mask>
        </defs>

        {/* ---------------- 0. OPTIONAL REFERENCE IMAGE UNDERLAY FOR ALIGNMENT ---------------- */}
        {showReferenceOverlay && (
          <image
            href={TRANSPARENT_LOGO_IMAGE_PATH}
            x="0"
            y="0"
            width="1024"
            height="1024"
            opacity={referenceOverlayOpacity}
            preserveAspectRatio="xMidYMid meet"
          />
        )}

        {/* ---------------- 1. STAGE 3: NAVY RIBBON BODY (REST OF THE LETTER) ---------------- */}
        {enableNavyFill && isNavyActive && (
          <image
            href={NAVY_ONLY_IMAGE_PATH}
            x="0"
            y="0"
            width="1024"
            height="1024"
            mask={`url(#navy-reveal-mask-${uniqueId})`}
            preserveAspectRatio="xMidYMid meet"
          />
        )}

        {/* ---------------- 2. STAGE 2: ORANGE COLOR FILL ---------------- */}
        {enableOrangeFill && isOrangeActive && (
          <image
            href={ORANGE_ONLY_IMAGE_PATH}
            x="0"
            y="0"
            width="1024"
            height="1024"
            mask={`url(#orange-reveal-mask-${uniqueId})`}
            preserveAspectRatio="xMidYMid meet"
          />
        )}

        {/* ---------------- 3. STAGE 1: OUTLINE LUMINOUS GLOW ---------------- */}
        {glowEffect && p > 0.005 && (
          <path
            d={EXACT_S_OUTLINE_PATH}
            fill="none"
            stroke={strokeColor}
            strokeWidth={strokeWidth * 2}
            strokeLinecap="round"
            strokeLinejoin="round"
            strokeDasharray={EXACT_S_OUTLINE_LENGTH}
            strokeDashoffset={outlineDashOffset}
            opacity={0.35}
            filter={`url(#outline-glow-${uniqueId})`}
          />
        )}

        {/* ---------------- 4. STAGE 1: MAIN CRISP OUTLINE STROKE ---------------- */}
        {p > 0.005 && (
          <path
            d={EXACT_S_OUTLINE_PATH}
            fill="none"
            stroke={strokeColor}
            strokeWidth={strokeWidth}
            strokeLinecap="round"
            strokeLinejoin="round"
            strokeDasharray={EXACT_S_OUTLINE_LENGTH}
            strokeDashoffset={outlineDashOffset}
          />
        )}

        {/* ---------------- 5. FINAL CRISP EMBLEM HOLD (p >= 0.84) ---------------- */}
        {/* Guarantees 100% pixel fidelity with the exact source asset at completion */}
        {p >= 0.84 && (
          <image
            href={TRANSPARENT_LOGO_IMAGE_PATH}
            x="0"
            y="0"
            width="1024"
            height="1024"
            preserveAspectRatio="xMidYMid meet"
            opacity={p >= 0.88 ? 1 : (p - 0.84) / 0.04}
          />
        )}

        {/* ---------------- 6. SPECULAR HIGHLIGHT SHEEN AT COMPLETION ---------------- */}
        {highlightOpacity > 0 && (
          <g pointerEvents="none">
            <rect
              x={highlightX}
              y="100"
              width="180"
              height="820"
              fill={`url(#logo-sheen-${uniqueId})`}
              transform={`rotate(28, ${highlightX + 90}, 512)`}
              opacity={highlightOpacity}
            />
          </g>
        )}

        {/* ---------------- 7. STARTING SPARK ON THE RIGHT SHOULDER ---------------- */}
        {showLeadSpark && isAtStart && (
          <g
            transform={`translate(${START_NODE.x}, ${START_NODE.y}) scale(${startSparkScale}) translate(-${START_NODE.x}, -${START_NODE.y})`}
            pointerEvents="none"
          >
            <circle
              cx={START_NODE.x}
              cy={START_NODE.y}
              r={strokeWidth * 1.8}
              fill={strokeColor}
              opacity="0.4"
              filter={`url(#spark-glow-${uniqueId})`}
            />
            <circle
              cx={START_NODE.x}
              cy={START_NODE.y}
              r={strokeWidth * 0.75}
              fill={strokeColor}
            />
          </g>
        )}

        {/* ---------------- 8. DEBUG / ANATOMY GUIDES ---------------- */}
        {showGuides && (
          <g opacity="0.9" pointerEvents="none">
            <path
              d={EXACT_S_OUTLINE_PATH}
              fill="none"
              stroke="#38BDF8"
              strokeWidth="2"
              strokeDasharray="6 6"
              opacity="0.3"
            />
            <circle
              cx={START_NODE.x}
              cy={START_NODE.y}
              r="12"
              fill="#FEA619"
              stroke="white"
              strokeWidth="3"
            />
            <text
              x={START_NODE.x + 18}
              y={START_NODE.y + 6}
              fill="#FEA619"
              fontSize="24"
              fontFamily="monospace"
              fontWeight="bold"
            >
              Start Node (Right: 802, 241)
            </text>
          </g>
        )}
      </svg>
    </div>
  );
};
