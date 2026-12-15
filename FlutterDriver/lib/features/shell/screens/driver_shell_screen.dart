import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/theme/theme_provider.dart';
import '../../../core/widgets/server_url_dialog.dart';
import '../../auth/providers/driver_auth_provider.dart';

class DriverShellScreen extends ConsumerStatefulWidget {
  const DriverShellScreen({super.key});

  @override
  ConsumerState<DriverShellScreen> createState() => _DriverShellScreenState();
}

class _DriverShellScreenState extends ConsumerState<DriverShellScreen> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.appTitle),
      ),
      body: IndexedStack(
        index: _index,
        children: [
          _DriverHomeTab(strings: strings),
          _PlaceholderTab(
            icon: Icons.local_shipping_outlined,
            title: strings.navDeliveries,
            subtitle: isAr
                ? 'ستُفعل المهام النشطة وسجل التوصيلات في المرحلتين الثانية والثالثة.'
                : 'Active deliveries and assignment history will unlock in Phases 2–3.',
          ),
          _PlaceholderTab(
            icon: Icons.account_balance_wallet_outlined,
            title: strings.navEarnings,
            subtitle: isAr
                ? 'ستُعرض الأرباح وتحصيل الكاش والتسويات في المرحلة الرابعة.'
                : 'Driver compensation, cash held, and reconciliation will unlock in Phase 4.',
          ),
          _PlaceholderTab(
            icon: Icons.notifications_outlined,
            title: strings.navNotifications,
            subtitle: isAr
                ? 'ستُفعّل تنبيهات المهام والتسويات في المرحلة الخامسة.'
                : 'Dispatch and verification notifications will unlock in Phase 5.',
          ),
          _DriverAccountTab(strings: strings),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.home_outlined),
            selectedIcon: const Icon(Icons.home_rounded),
            label: strings.navHome,
          ),
          NavigationDestination(
            icon: const Icon(Icons.local_shipping_outlined),
            selectedIcon: const Icon(Icons.local_shipping_rounded),
            label: strings.navDeliveries,
          ),
          NavigationDestination(
            icon: const Icon(Icons.account_balance_wallet_outlined),
            selectedIcon: const Icon(Icons.account_balance_wallet_rounded),
            label: strings.navEarnings,
          ),
          NavigationDestination(
            icon: const Icon(Icons.notifications_outlined),
            selectedIcon: const Icon(Icons.notifications_rounded),
            label: strings.navNotifications,
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline_rounded),
            selectedIcon: const Icon(Icons.person_rounded),
            label: strings.navAccount,
          ),
        ],
      ),
    );
  }
}

class _DriverHomeTab extends ConsumerWidget {
  const _DriverHomeTab({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final auth = ref.watch(driverAuthProvider);
    final driver = auth.driver;

    return RefreshIndicator(
      onRefresh: () => ref.read(driverAuthProvider.notifier).checkAuth(),
      child: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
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
                Text(
                  driver != null
                      ? driver.localizedName(strings.isAr)
                      : (auth.userName ?? strings.appTitle),
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  driver == null
                      ? strings.onboardingTitle
                      : (driver.canGoOnline
                          ? (strings.isAr
                              ? 'حسابك معتمد وجاهز للاستلام'
                              : 'Verified & Ready for Dispatch')
                          : strings.verificationPendingTitle),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: driver?.canGoOnline == true
                        ? AppColors.success
                        : AppColors.warning,
                  ),
                ),
                if (driver == null || !driver.canGoOnline) ...[
                  SizedBox(height: tokens.space12),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: () => context.push('/onboarding'),
                      child: Text(strings.completeOnboardingAction),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _DriverAccountTab extends ConsumerWidget {
  const _DriverAccountTab({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final auth = ref.watch(driverAuthProvider);
    final themeMode = ref.watch(themeModeProvider);
    final apiUrl = ref.watch(apiBaseUrlProvider);

    return ListView(
      padding: EdgeInsets.all(tokens.space16),
      children: [
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: Icon(Icons.verified_user_outlined, color: tokens.brandAccentText),
          title: Text(strings.onboardingTitle),
          subtitle: Text(auth.driver?.verificationStatus ?? 'incomplete'),
          trailing: const Icon(Icons.chevron_right_rounded),
          onTap: () => context.push('/onboarding'),
        ),
        SizedBox(height: tokens.space12),
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: const Icon(Icons.language_rounded),
          title: Text(strings.languageLabel),
          trailing: Text(strings.isAr ? 'العربية' : 'English'),
          onTap: () => ref
              .read(localeProvider.notifier)
              .setLocale(strings.isAr ? 'en' : 'ar'),
        ),
        SizedBox(height: tokens.space12),
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: const Icon(Icons.brightness_6_outlined),
          title: Text(strings.appearanceLabel),
          trailing: Text(themeMode.name),
          onTap: () {
            final next = switch (themeMode) {
              ThemeMode.system => ThemeMode.light,
              ThemeMode.light => ThemeMode.dark,
              ThemeMode.dark => ThemeMode.system,
            };
            ref.read(themeModeProvider.notifier).setThemeMode(next);
          },
        ),
        SizedBox(height: tokens.space12),
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: const Icon(Icons.dns_outlined),
          title: Text(strings.serverUrlLabel),
          subtitle: Text(apiUrl, maxLines: 1, overflow: TextOverflow.ellipsis),
          onTap: () =>
              showServerUrlDialog(context: context, ref: ref, strings: strings),
        ),
        SizedBox(height: tokens.space24),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: () => ref.read(driverAuthProvider.notifier).logout(),
            style: OutlinedButton.styleFrom(foregroundColor: AppColors.error),
            icon: const Icon(Icons.logout_rounded),
            label: Text(strings.signOut),
          ),
        ),
      ],
    );
  }
}

class _PlaceholderTab extends StatelessWidget {
  const _PlaceholderTab({
    required this.icon,
    required this.title,
    required this.subtitle,
  });

  final IconData icon;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 48, color: tokens.brandAccentText),
            SizedBox(height: tokens.space12),
            Text(
              title,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: tokens.textPrimary,
              ),
            ),
            SizedBox(height: tokens.space8),
            Text(
              subtitle,
              textAlign: TextAlign.center,
              style: TextStyle(color: tokens.textSecondary),
            ),
          ],
        ),
      ),
    );
  }
}
