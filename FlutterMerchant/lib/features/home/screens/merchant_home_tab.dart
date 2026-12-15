import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../auth/providers/auth_provider.dart';
import '../../merchant/models/merchant_models.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../../shell/widgets/merchant_header.dart';

class MerchantHomeTab extends ConsumerWidget {
  const MerchantHomeTab({super.key, required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final auth = ref.watch(authProvider);
    final ctxState = ref.watch(merchantContextProvider);

    if (ctxState.loading && ctxState.businesses.isEmpty) {
      return const Center(child: ShaabyatiLoader());
    }

    if (ctxState.errorMessage != null && ctxState.businesses.isEmpty) {
      return Center(
        child: Padding(
          padding: EdgeInsets.all(tokens.space24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.cloud_off_rounded,
                size: 48,
                color: tokens.textMuted,
              ),
              SizedBox(height: tokens.space12),
              Text(
                ctxState.errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(color: tokens.textSecondary),
              ),
              SizedBox(height: tokens.space16),
              OutlinedButton.icon(
                onPressed: () =>
                    ref.read(merchantContextProvider.notifier).load(),
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(strings.retry),
              ),
            ],
          ),
        ),
      );
    }

    final MerchantBusinessSummary? business = ctxState.activeBusiness;
    final MerchantStoreSummary? store = ctxState.activeStore;

    return RefreshIndicator(
      color: tokens.brandAccent,
      onRefresh: () => ref.read(merchantContextProvider.notifier).load(),
      child: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          Text(
            strings.isAr
                ? 'مرحباً، ${auth.user?.firstName.isNotEmpty == true ? auth.user!.firstName : auth.user?.name ?? ''}'
                : 'Welcome, ${auth.user?.firstName.isNotEmpty == true ? auth.user!.firstName : auth.user?.name ?? ''}',
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.w800,
              color: tokens.textPrimary,
            ),
          ),
          SizedBox(height: tokens.space12),
          if (business == null) ...[
            _InfoCard(
              title: strings.noBusinessTitle,
              subtitle: strings.noBusinessSubtitle,
              icon: Icons.storefront_outlined,
              accent: tokens.brandAccent,
            ),
            SizedBox(height: tokens.space12),
            ElevatedButton.icon(
              key: const ValueKey<String>('home-setup-business-btn'),
              onPressed: () => context.push('/onboarding/business'),
              icon: const Icon(Icons.rocket_launch_outlined),
              label: Text(strings.setupBusinessCta),
            ),
          ] else ...[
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
                    children: [
                      Expanded(
                        child: Text(
                          business.displayName,
                          style: TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: tokens.textPrimary,
                          ),
                        ),
                      ),
                      _StatusBadge(
                        label: strings.verificationLabel(
                          business.verificationStatus,
                        ),
                        color: business.isVerified
                            ? tokens.statusSuccess
                            : tokens.brandAccent,
                      ),
                    ],
                  ),
                  if (business.legalName != null &&
                      business.legalName!.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      business.legalName!,
                      style: TextStyle(fontSize: 13, color: tokens.textMuted),
                    ),
                  ],
                  SizedBox(height: tokens.space12),
                  Divider(height: 1, color: tokens.borderSubtle),
                  SizedBox(height: tokens.space12),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '${strings.activeStoreLabel}:',
                        style: TextStyle(fontSize: 13, color: tokens.textMuted),
                      ),
                      Flexible(
                        child: Text(
                          store != null
                              ? store.localizedName(strings.isAr)
                              : '${strings.allStores} (${ctxState.stores.length})',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w700,
                            color: tokens.textPrimary,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (ctxState.stores.isNotEmpty) ...[
                    SizedBox(height: tokens.space12),
                    Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: OutlinedButton.icon(
                        onPressed: () => showStoreSwitcherSheet(
                          context: context,
                          ref: ref,
                          strings: strings,
                        ),
                        icon: const Icon(Icons.swap_horiz_rounded, size: 18),
                        label: Text(strings.selectStoreTitle),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            SizedBox(height: tokens.space16),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    key: const ValueKey<String>('home-onboarding-btn'),
                    onPressed: () => context.push('/onboarding'),
                    icon: const Icon(Icons.verified_user_outlined, size: 18),
                    label: Text(
                      strings.onboardingHubTitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ),
                SizedBox(width: tokens.space12),
                Expanded(
                  child: OutlinedButton.icon(
                    key: const ValueKey<String>('home-manage-stores-btn'),
                    onPressed: () => context.push('/stores'),
                    icon: const Icon(Icons.storefront_outlined, size: 18),
                    label: Text(
                      strings.manageStoresTitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}

class _InfoCard extends StatelessWidget {
  const _InfoCard({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.accent,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: accent.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(tokens.radiusMd),
            ),
            child: Icon(icon, size: 22, color: accent),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 13,
                    color: tokens.textMuted,
                    height: 1.4,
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
