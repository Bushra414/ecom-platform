import 'package:flutter/material.dart';

import 'app_colors.dart';

class ShaabyatiTokens extends ThemeExtension<ShaabyatiTokens> {
  final Color surfaceCanvas;
  final Color surfaceElevated;
  final Color surfaceSubtle;
  final Color borderSubtle;
  final Color textPrimary;
  final Color textSecondary;
  final Color textMuted;
  final Color brandAccentSoft;
  final Color brandAccentText;

  final double space8;
  final double space12;
  final double space16;
  final double space24;
  final double radiusSm;
  final double radiusMd;
  final double radiusLg;

  const ShaabyatiTokens({
    required this.surfaceCanvas,
    required this.surfaceElevated,
    required this.surfaceSubtle,
    required this.borderSubtle,
    required this.textPrimary,
    required this.textSecondary,
    required this.textMuted,
    required this.brandAccentSoft,
    required this.brandAccentText,
    this.space8 = 8,
    this.space12 = 12,
    this.space16 = 16,
    this.space24 = 24,
    this.radiusSm = 8,
    this.radiusMd = 12,
    this.radiusLg = 16,
  });

  static const light = ShaabyatiTokens(
    surfaceCanvas: AppColors.lightBg,
    surfaceElevated: Colors.white,
    surfaceSubtle: Color(0xFFF1F5F9),
    borderSubtle: Color(0xFFE2E8F0),
    textPrimary: Color(0xFF0F172A),
    textSecondary: Color(0xFF475569),
    textMuted: Color(0xFF64748B),
    brandAccentSoft: Color(0x1FFEA619),
    brandAccentText: Color(0xFFB45309),
  );

  static const dark = ShaabyatiTokens(
    surfaceCanvas: AppColors.darkBg,
    surfaceElevated: AppColors.secondaryNavy,
    surfaceSubtle: Color(0xFF0F1D33),
    borderSubtle: Color(0xFF233554),
    textPrimary: Color(0xFFF8FAFC),
    textSecondary: Color(0xFFCBD5E1),
    textMuted: Color(0xFF94A3B8),
    brandAccentSoft: Color(0x24FEA619),
    brandAccentText: AppColors.accent,
  );

  @override
  ShaabyatiTokens copyWith({
    Color? surfaceCanvas,
    Color? surfaceElevated,
    Color? surfaceSubtle,
    Color? borderSubtle,
    Color? textPrimary,
    Color? textSecondary,
    Color? textMuted,
    Color? brandAccentSoft,
    Color? brandAccentText,
  }) {
    return ShaabyatiTokens(
      surfaceCanvas: surfaceCanvas ?? this.surfaceCanvas,
      surfaceElevated: surfaceElevated ?? this.surfaceElevated,
      surfaceSubtle: surfaceSubtle ?? this.surfaceSubtle,
      borderSubtle: borderSubtle ?? this.borderSubtle,
      textPrimary: textPrimary ?? this.textPrimary,
      textSecondary: textSecondary ?? this.textSecondary,
      textMuted: textMuted ?? this.textMuted,
      brandAccentSoft: brandAccentSoft ?? this.brandAccentSoft,
      brandAccentText: brandAccentText ?? this.brandAccentText,
    );
  }

  @override
  ShaabyatiTokens lerp(ThemeExtension<ShaabyatiTokens>? other, double t) {
    if (other is! ShaabyatiTokens) return this;
    return ShaabyatiTokens(
      surfaceCanvas: Color.lerp(surfaceCanvas, other.surfaceCanvas, t)!,
      surfaceElevated: Color.lerp(surfaceElevated, other.surfaceElevated, t)!,
      surfaceSubtle: Color.lerp(surfaceSubtle, other.surfaceSubtle, t)!,
      borderSubtle: Color.lerp(borderSubtle, other.borderSubtle, t)!,
      textPrimary: Color.lerp(textPrimary, other.textPrimary, t)!,
      textSecondary: Color.lerp(textSecondary, other.textSecondary, t)!,
      textMuted: Color.lerp(textMuted, other.textMuted, t)!,
      brandAccentSoft: Color.lerp(brandAccentSoft, other.brandAccentSoft, t)!,
      brandAccentText: Color.lerp(brandAccentText, other.brandAccentText, t)!,
    );
  }
}

extension ShaabyatiTokensContext on BuildContext {
  ShaabyatiTokens get tokens =>
      Theme.of(this).extension<ShaabyatiTokens>() ?? ShaabyatiTokens.light;
}
