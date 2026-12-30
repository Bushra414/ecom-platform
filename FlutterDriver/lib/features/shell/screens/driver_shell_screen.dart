import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/theme/theme_provider.dart';
import '../../../core/widgets/server_url_dialog.dart';
import '../../../core/widgets/shaabyati_captain_app_bar.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../auth/providers/driver_auth_provider.dart';
import '../../dispatch/providers/dispatch_provider.dart';
import '../../dispatch/screens/active_delivery_screen.dart';
import '../../dispatch/screens/deliveries_tab.dart';
import '../../dispatch/screens/driver_home_tab.dart';
import '../../earnings/screens/earnings_tab_screen.dart';

class DriverShellScreen extends ConsumerStatefulWidget {
  const DriverShellScreen({super.key});

  @override
  ConsumerState<DriverShellScreen> createState() => _DriverShellScreenState();
}

class _DriverShellScreenState extends ConsumerState<DriverShellScreen> {
  int _index = 0;
  DateTime? _lastBackPressAt;

  void _openNotificationsSheet(AppStrings strings) {
    context.push('/notifications');
  }

  void _handlePop(bool didPop, AppStrings strings) {
    if (didPop) return;
    if (_index != 0) {
      setState(() => _index = 0);
      return;
    }
    final now = DateTime.now();
    if (_lastBackPressAt == null ||
        now.difference(_lastBackPressAt!) > const Duration(seconds: 2)) {
      _lastBackPressAt = now;
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text(strings.pressBackAgainToExit),
            duration: const Duration(seconds: 2),
            behavior: SnackBarBehavior.floating,
          ),
        );
      return;
    }
    SystemNavigator.pop();
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final auth = ref.watch(driverAuthProvider);
    final driver = auth.driver;
    final hasActiveDelivery =
        ref.watch(activeDeliveryProvider).assignment != null ||
            ref.watch(driverDashboardProvider).valueOrNull?.activeAssignment !=
                null;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) => _handlePop(didPop, strings),
      child: Scaffold(
        backgroundColor: tokens.surfaceCanvas,
        appBar: ShaabyatiCaptainAppBar(
          strings: strings,
          driverName: driver?.localizedName(isAr) ?? auth.userName,
          photoUrl: driver?.photoUrl,
          onNotificationsTap: () => _openNotificationsSheet(strings),
          onAvatarTap: () => setState(() => _index = 4),
        ),
        body: IndexedStack(
          index: _index,
          children: [
            DriverHomeTab(
              strings: strings,
              onOpenActiveDelivery: () => setState(() => _index = 1),
              onOpenTrips: () => setState(() => _index = 2),
            ),
            ActiveDeliveryScreen(
              strings: strings,
              onBackToHome: () => setState(() => _index = 0),
            ),
            DeliveriesTab(strings: strings),
            EarningsTabScreen(strings: strings),
            _DriverAccountTab(strings: strings),
          ],
        ),
        bottomNavigationBar: Container(
          decoration: BoxDecoration(
            color: tokens.shellNeutral,
            border: Border(top: BorderSide(color: tokens.borderSubtle)),
          ),
          child: SafeArea(
            top: false,
            child: Padding(
              padding: EdgeInsets.symmetric(
                horizontal: tokens.space4,
                vertical: tokens.space8,
              ),
              child: Row(
                children: [
                  _NavTabItem(
                    key: const ValueKey<String>('nav-tab-home'),
                    icon: Icons.home_outlined,
                    selectedIcon: Icons.home_rounded,
                    label: strings.navHome,
                    selected: _index == 0,
                    onTap: () => setState(() => _index = 0),
                  ),
                  _NavTabItem(
                    key: const ValueKey<String>('nav-tab-active'),
                    icon: Icons.local_shipping_outlined,
                    selectedIcon: Icons.local_shipping_rounded,
                    label: strings.navActive,
                    selected: _index == 1,
                    showBadgeDot: hasActiveDelivery,
                    onTap: () => setState(() => _index = 1),
                  ),
                  _NavTabItem(
                    key: const ValueKey<String>('nav-tab-trips'),
                    icon: Icons.route_outlined,
                    selectedIcon: Icons.route_rounded,
                    label: strings.navTrips,
                    selected: _index == 2,
                    onTap: () => setState(() => _index = 2),
                  ),
                  _NavTabItem(
                    key: const ValueKey<String>('nav-tab-wallet'),
                    icon: Icons.account_balance_wallet_outlined,
                    selectedIcon: Icons.account_balance_wallet_rounded,
                    label: strings.navWallet,
                    selected: _index == 3,
                    onTap: () => setState(() => _index = 3),
                  ),
                  _NavTabItem(
                    key: const ValueKey<String>('nav-tab-profile'),
                    icon: Icons.person_outline_rounded,
                    selectedIcon: Icons.person_rounded,
                    label: strings.navProfile,
                    selected: _index == 4,
                    onTap: () => setState(() => _index = 4),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _NavTabItem extends StatelessWidget {
  const _NavTabItem({
    super.key,
    required this.icon,
    required this.selectedIcon,
    required this.label,
    required this.selected,
    required this.onTap,
    this.showBadgeDot = false,
  });

  final IconData icon;
  final IconData selectedIcon;
  final String label;
  final bool selected;
  final VoidCallback onTap;
  final bool showBadgeDot;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final color = selected ? tokens.brandAccent : tokens.textSecondary;

    return Expanded(
      child: ShaabyatiPressable(
        onPressed: onTap,
        child: Stack(
          alignment: Alignment.center,
          children: [
            Padding(
              padding: EdgeInsets.symmetric(vertical: tokens.space4),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(selected ? selectedIcon : icon, size: 22, color: color),
                  SizedBox(height: tokens.space4),
                  Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
                      color: color,
                    ),
                  ),
                ],
              ),
            ),
            if (showBadgeDot)
              Positioned(
                top: 2,
                right: 16,
                child: Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: tokens.brandAccent,
                    shape: BoxShape.circle,
                  ),
                ),
              ),
          ],
        ),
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

    final showOnboarding = !(auth.driver?.canGoOnline ?? false);
    final driver = auth.driver;

    return ListView(
      padding: EdgeInsets.all(tokens.space16),
      children: [
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: CircleAvatar(
            backgroundColor: tokens.brandAccent.withValues(alpha: 0.16),
            backgroundImage: (driver?.photoUrl != null &&
                    driver!.photoUrl!.isNotEmpty)
                ? NetworkImage(driver.photoUrl!)
                : null,
            child: (driver?.photoUrl == null || driver!.photoUrl!.isEmpty)
                ? Icon(Icons.person_rounded, color: tokens.brandAccentText)
                : null,
          ),
          title: Text(
            driver != null
                ? driver.localizedName(strings.isAr)
                : strings.editProfileTitle,
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
          subtitle: Text(
            driver?.phone.isNotEmpty == true
                ? '${driver!.phone} • ${strings.editProfileTitle}'
                : strings.editProfileTitle,
          ),
          trailing: const Icon(Icons.edit_outlined),
          onTap: () => context.push('/account/edit-profile'),
        ),
        SizedBox(height: tokens.space12),
        if (showOnboarding) ...[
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
        ],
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
        SizedBox(height: tokens.space12),
        ListTile(
          tileColor: tokens.surfaceElevated,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            side: BorderSide(color: tokens.borderSubtle),
          ),
          leading: Icon(Icons.support_agent_outlined, color: tokens.brandAccentText),
          title: Text(strings.supportTitle),
          trailing: const Icon(Icons.chevron_right_rounded),
          onTap: () => context.push('/support'),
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
