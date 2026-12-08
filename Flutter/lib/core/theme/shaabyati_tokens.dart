import 'package:flutter/material.dart';

import 'app_colors.dart';

/// Semantic design tokens for the Shaabyati design system.
///
/// Mounted on [ThemeData.extensions] and accessed via `context.tokens`.
@immutable
class ShaabyatiTokens extends ThemeExtension<ShaabyatiTokens> {
  const ShaabyatiTokens({
    required this.surfaceCanvas,
    required this.surfaceElevated,
    required this.surfaceSubtle,
    required this.borderSubtle,
    required this.textPrimary,
    required this.textSecondary,
    required this.textMuted,
    required this.brandPrimary,
    required this.brandAccent,
    required this.brandAccentText,
    required this.brandAccentSoft,
    required this.focusRing,
    required this.statusSuccess,
    required this.statusWarning,
    required this.statusError,
    required this.statusInfo,
    required this.disabledOpacity,
    required this.space4,
    required this.space8,
    required this.space12,
    required this.space16,
    required this.space24,
    required this.space32,
    required this.radiusSm,
    required this.radiusMd,
    required this.radiusLg,
    required this.radiusXl,
    required this.durationPress,
    required this.durationStandard,
  });

  final Color surfaceCanvas;
  final Color surfaceElevated;
  final Color surfaceSubtle;
  final Color borderSubtle;
  final Color textPrimary;
  final Color textSecondary;
  final Color textMuted;
  final Color brandPrimary;
  final Color brandAccent;
  final Color brandAccentText;
  final Color brandAccentSoft;
  final Color focusRing;
  final Color statusSuccess;
  final Color statusWarning;
  final Color statusError;
  final Color statusInfo;
  final double disabledOpacity;

  final double space4;
  final double space8;
  final double space12;
  final double space16;
  final double space24;
  final double space32;

  final double radiusSm;
  final double radiusMd;
  final double radiusLg;
  final double radiusXl;

  final Duration durationPress;
  final Duration durationStandard;

  static const ShaabyatiTokens light = ShaabyatiTokens(
    surfaceCanvas: AppColors.backgroundLight,
    surfaceElevated: AppColors.surfaceLight,
    surfaceSubtle: AppColors.neutralSubtle,
    borderSubtle: AppColors.borderLight,
    textPrimary: AppColors.textLight,
    textSecondary: AppColors.secondary,
    textMuted: AppColors.textMutedLight,
    brandPrimary: AppColors.primary,
    brandAccent: AppColors.accent,
    brandAccentText: AppColors.accentTextLight,
    brandAccentSoft: AppColors.accentSoft,
    focusRing: AppColors.focusRing,
    statusSuccess: AppColors.success,
    statusWarning: AppColors.warning,
    statusError: AppColors.error,
    statusInfo: AppColors.info,
    disabledOpacity: 0.42,
    space4: 4,
    space8: 8,
    space12: 12,
    space16: 16,
    space24: 24,
    space32: 32,
    radiusSm: 8,
    radiusMd: 12,
    radiusLg: 16,
    radiusXl: 24,
    durationPress: Duration(milliseconds: 90),
    durationStandard: Duration(milliseconds: 220),
  );

  static const ShaabyatiTokens dark = ShaabyatiTokens(
    surfaceCanvas: AppColors.backgroundDark,
    surfaceElevated: AppColors.cardDark,
    surfaceSubtle: AppColors.surfaceDark,
    borderSubtle: AppColors.borderDark,
    textPrimary: AppColors.textDark,
    textSecondary: AppColors.textDark,
    textMuted: AppColors.textMutedDark,
    brandPrimary: AppColors.primary,
    brandAccent: AppColors.accent,
    brandAccentText: AppColors.accent,
    brandAccentSoft: Color(0xFF2B2212),
    focusRing: AppColors.focusRing,
    statusSuccess: AppColors.success,
    statusWarning: AppColors.warning,
    statusError: AppColors.error,
    statusInfo: AppColors.info,
    disabledOpacity: 0.42,
    space4: 4,
    space8: 8,
    space12: 12,
    space16: 16,
    space24: 24,
    space32: 32,
    radiusSm: 8,
    radiusMd: 12,
    radiusLg: 16,
    radiusXl: 24,
    durationPress: Duration(milliseconds: 90),
    durationStandard: Duration(milliseconds: 220),
  );

  static const ShaabyatiTokens highContrastLight = ShaabyatiTokens(
    surfaceCanvas: Colors.white,
    surfaceElevated: Colors.white,
    surfaceSubtle: AppColors.neutralSubtle,
    borderSubtle: Colors.black,
    textPrimary: Colors.black,
    textSecondary: Colors.black,
    textMuted: AppColors.primary,
    brandPrimary: Colors.black,
    brandAccent: AppColors.accent,
    brandAccentText: Color(0xFF6B3E00),
    brandAccentSoft: AppColors.accentSoft,
    focusRing: AppColors.focusRing,
    statusSuccess: Color(0xFF047857),
    statusWarning: Color(0xFF9A5B00),
    statusError: Color(0xFFB91C1C),
    statusInfo: Color(0xFF1D4ED8),
    disabledOpacity: 0.5,
    space4: 4,
    space8: 8,
    space12: 12,
    space16: 16,
    space24: 24,
    space32: 32,
    radiusSm: 8,
    radiusMd: 12,
    radiusLg: 16,
    radiusXl: 24,
    durationPress: Duration(milliseconds: 90),
    durationStandard: Duration(milliseconds: 220),
  );

  static const ShaabyatiTokens highContrastDark = ShaabyatiTokens(
    surfaceCanvas: Colors.black,
    surfaceElevated: AppColors.surfaceDark,
    surfaceSubtle: AppColors.cardDark,
    borderSubtle: Colors.white,
    textPrimary: Colors.white,
    textSecondary: Colors.white,
    textMuted: Color(0xFFE2E8F0),
    brandPrimary: Colors.black,
    brandAccent: AppColors.accent,
    brandAccentText: AppColors.accent,
    brandAccentSoft: Color(0xFF2B2212),
    focusRing: Colors.white,
    statusSuccess: Color(0xFF34D399),
    statusWarning: AppColors.accent,
    statusError: Color(0xFFF87171),
    statusInfo: Color(0xFF60A5FA),
    disabledOpacity: 0.5,
    space4: 4,
    space8: 8,
    space12: 12,
    space16: 16,
    space24: 24,
    space32: 32,
    radiusSm: 8,
    radiusMd: 12,
    radiusLg: 16,
    radiusXl: 24,
    durationPress: Duration(milliseconds: 90),
    durationStandard: Duration(milliseconds: 220),
  );

  /// Resolves [ShaabyatiTokens] from the nearest [Theme], falling back to
  /// brightness-matched defaults when rendered in an isolated harness.
  static ShaabyatiTokens of(BuildContext context) {
    final theme = Theme.of(context);
    final ext = theme.extension<ShaabyatiTokens>();
    if (ext != null) return ext;
    return theme.brightness == Brightness.dark ? dark : light;
  }

  @override
  ShaabyatiTokens copyWith({
    Color? surfaceCanvas,
    Color? surfaceElevated,
    Color? surfaceSubtle,
    Color? borderSubtle,
    Color? textPrimary,
    Color? textSecondary,
    Color? textMuted,
    Color? brandPrimary,
    Color? brandAccent,
    Color? brandAccentText,
    Color? brandAccentSoft,
    Color? focusRing,
    Color? statusSuccess,
    Color? statusWarning,
    Color? statusError,
    Color? statusInfo,
    double? disabledOpacity,
    double? space4,
    double? space8,
    double? space12,
    double? space16,
    double? space24,
    double? space32,
    double? radiusSm,
    double? radiusMd,
    double? radiusLg,
    double? radiusXl,
    Duration? durationPress,
    Duration? durationStandard,
  }) {
    return ShaabyatiTokens(
      surfaceCanvas: surfaceCanvas ?? this.surfaceCanvas,
      surfaceElevated: surfaceElevated ?? this.surfaceElevated,
      surfaceSubtle: surfaceSubtle ?? this.surfaceSubtle,
      borderSubtle: borderSubtle ?? this.borderSubtle,
      textPrimary: textPrimary ?? this.textPrimary,
      textSecondary: textSecondary ?? this.textSecondary,
      textMuted: textMuted ?? this.textMuted,
      brandPrimary: brandPrimary ?? this.brandPrimary,
      brandAccent: brandAccent ?? this.brandAccent,
      brandAccentText: brandAccentText ?? this.brandAccentText,
      brandAccentSoft: brandAccentSoft ?? this.brandAccentSoft,
      focusRing: focusRing ?? this.focusRing,
      statusSuccess: statusSuccess ?? this.statusSuccess,
      statusWarning: statusWarning ?? this.statusWarning,
      statusError: statusError ?? this.statusError,
      statusInfo: statusInfo ?? this.statusInfo,
      disabledOpacity: disabledOpacity ?? this.disabledOpacity,
      space4: space4 ?? this.space4,
      space8: space8 ?? this.space8,
      space12: space12 ?? this.space12,
      space16: space16 ?? this.space16,
      space24: space24 ?? this.space24,
      space32: space32 ?? this.space32,
      radiusSm: radiusSm ?? this.radiusSm,
      radiusMd: radiusMd ?? this.radiusMd,
      radiusLg: radiusLg ?? this.radiusLg,
      radiusXl: radiusXl ?? this.radiusXl,
      durationPress: durationPress ?? this.durationPress,
      durationStandard: durationStandard ?? this.durationStandard,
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
      brandPrimary: Color.lerp(brandPrimary, other.brandPrimary, t)!,
      brandAccent: Color.lerp(brandAccent, other.brandAccent, t)!,
      brandAccentText: Color.lerp(brandAccentText, other.brandAccentText, t)!,
      brandAccentSoft: Color.lerp(brandAccentSoft, other.brandAccentSoft, t)!,
      focusRing: Color.lerp(focusRing, other.focusRing, t)!,
      statusSuccess: Color.lerp(statusSuccess, other.statusSuccess, t)!,
      statusWarning: Color.lerp(statusWarning, other.statusWarning, t)!,
      statusError: Color.lerp(statusError, other.statusError, t)!,
      statusInfo: Color.lerp(statusInfo, other.statusInfo, t)!,
      disabledOpacity: t < 0.5 ? disabledOpacity : other.disabledOpacity,
      space4: space4,
      space8: space8,
      space12: space12,
      space16: space16,
      space24: space24,
      space32: space32,
      radiusSm: radiusSm,
      radiusMd: radiusMd,
      radiusLg: radiusLg,
      radiusXl: radiusXl,
      durationPress: t < 0.5 ? durationPress : other.durationPress,
      durationStandard: t < 0.5 ? durationStandard : other.durationStandard,
    );
  }
}

extension ShaabyatiTokensX on BuildContext {
  ShaabyatiTokens get tokens => ShaabyatiTokens.of(this);
}
