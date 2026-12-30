import 'package:flutter/material.dart';

import 'app_colors.dart';

class ShaabyatiTokens extends ThemeExtension<ShaabyatiTokens> {
  final Color shellNeutral;
  final Color surfaceCanvas;
  final Color surfaceElevated;
  final Color surfaceSubtle;
  final Color surfaceContainer;
  final Color borderSubtle;
  final Color textPrimary;
  final Color textSecondary;
  final Color textMuted;
  final Color brandAccent;
  final Color brandAccentSoft;
  final Color brandAccentText;
  final Color onBrandAccent;
  final Color success;
  final Color successSoft;
  final Color error;

  final double space4;
  final double space8;
  final double space12;
  final double space16;
  final double space24;
  final double radiusSm;
  final double radiusMd;
  final double radiusLg;

  const ShaabyatiTokens({
    required this.shellNeutral,
    required this.surfaceCanvas,
    required this.surfaceElevated,
    required this.surfaceSubtle,
    required this.surfaceContainer,
    required this.borderSubtle,
    required this.textPrimary,
    required this.textSecondary,
    required this.textMuted,
    required this.brandAccent,
    required this.brandAccentSoft,
    required this.brandAccentText,
    required this.onBrandAccent,
    required this.success,
    required this.successSoft,
    required this.error,
    this.space4 = 4,
    this.space8 = 8,
    this.space12 = 12,
    this.space16 = 16,
    this.space24 = 24,
    this.radiusSm = 8,
    this.radiusMd = 12,
    this.radiusLg = 16,
  });

  static const light = ShaabyatiTokens(
    shellNeutral: Color(0xFFFFFFFF),
    surfaceCanvas: AppColors.lightBg,
    surfaceElevated: Colors.white,
    surfaceSubtle: Color(0xFFF1F5F9),
    surfaceContainer: Color(0xFFE2E8F0),
    borderSubtle: Color(0xFFE2E8F0),
    textPrimary: Color(0xFF0F172A),
    textSecondary: Color(0xFF475569),
    textMuted: Color(0xFF64748B),
    brandAccent: AppColors.accent,
    brandAccentSoft: Color(0x1FF59E0B),
    brandAccentText: Color(0xFFB45309),
    onBrandAccent: AppColors.onAccent,
    success: AppColors.success,
    successSoft: Color(0x1F10B981),
    error: AppColors.error,
  );

  static const dark = ShaabyatiTokens(
    shellNeutral: AppColors.shellNeutral,
    surfaceCanvas: AppColors.darkBg,
    surfaceElevated: AppColors.darkSurface,
    surfaceSubtle: AppColors.darkBg,
    surfaceContainer: AppColors.darkContainer,
    borderSubtle: AppColors.darkContainer,
    textPrimary: Color(0xFFF8FAFC),
    textSecondary: Color(0xFF94A3B8),
    textMuted: Color(0xFF64748B),
    brandAccent: AppColors.accent,
    brandAccentSoft: Color(0x26F59E0B),
    brandAccentText: AppColors.warmAccent,
    onBrandAccent: AppColors.onAccent,
    success: AppColors.success,
    successSoft: Color(0x2610B981),
    error: AppColors.error,
  );

  @override
  ShaabyatiTokens copyWith({
    Color? shellNeutral,
    Color? surfaceCanvas,
    Color? surfaceElevated,
    Color? surfaceSubtle,
    Color? surfaceContainer,
    Color? borderSubtle,
    Color? textPrimary,
    Color? textSecondary,
    Color? textMuted,
    Color? brandAccent,
    Color? brandAccentSoft,
    Color? brandAccentText,
    Color? onBrandAccent,
    Color? success,
    Color? successSoft,
    Color? error,
  }) {
    return ShaabyatiTokens(
      shellNeutral: shellNeutral ?? this.shellNeutral,
      surfaceCanvas: surfaceCanvas ?? this.surfaceCanvas,
      surfaceElevated: surfaceElevated ?? this.surfaceElevated,
      surfaceSubtle: surfaceSubtle ?? this.surfaceSubtle,
      surfaceContainer: surfaceContainer ?? this.surfaceContainer,
      borderSubtle: borderSubtle ?? this.borderSubtle,
      textPrimary: textPrimary ?? this.textPrimary,
      textSecondary: textSecondary ?? this.textSecondary,
      textMuted: textMuted ?? this.textMuted,
      brandAccent: brandAccent ?? this.brandAccent,
      brandAccentSoft: brandAccentSoft ?? this.brandAccentSoft,
      brandAccentText: brandAccentText ?? this.brandAccentText,
      onBrandAccent: onBrandAccent ?? this.onBrandAccent,
      success: success ?? this.success,
      successSoft: successSoft ?? this.successSoft,
      error: error ?? this.error,
    );
  }

  @override
  ShaabyatiTokens lerp(ThemeExtension<ShaabyatiTokens>? other, double t) {
    if (other is! ShaabyatiTokens) return this;
    return ShaabyatiTokens(
      shellNeutral: Color.lerp(shellNeutral, other.shellNeutral, t)!,
      surfaceCanvas: Color.lerp(surfaceCanvas, other.surfaceCanvas, t)!,
      surfaceElevated: Color.lerp(surfaceElevated, other.surfaceElevated, t)!,
      surfaceSubtle: Color.lerp(surfaceSubtle, other.surfaceSubtle, t)!,
      surfaceContainer:
          Color.lerp(surfaceContainer, other.surfaceContainer, t)!,
      borderSubtle: Color.lerp(borderSubtle, other.borderSubtle, t)!,
      textPrimary: Color.lerp(textPrimary, other.textPrimary, t)!,
      textSecondary: Color.lerp(textSecondary, other.textSecondary, t)!,
      textMuted: Color.lerp(textMuted, other.textMuted, t)!,
      brandAccent: Color.lerp(brandAccent, other.brandAccent, t)!,
      brandAccentSoft: Color.lerp(brandAccentSoft, other.brandAccentSoft, t)!,
      brandAccentText: Color.lerp(brandAccentText, other.brandAccentText, t)!,
      onBrandAccent: Color.lerp(onBrandAccent, other.onBrandAccent, t)!,
      success: Color.lerp(success, other.success, t)!,
      successSoft: Color.lerp(successSoft, other.successSoft, t)!,
      error: Color.lerp(error, other.error, t)!,
    );
  }
}

extension ShaabyatiTokensContext on BuildContext {
  ShaabyatiTokens get tokens =>
      Theme.of(this).extension<ShaabyatiTokens>() ?? ShaabyatiTokens.light;
}
