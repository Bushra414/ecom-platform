import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/theme/theme_provider.dart';
import '../../../core/widgets/server_url_dialog.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../auth/providers/auth_provider.dart';
import '../../merchant/providers/merchant_context_provider.dart';

class MerchantMoreTab extends ConsumerWidget {
  const MerchantMoreTab({super.key, required this.strings});

  final AppStrings strings;

  Future<void> _selectLanguage(WidgetRef ref, String code) async {
    if (ref.read(localeProvider).languageCode == code) return;
    await ref.read(localeProvider.notifier).setLocale(code);
    await ref.read(authProvider.notifier).syncLocaleToServer(code);
  }

  Future<void> _confirmSignOut(BuildContext context, WidgetRef ref) async {
    final tokens = context.tokens;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        backgroundColor: tokens.surfaceElevated,
        title: Text(strings.signOut),
        content: Text(strings.signOutConfirm),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(false),
            child: Text(strings.cancelButton),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(true),
            style: TextButton.styleFrom(foregroundColor: tokens.statusError),
            child: Text(strings.signOut),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await ref.read(authProvider.notifier).logout();
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final user = ref.watch(authProvider).user;
    final themeMode = ref.watch(themeModeProvider);
    final apiUrl = ref.watch(apiBaseUrlProvider);
    final ctxState = ref.watch(merchantContextProvider);

    return ListView(
      padding: EdgeInsets.all(tokens.space16),
      children: [
        Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 26,
                backgroundColor: tokens.brandAccentSoft,
                child: Text(
                  (user?.name.isNotEmpty == true ? user!.name[0] : 'M')
                      .toUpperCase(),
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                    color: tokens.brandAccentText,
                  ),
                ),
              ),
              SizedBox(width: tokens.space12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.name ?? strings.brandName,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: tokens.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user?.phone ?? user?.email ?? '',
                      style: TextStyle(fontSize: 13, color: tokens.textMuted),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space12),
        Material(
          color: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          clipBehavior: Clip.antiAlias,
          child: Column(
            children: [
              ListTile(
                key: const ValueKey<String>('more-onboarding-tile'),
                leading: Icon(
                  Icons.verified_user_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.onboardingHubTitle),
                subtitle: Text(
                  ctxState.activeBusiness != null
                      ? strings.verificationLabel(
                          ctxState.activeBusiness!.verificationStatus,
                        )
                      : strings.setupBusinessCta,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/onboarding'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-stores-tile'),
                leading: Icon(
                  Icons.storefront_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.manageStoresTitle),
                subtitle: Text(
                  ctxState.activeStore?.localizedName(strings.isAr) ??
                      strings.allStores,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/stores'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-negotiations-tile'),
                leading: Icon(
                  Icons.chat_bubble_outline_rounded,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.negotiationsTitle),
                subtitle: Text(
                  strings.negotiationsSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/negotiations'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-disputes-tile'),
                leading: Icon(
                  Icons.gavel_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.disputesTitle),
                subtitle: Text(
                  strings.disputesSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/disputes'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-analytics-tile'),
                leading: Icon(
                  Icons.bar_chart_rounded,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.analyticsTitle),
                subtitle: Text(
                  strings.analyticsSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/analytics'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-team-tile'),
                leading: Icon(
                  Icons.groups_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.teamTitle),
                subtitle: Text(
                  strings.teamSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/team'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-account-tile'),
                leading: Icon(
                  Icons.manage_accounts_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.accountSecurityTitle),
                subtitle: Text(
                  strings.accountSecuritySubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/settings/account'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-support-tile'),
                leading: Icon(
                  Icons.support_agent_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.supportTitle),
                subtitle: Text(
                  strings.supportSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/support'),
              ),
              Divider(height: 1, color: tokens.borderSubtle),
              ListTile(
                key: const ValueKey<String>('more-notifications-tile'),
                leading: Icon(
                  Icons.notifications_outlined,
                  color: tokens.brandAccentText,
                ),
                title: Text(strings.notificationsTitle),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push('/notifications'),
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space12),
        Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    strings.languageLabel,
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: tokens.textPrimary,
                    ),
                  ),
                  Row(
                    children: [
                      _SegmentPill(
                        label: 'English',
                        selected: !strings.isAr,
                        onTap: () => _selectLanguage(ref, 'en'),
                      ),
                      const SizedBox(width: 6),
                      _SegmentPill(
                        label: 'العربية',
                        selected: strings.isAr,
                        onTap: () => _selectLanguage(ref, 'ar'),
                      ),
                    ],
                  ),
                ],
              ),
              SizedBox(height: tokens.space16),
              Text(
                strings.appearanceLabel,
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space8),
              Row(
                children: [
                  Expanded(
                    child: _SegmentPill(
                      label: strings.lightTheme,
                      selected: themeMode == ThemeMode.light,
                      onTap: () => ref
                          .read(themeModeProvider.notifier)
                          .setThemeMode(ThemeMode.light),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _SegmentPill(
                      label: strings.darkTheme,
                      selected: themeMode == ThemeMode.dark,
                      onTap: () => ref
                          .read(themeModeProvider.notifier)
                          .setThemeMode(ThemeMode.dark),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _SegmentPill(
                      label: strings.systemTheme,
                      selected: themeMode == ThemeMode.system,
                      onTap: () => ref
                          .read(themeModeProvider.notifier)
                          .setThemeMode(ThemeMode.system),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space12),
        Material(
          color: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          clipBehavior: Clip.antiAlias,
          child: ListTile(
            key: const ValueKey<String>('more-server-url-tile'),
            leading: Icon(Icons.dns_outlined, color: tokens.textMuted),
            title: Text(strings.serverUrlLabel),
            subtitle: Text(
              apiUrl,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 12, color: tokens.textMuted),
            ),
            trailing: const Icon(Icons.edit_outlined, size: 18),
            onTap: () => showServerUrlDialog(
              context: context,
              ref: ref,
              strings: strings,
            ),
          ),
        ),
        SizedBox(height: tokens.space12),
        Material(
          color: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          clipBehavior: Clip.antiAlias,
          child: ListTile(
            key: const ValueKey<String>('more-sign-out-tile'),
            leading: Icon(Icons.logout_rounded, color: tokens.statusError),
            title: Text(
              strings.signOut,
              style: TextStyle(
                color: tokens.statusError,
                fontWeight: FontWeight.w700,
              ),
            ),
            onTap: () => _confirmSignOut(context, ref),
          ),
        ),
        SizedBox(height: tokens.space24),
        Center(
          child: Text(
            strings.appVersion,
            style: TextStyle(fontSize: 12, color: tokens.textMuted),
          ),
        ),
      ],
    );
  }
}

class _SegmentPill extends StatelessWidget {
  const _SegmentPill({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusSm),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: selected ? tokens.brandAccentSoft : tokens.surfaceSubtle,
          borderRadius: BorderRadius.circular(tokens.radiusSm),
          border: Border.all(
            color: selected
                ? tokens.brandAccent.withValues(alpha: 0.45)
                : tokens.borderSubtle,
          ),
        ),
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
            color: selected ? tokens.brandAccentText : tokens.textSecondary,
          ),
        ),
      ),
    );
  }
}
