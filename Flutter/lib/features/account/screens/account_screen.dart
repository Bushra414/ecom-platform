import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/notifications/push_notification_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/theme/theme_provider.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';
import '../../home/providers/home_provider.dart';
import '../../settings/screens/settings_screen.dart';
import '../widgets/account_sheets.dart';

class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  Future<void> _selectLanguage(WidgetRef ref, String code) async {
    if (ref.read(localeProvider).languageCode == code) return;
    await ref.read(localeProvider.notifier).setLocale(code);
    if (ref.read(authProvider).isAuthenticated) {
      await ref.read(authProvider.notifier).syncLocaleToServer(code);
    }
  }

  Future<void> _confirmSignOut(
    BuildContext context,
    WidgetRef ref,
    AppStrings strings,
  ) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(strings.signOutConfirmTitle),
        content: Text(strings.signOutConfirmMessage),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(strings.cancel),
          ),
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: TextButton.styleFrom(foregroundColor: AppColors.error),
            child: Text(strings.logoutButton),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await ref.read(authProvider.notifier).logout();
      if (context.mounted) {
        context.go('/login');
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final themeMode = ref.watch(themeModeProvider);
    final alertsEnabled = ref.watch(dealNotificationsEnabledProvider);
    final selectedLocationLabel =
        ref.watch(selectedLocationProvider).displayLabel(isAr).trim();

    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = tokens.surfaceCanvas;
    final cardColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final titleColor = tokens.textPrimary;
    final mutedColor = tokens.textMuted;

    final user = authState.user;
    final isAuthenticated = authState.isAuthenticated && user != null;

    return Material(
      color: bgColor,
      child: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
          children: [
            if (isAuthenticated)
              _ProfileHeaderCard(
                user: user,
                isDark: isDark,
                cardColor: cardColor,
                borderColor: borderColor,
                titleColor: titleColor,
                mutedColor: mutedColor,
                onEdit: () => showEditProfileSheet(
                  context: context,
                  ref: ref,
                  user: user,
                  strings: strings,
                ),
              )
            else
              _GuestHeaderCard(
                strings: strings,
                isDark: isDark,
                cardColor: cardColor,
                borderColor: borderColor,
                titleColor: titleColor,
                mutedColor: mutedColor,
                onSignIn: () => context.go('/login'),
              ),

            const SizedBox(height: 12),

            // 2-Column Quick Actions: My Orders & My Wishlist
            Row(
              children: [
                Expanded(
                  child: _QuickActionCard(
                    title: strings.myOrders,
                    icons: const [
                      Icons.shopping_bag_outlined,
                      Icons.local_shipping_outlined,
                      Icons.inventory_2_outlined,
                      Icons.receipt_long_outlined,
                    ],
                    isDark: isDark,
                    cardColor: cardColor,
                    borderColor: borderColor,
                    titleColor: titleColor,
                    onTap: () =>
                        ref.read(activeNavIndexProvider.notifier).state = 3,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _QuickActionCard(
                    title: strings.myWishlist,
                    icons: const [
                      Icons.favorite_border_rounded,
                      Icons.devices_other_outlined,
                      Icons.checkroom_outlined,
                      Icons.watch_outlined,
                    ],
                    isDark: isDark,
                    cardColor: cardColor,
                    borderColor: borderColor,
                    titleColor: titleColor,
                    onTap: () => context.push('/wishlist'),
                  ),
                ),
              ],
            ),

            const SizedBox(height: 12),

            // Local Commercial Districts Compare Promo Card
            _ComparePromoCard(
              strings: strings,
              isDark: isDark,
              cardColor: cardColor,
              borderColor: borderColor,
              titleColor: titleColor,
              mutedColor: mutedColor,
              onBrowseMarkets: () => context.push('/markets'),
            ),

            const SizedBox(height: 12),

            // Menu Group 1: Shopping & Language
            _SectionCard(
              cardColor: cardColor,
              borderColor: borderColor,
              isDark: isDark,
              child: Column(
                children: [
                  _AccountMenuRow(
                    icon: Icons.location_on_outlined,
                    title: strings.addresses,
                    subtitle: selectedLocationLabel.isNotEmpty
                        ? selectedLocationLabel
                        : null,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                    onTap: () => context.push('/addresses'),
                  ),
                  _MenuDivider(color: borderColor),
                  _AccountMenuRow(
                    icon: Icons.assignment_return_outlined,
                    title: strings.returnsLabel,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                    onTap: () =>
                        ref.read(activeNavIndexProvider.notifier).state = 3,
                  ),
                  _MenuDivider(color: borderColor),
                  _AccountMenuRow(
                    icon: Icons.forum_outlined,
                    title: strings.negotiationsTitle,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                    onTap: () => context.push('/negotiations'),
                  ),
                  _MenuDivider(color: borderColor),
                  // Language Inline Toggle
                  Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 11,
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.translate_rounded,
                          size: 22,
                          color: mutedColor,
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Text(
                            strings.languageSetting,
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w500,
                              color: titleColor,
                            ),
                          ),
                        ),
                        _LanguageTogglePill(
                          isDark: isDark,
                          isAr: isAr,
                          onSelectEn: () => _selectLanguage(ref, 'en'),
                          onSelectAr: () => _selectLanguage(ref, 'ar'),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 12),

            // Menu Group 2: Appearance & Notifications
            _SectionCard(
              cardColor: cardColor,
              borderColor: borderColor,
              isDark: isDark,
              child: Column(
                children: [
                  _AppearanceSelectorRow(
                    strings: strings,
                    themeMode: themeMode,
                    isDark: isDark,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                    onSelectMode: (mode) =>
                        ref.read(themeModeProvider.notifier).setThemeMode(mode),
                  ),
                  _MenuDivider(color: borderColor),
                  _AccountMenuRow(
                    icon: Icons.notifications_none_rounded,
                    title: strings.notificationsLabel,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                    trailing: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Switch.adaptive(
                          value: alertsEnabled,
                          activeThumbColor: AppColors.primary,
                          activeTrackColor: AppColors.accent,
                          onChanged: (val) async {
                            await ref
                                .read(dealNotificationsEnabledProvider.notifier)
                                .setEnabled(val);
                            if (isAuthenticated) {
                              final push =
                                  ref.read(pushNotificationServiceProvider);
                              if (val) {
                                await push.registerCurrentDevice(
                                  locale: ref.read(localeProvider).languageCode,
                                );
                              } else {
                                await push.unregisterCurrentDevice();
                              }
                            }
                          },
                        ),
                      ],
                    ),
                    onTap: () async {
                      final next = !alertsEnabled;
                      await ref
                          .read(dealNotificationsEnabledProvider.notifier)
                          .setEnabled(next);
                      if (isAuthenticated) {
                        final push = ref.read(pushNotificationServiceProvider);
                        if (next) {
                          await push.registerCurrentDevice(
                            locale: ref.read(localeProvider).languageCode,
                          );
                        } else {
                          await push.unregisterCurrentDevice();
                        }
                      }
                    },
                  ),
                ],
              ),
            ),

            if (isAuthenticated) ...[
              const SizedBox(height: 12),
              // Menu Group 3: Account Security & Sign Out
              _SectionCard(
                cardColor: cardColor,
                borderColor: borderColor,
                isDark: isDark,
                child: Column(
                  children: [
                    _AccountMenuRow(
                      icon: Icons.admin_panel_settings_outlined,
                      title: strings.accountSecurity,
                      titleColor: titleColor,
                      mutedColor: mutedColor,
                      onTap: () => showChangePasswordSheet(
                        context: context,
                        strings: strings,
                      ),
                    ),
                    _MenuDivider(color: borderColor),
                    _AccountMenuRow(
                      icon: Icons.delete_forever_outlined,
                      iconColor: AppColors.error,
                      title: isAr ? 'حذف الحساب نهائياً' : 'Delete Account',
                      titleColor: AppColors.error,
                      mutedColor: mutedColor,
                      onTap: () => showDeleteAccountSheet(
                        context: context,
                        isAr: isAr,
                      ),
                    ),
                    _MenuDivider(color: borderColor),
                    _AccountMenuRow(
                      icon: Icons.logout_rounded,
                      iconColor: AppColors.error,
                      title: strings.logoutButton,
                      titleColor: AppColors.error,
                      mutedColor: mutedColor,
                      onTap: () => _confirmSignOut(context, ref, strings),
                    ),
                  ],
                ),
              ),
            ],

            const SizedBox(height: 16),
            Center(
              child: Text(
                '${strings.versionLabel} 1.0.0',
                style: TextStyle(
                  fontSize: 11.5,
                  color: mutedColor.withValues(alpha: 0.8),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ProfileHeaderCard extends StatelessWidget {
  final UserModel user;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;
  final VoidCallback onEdit;

  const _ProfileHeaderCard({
    required this.user,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
    required this.onEdit,
  });

  double get _profileCompletion {
    var score = 0.4;
    if (user.email != null && user.email!.isNotEmpty) score += 0.3;
    if (user.phone != null && user.phone!.isNotEmpty) score += 0.3;
    return score.clamp(0.0, 1.0);
  }

  @override
  Widget build(BuildContext context) {
    final initial = user.name.trim().isNotEmpty
        ? user.name.trim().substring(0, 1).toUpperCase()
        : 'S';
    final subtitle = (user.email != null && user.email!.isNotEmpty)
        ? user.email!
        : (user.phone ?? '');

    return _SectionCard(
      cardColor: cardColor,
      borderColor: borderColor,
      isDark: isDark,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Container(
              width: 52,
              height: 52,
              decoration: BoxDecoration(
                color: context.tokens.surfaceSubtle,
                shape: BoxShape.circle,
                border: Border.all(color: borderColor),
              ),
              alignment: Alignment.center,
              child: Text(
                initial,
                style: TextStyle(
                  fontSize: 21,
                  fontWeight: FontWeight.w800,
                  color: titleColor,
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    user.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                  if (subtitle.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textDirection: TextDirection.ltr,
                      style: TextStyle(
                        fontSize: 13,
                        color: mutedColor,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(width: 10),
            ShaabyatiPressable(
              key: const ValueKey<String>('account-edit-profile-btn'),
              semanticLabel:
                  Localizations.maybeLocaleOf(context)?.languageCode == 'ar'
                      ? 'تعديل الملف الشخصي'
                      : 'Edit Profile',
              excludeChildSemantics: true,
              minTouchTarget: true,
              borderRadius: BorderRadius.circular(24),
              onPressed: onEdit,
              child: SizedBox(
                width: 48,
                height: 48,
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    SizedBox(
                      width: 40,
                      height: 40,
                      child: CircularProgressIndicator(
                        value: _profileCompletion,
                        strokeWidth: 2.2,
                        backgroundColor: borderColor,
                        valueColor: AlwaysStoppedAnimation<Color>(
                          context.tokens.brandAccentText,
                        ),
                      ),
                    ),
                    Icon(
                      Icons.edit_outlined,
                      size: 18,
                      color: context.tokens.brandAccentText,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _GuestHeaderCard extends StatelessWidget {
  final AppStrings strings;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;
  final VoidCallback onSignIn;

  const _GuestHeaderCard({
    required this.strings,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
    required this.onSignIn,
  });

  @override
  Widget build(BuildContext context) {
    return _SectionCard(
      cardColor: cardColor,
      borderColor: borderColor,
      isDark: isDark,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    color: AppColors.accent.withValues(alpha: 0.16),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.person_outline_rounded,
                    size: 26,
                    color: AppColors.accentHover,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        strings.guestAccountTitle,
                        style: TextStyle(
                          fontSize: 16.5,
                          fontWeight: FontWeight.w800,
                          color: titleColor,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        strings.guestAccountSubtitle,
                        style: TextStyle(fontSize: 12.5, color: mutedColor),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              onPressed: onSignIn,
              style: ElevatedButton.styleFrom(
                minimumSize: const Size.fromHeight(46),
                backgroundColor: isDark ? AppColors.accent : AppColors.primary,
                foregroundColor: isDark ? AppColors.primary : Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                strings.signInButton,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  final String title;
  final List<IconData> icons;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final VoidCallback onTap;

  const _QuickActionCard({
    required this.title,
    required this.icons,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tileBg = isDark ? AppColors.surfaceDark : const Color(0xFFF3F4F6);
    final iconColor =
        isDark ? AppColors.textMutedDark : const Color(0xFF9CA3AF);

    return _SectionCard(
      cardColor: cardColor,
      borderColor: borderColor,
      isDark: isDark,
      child: ShaabyatiPressable(
        borderRadius: BorderRadius.circular(16),
        pressScale: 0.985,
        onPressed: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: TextStyle(
                  fontSize: 15.5,
                  fontWeight: FontWeight.w800,
                  color: titleColor,
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  for (var i = 0; i < icons.length; i++) ...[
                    Expanded(
                      child: AspectRatio(
                        aspectRatio: 0.78,
                        child: Container(
                          decoration: BoxDecoration(
                            color: tileBg,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Icon(
                            icons[i],
                            size: 20,
                            color: iconColor,
                          ),
                        ),
                      ),
                    ),
                    if (i < icons.length - 1) const SizedBox(width: 4),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ComparePromoCard extends StatelessWidget {
  final AppStrings strings;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;
  final VoidCallback onBrowseMarkets;

  const _ComparePromoCard({
    required this.strings,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
    required this.onBrowseMarkets,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return _SectionCard(
      cardColor: cardColor,
      borderColor: borderColor,
      isDark: isDark,
      child: Padding(
        padding: EdgeInsets.all(tokens.space16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              strings.promoCompareTitle,
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: titleColor,
              ),
            ),
            const SizedBox(height: 10),
            Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _PromoBullet(
                        text: strings.promoCompareBullet1,
                        mutedColor: mutedColor,
                      ),
                      const SizedBox(height: 8),
                      _PromoBullet(
                        text: strings.promoCompareBullet2,
                        mutedColor: mutedColor,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Container(
                  width: 84,
                  height: 92,
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                      colors: [AppColors.primary, AppColors.secondary],
                    ),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: borderColor),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.primary.withValues(alpha: 0.18),
                        blurRadius: 12,
                        offset: const Offset(0, 6),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.accent.withValues(alpha: 0.18),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.storefront_rounded,
                          color: AppColors.accent,
                          size: 26,
                        ),
                      ),
                      const SizedBox(height: 6),
                      const Text(
                        'شعبياتي',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              key: const ValueKey<String>('account-browse-markets-btn'),
              onPressed: onBrowseMarkets,
              style: ElevatedButton.styleFrom(
                backgroundColor: tokens.brandAccent,
                foregroundColor: tokens.brandPrimary,
                minimumSize: const Size.fromHeight(48),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                ),
                elevation: 0,
              ),
              child: Text(
                strings.browseMarketsCta,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PromoBullet extends StatelessWidget {
  final String text;
  final Color mutedColor;

  const _PromoBullet({required this.text, required this.mutedColor});

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 2),
          child: Icon(
            Icons.auto_awesome_rounded,
            size: 14,
            color: AppColors.accentHover,
          ),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 12.5,
              height: 1.35,
              color: mutedColor,
            ),
          ),
        ),
      ],
    );
  }
}

class _SectionCard extends StatelessWidget {
  final Color cardColor;
  final Color borderColor;
  final bool isDark;
  final Widget child;

  const _SectionCard({
    required this.cardColor,
    required this.borderColor,
    required this.isDark,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? borderColor : borderColor.withValues(alpha: 0.65),
        ),
        boxShadow: isDark
            ? null
            : [
                BoxShadow(
                  color: AppColors.primary.withValues(alpha: 0.03),
                  blurRadius: 10,
                  offset: const Offset(0, 3),
                ),
              ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Material(
        color: Colors.transparent,
        child: child,
      ),
    );
  }
}

class _AccountMenuRow extends StatelessWidget {
  final IconData icon;
  final Color? iconColor;
  final String title;
  final String? subtitle;
  final Color titleColor;
  final Color mutedColor;
  final Widget? trailing;
  final VoidCallback onTap;

  const _AccountMenuRow({
    required this.icon,
    this.iconColor,
    required this.title,
    this.subtitle,
    required this.titleColor,
    required this.mutedColor,
    this.trailing,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 54),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Row(
            children: [
              Icon(icon, size: 22, color: iconColor ?? mutedColor),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w500,
                        color: titleColor,
                      ),
                    ),
                    if (subtitle != null && subtitle!.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        subtitle!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          color: mutedColor,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              trailing ??
                  Icon(
                    Icons.chevron_right_rounded,
                    size: 20,
                    color: mutedColor,
                  ),
            ],
          ),
        ),
      ),
    );
  }
}

class _MenuDivider extends StatelessWidget {
  final Color color;

  const _MenuDivider({required this.color});

  @override
  Widget build(BuildContext context) {
    return Divider(
      height: 1,
      thickness: 1,
      indent: 52,
      color: color.withValues(alpha: 0.55),
    );
  }
}

class _LanguageTogglePill extends StatelessWidget {
  final bool isDark;
  final bool isAr;
  final VoidCallback onSelectEn;
  final VoidCallback onSelectAr;

  const _LanguageTogglePill({
    required this.isDark,
    required this.isAr,
    required this.onSelectEn,
    required this.onSelectAr,
  });

  @override
  Widget build(BuildContext context) {
    final trackColor =
        isDark ? AppColors.surfaceDark : const Color(0xFFF3F4F6);

    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: trackColor,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          _LangPillItem(
            label: 'English',
            selected: !isAr,
            isDark: isDark,
            onTap: onSelectEn,
          ),
          _LangPillItem(
            label: 'العربية',
            selected: isAr,
            isDark: isDark,
            onTap: onSelectAr,
          ),
        ],
      ),
    );
  }
}

class _LangPillItem extends StatelessWidget {
  final String label;
  final bool selected;
  final bool isDark;
  final VoidCallback onTap;

  const _LangPillItem({
    required this.label,
    required this.selected,
    required this.isDark,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: selected
              ? (isDark ? AppColors.cardDark : Colors.white)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(18),
          boxShadow: selected && !isDark
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.06),
                    blurRadius: 4,
                    offset: const Offset(0, 1),
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
            color: selected
                ? (isDark ? AppColors.textDark : AppColors.primary)
                : (isDark ? AppColors.textMutedDark : AppColors.textMutedLight),
          ),
        ),
      ),
    );
  }
}

class _AppearanceSelectorRow extends StatelessWidget {
  final AppStrings strings;
  final ThemeMode themeMode;
  final bool isDark;
  final Color titleColor;
  final Color mutedColor;
  final ValueChanged<ThemeMode> onSelectMode;

  const _AppearanceSelectorRow({
    required this.strings,
    required this.themeMode,
    required this.isDark,
    required this.titleColor,
    required this.mutedColor,
    required this.onSelectMode,
  });

  @override
  Widget build(BuildContext context) {
    final trackColor =
        isDark ? AppColors.surfaceDark : const Color(0xFFF3F4F6);
    final leadingIcon = switch (themeMode) {
      ThemeMode.light => Icons.light_mode_rounded,
      ThemeMode.dark => Icons.dark_mode_rounded,
      ThemeMode.system => Icons.brightness_auto_rounded,
    };

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(leadingIcon, size: 22, color: mutedColor),
              const SizedBox(width: 14),
              Expanded(
                child: Text(
                  strings.appearanceSetting,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w500,
                    color: titleColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(3),
            decoration: BoxDecoration(
              color: trackColor,
              borderRadius: BorderRadius.circular(20),
            ),
            child: Row(
              children: [
                Expanded(
                  child: _AppearanceOptionPill(
                    label: strings.lightMode,
                    selected: themeMode == ThemeMode.light,
                    isDark: isDark,
                    onTap: () => onSelectMode(ThemeMode.light),
                  ),
                ),
                Expanded(
                  child: _AppearanceOptionPill(
                    label: strings.darkMode,
                    selected: themeMode == ThemeMode.dark,
                    isDark: isDark,
                    onTap: () => onSelectMode(ThemeMode.dark),
                  ),
                ),
                Expanded(
                  child: _AppearanceOptionPill(
                    label: strings.systemMode,
                    selected: themeMode == ThemeMode.system,
                    isDark: isDark,
                    onTap: () => onSelectMode(ThemeMode.system),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _AppearanceOptionPill extends StatelessWidget {
  final String label;
  final bool selected;
  final bool isDark;
  final VoidCallback onTap;

  const _AppearanceOptionPill({
    required this.label,
    required this.selected,
    required this.isDark,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: selected
              ? (isDark ? AppColors.cardDark : Colors.white)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(18),
          boxShadow: selected && !isDark
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.06),
                    blurRadius: 4,
                    offset: const Offset(0, 1),
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
            color: selected
                ? (isDark ? AppColors.textDark : AppColors.primary)
                : (isDark ? AppColors.textMutedDark : AppColors.textMutedLight),
          ),
        ),
      ),
    );
  }
}
