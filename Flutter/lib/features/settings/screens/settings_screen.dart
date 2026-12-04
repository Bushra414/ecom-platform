import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/storage/token_storage.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/theme_provider.dart';

class DealNotificationsNotifier extends StateNotifier<bool> {
  final TokenStorage _storage;

  DealNotificationsNotifier(this._storage)
      : super(_storage.getDealNotificationsEnabled());

  Future<void> setEnabled(bool enabled) async {
    if (state == enabled) return;
    await _storage.setDealNotificationsEnabled(enabled);
    state = enabled;
  }

  Future<void> toggle() => setEnabled(!state);
}

final dealNotificationsEnabledProvider =
    StateNotifierProvider<DealNotificationsNotifier, bool>((ref) {
  final storage = ref.watch(sharedPreferencesProvider);
  return DealNotificationsNotifier(storage);
});

class SettingsScreen extends ConsumerWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final themeMode = ref.watch(themeModeProvider);
    final isDarkTheme = themeMode == ThemeMode.dark;
    final alertsEnabled = ref.watch(dealNotificationsEnabledProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.settingsTitle),
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
          children: [
            _SectionLabel(label: strings.preferencesSection, color: mutedColor),
            const SizedBox(height: 8),
            Material(
              color: cardColor,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: borderColor),
              ),
              clipBehavior: Clip.antiAlias,
              child: Column(
                children: [
                  // Language Selector
                  Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        _SettingIcon(
                          icon: Icons.language_rounded,
                          isDark: isDark,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            strings.languageSetting,
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w700,
                              color: titleColor,
                            ),
                          ),
                        ),
                        _SegmentedPill(
                          isDark: isDark,
                          leftLabel: strings.arabicOption,
                          rightLabel: strings.englishOption,
                          isLeftSelected: isAr,
                          onSelectLeft: () => ref
                              .read(localeProvider.notifier)
                              .setLocale('ar'),
                          onSelectRight: () => ref
                              .read(localeProvider.notifier)
                              .setLocale('en'),
                        ),
                      ],
                    ),
                  ),
                  Divider(height: 1, color: borderColor),

                  // Appearance (Light / Dark) Selector
                  Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        _SettingIcon(
                          icon: isDarkTheme
                              ? Icons.dark_mode_rounded
                              : Icons.light_mode_rounded,
                          isDark: isDark,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            strings.appearanceSetting,
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w700,
                              color: titleColor,
                            ),
                          ),
                        ),
                        _SegmentedPill(
                          isDark: isDark,
                          leftLabel: strings.lightMode,
                          rightLabel: strings.darkMode,
                          isLeftSelected: !isDarkTheme,
                          onSelectLeft: () => ref
                              .read(themeModeProvider.notifier)
                              .setThemeMode(ThemeMode.light),
                          onSelectRight: () => ref
                              .read(themeModeProvider.notifier)
                              .setThemeMode(ThemeMode.dark),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 22),
            _SectionLabel(label: strings.shoppingSection, color: mutedColor),
            const SizedBox(height: 8),
            Material(
              color: cardColor,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: borderColor),
              ),
              clipBehavior: Clip.antiAlias,
              child: Column(
                children: [
                  ListTile(
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 4,
                    ),
                    leading: _SettingIcon(
                      icon: Icons.location_on_outlined,
                      isDark: isDark,
                    ),
                    title: Text(
                      strings.addresses,
                      style: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: titleColor,
                      ),
                    ),
                    subtitle: Text(
                      isAr
                          ? 'تحديد مواقع التوصيل عبر خرائط جوجل'
                          : 'Manage delivery locations on Google Maps',
                      style: TextStyle(fontSize: 12, color: mutedColor),
                    ),
                    trailing: Icon(
                      Icons.chevron_right_rounded,
                      color: mutedColor,
                    ),
                    onTap: () => context.push('/addresses'),
                  ),
                  Divider(height: 1, color: borderColor),
                  SwitchListTile(
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 4,
                    ),
                    secondary: _SettingIcon(
                      icon: Icons.notifications_active_outlined,
                      isDark: isDark,
                    ),
                    title: Text(
                      strings.dealNotifications,
                      style: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: titleColor,
                      ),
                    ),
                    subtitle: Text(
                      strings.dealNotificationsSubtitle,
                      style: TextStyle(fontSize: 11.5, color: mutedColor),
                    ),
                    value: alertsEnabled,
                    activeThumbColor: AppColors.primary,
                    activeTrackColor: AppColors.accent,
                    onChanged: (val) => ref
                        .read(dealNotificationsEnabledProvider.notifier)
                        .setEnabled(val),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 22),
            _SectionLabel(label: strings.aboutSection, color: mutedColor),
            const SizedBox(height: 8),
            Material(
              color: cardColor,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: borderColor),
              ),
              clipBehavior: Clip.antiAlias,
              child: ListTile(
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 4,
                ),
                leading: _SettingIcon(
                  icon: Icons.info_outline_rounded,
                  isDark: isDark,
                ),
                title: Text(
                  strings.appVersion,
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w700,
                    color: titleColor,
                  ),
                ),
                trailing: Text(
                  '1.0.0',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: mutedColor,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SectionLabel extends StatelessWidget {
  final String label;
  final Color color;

  const _SectionLabel({required this.label, required this.color});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12.5,
          fontWeight: FontWeight.w800,
          color: color,
        ),
      ),
    );
  }
}

class _SettingIcon extends StatelessWidget {
  final IconData icon;
  final bool isDark;

  const _SettingIcon({required this.icon, required this.isDark});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 38,
      height: 38,
      decoration: BoxDecoration(
        color: isDark
            ? AppColors.surfaceDark
            : AppColors.accent.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Icon(
        icon,
        size: 20,
        color: isDark ? AppColors.accent : AppColors.primary,
      ),
    );
  }
}

class _SegmentedPill extends StatelessWidget {
  final bool isDark;
  final String leftLabel;
  final String rightLabel;
  final bool isLeftSelected;
  final VoidCallback onSelectLeft;
  final VoidCallback onSelectRight;

  const _SegmentedPill({
    required this.isDark,
    required this.leftLabel,
    required this.rightLabel,
    required this.isLeftSelected,
    required this.onSelectLeft,
    required this.onSelectRight,
  });

  @override
  Widget build(BuildContext context) {
    final trackColor =
        isDark ? AppColors.surfaceDark : AppColors.neutralSubtle;

    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: trackColor,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          _PillOption(
            label: leftLabel,
            isSelected: isLeftSelected,
            isDark: isDark,
            onTap: onSelectLeft,
          ),
          _PillOption(
            label: rightLabel,
            isSelected: !isLeftSelected,
            isDark: isDark,
            onTap: onSelectRight,
          ),
        ],
      ),
    );
  }
}

class _PillOption extends StatelessWidget {
  final String label;
  final bool isSelected;
  final bool isDark;
  final VoidCallback onTap;

  const _PillOption({
    required this.label,
    required this.isSelected,
    required this.isDark,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected
              ? (isDark ? AppColors.accent : AppColors.primary)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: isSelected
                ? (isDark ? AppColors.primary : Colors.white)
                : (isDark ? AppColors.textMutedDark : AppColors.textMutedLight),
          ),
        ),
      ),
    );
  }
}
