import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../../notifications/providers/notifications_provider.dart';

Future<void> showStoreSwitcherSheet({
  required BuildContext context,
  required WidgetRef ref,
  required AppStrings strings,
}) async {
  final ctxState = ref.read(merchantContextProvider);
  final tokens = context.tokens;

  await showModalBottomSheet<void>(
    context: context,
    backgroundColor: tokens.surfaceElevated,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(tokens.radiusXl)),
    ),
    builder: (sheetCtx) {
      return SafeArea(
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            tokens.space16,
            tokens.space12,
            tokens.space16,
            tokens.space24,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: tokens.borderSubtle,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              SizedBox(height: tokens.space16),
              Text(
                strings.selectStoreTitle,
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space12),
              _StoreOptionTile(
                title: strings.allStores,
                subtitle: strings.allStoresSubtitle,
                icon: Icons.storefront_outlined,
                selected: ctxState.activeStore == null,
                onTap: () {
                  ref.read(merchantContextProvider.notifier).selectStore('all');
                  Navigator.of(sheetCtx).pop();
                },
              ),
              for (final store in ctxState.stores) ...[
                SizedBox(height: tokens.space8),
                _StoreOptionTile(
                  title: store.localizedName(strings.isAr),
                  subtitle: store.localizedMarket(strings.isAr) ??
                      store.addressText ??
                      store.status,
                  icon: Icons.store_mall_directory_outlined,
                  selected: ctxState.activeStore?.id == store.id,
                  onTap: () {
                    ref
                        .read(merchantContextProvider.notifier)
                        .selectStore(store.id);
                    Navigator.of(sheetCtx).pop();
                  },
                ),
              ],
            ],
          ),
        ),
      );
    },
  );
}

class _StoreOptionTile extends StatelessWidget {
  const _StoreOptionTile({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusMd),
      child: Container(
        padding: EdgeInsets.all(tokens.space12),
        decoration: BoxDecoration(
          color: selected ? tokens.brandAccentSoft : tokens.surfaceSubtle,
          borderRadius: BorderRadius.circular(tokens.radiusMd),
          border: Border.all(
            color: selected
                ? tokens.brandAccent.withValues(alpha: 0.5)
                : tokens.borderSubtle,
          ),
        ),
        child: Row(
          children: [
            Icon(
              icon,
              size: 22,
              color: selected ? tokens.brandAccentText : tokens.textMuted,
            ),
            SizedBox(width: tokens.space12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: tokens.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12, color: tokens.textMuted),
                  ),
                ],
              ),
            ),
            if (selected)
              Icon(
                Icons.check_circle_rounded,
                size: 20,
                color: tokens.brandAccentText,
              ),
          ],
        ),
      ),
    );
  }
}

class MerchantHeader extends ConsumerWidget {
  const MerchantHeader({super.key, required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final ctxState = ref.watch(merchantContextProvider);
    final activeStore = ctxState.activeStore;
    final activeBiz = ctxState.activeBusiness;

    final String headerLabel = activeStore != null
        ? activeStore.localizedName(strings.isAr)
        : (activeBiz != null ? strings.allStores : strings.brandName);
    final Color statusDotColor = activeStore != null
        ? (activeStore.isActive ? tokens.statusSuccess : tokens.brandAccent)
        : (activeBiz?.isVerified == true
            ? tokens.statusSuccess
            : tokens.brandAccent);

    return Container(
      padding: EdgeInsetsDirectional.fromSTEB(
        tokens.space16,
        tokens.space8,
        tokens.space12,
        tokens.space8,
      ),
      decoration: BoxDecoration(
        color: tokens.surfaceCanvas,
        border: Border(bottom: BorderSide(color: tokens.borderSubtle)),
      ),
      child: Row(
        children: [
          SvgPicture.asset(
            'assets/images/shaabyati-mark.svg',
            width: 30,
            height: 30,
            excludeFromSemantics: true,
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: ShaabyatiPressable(
              key: const ValueKey<String>('merchant-store-switcher'),
              semanticLabel: '${strings.activeStoreLabel}: $headerLabel',
              borderRadius: BorderRadius.circular(tokens.radiusMd),
              onPressed: ctxState.stores.isEmpty
                  ? null
                  : () => showStoreSwitcherSheet(
                        context: context,
                        ref: ref,
                        strings: strings,
                      ),
              child: Container(
                height: 44,
                padding: const EdgeInsets.symmetric(horizontal: 12),
                decoration: BoxDecoration(
                  color: tokens.surfaceElevated,
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        color: statusDotColor,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            activeBiz?.displayName ?? strings.merchantBadge,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 10.5,
                              color: tokens.textMuted,
                              height: 1.1,
                            ),
                          ),
                          Text(
                            headerLabel,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: tokens.textPrimary,
                              height: 1.2,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (ctxState.stores.isNotEmpty)
                      Icon(
                        Icons.keyboard_arrow_down_rounded,
                        size: 20,
                        color: tokens.textMuted,
                      ),
                  ],
                ),
              ),
            ),
          ),
          SizedBox(width: tokens.space4),
          Consumer(
            builder: (_, ref, _) {
              final unread =
                  ref.watch(notificationsProvider).valueOrNull?.unreadCount ?? 0;
              return IconButton(
                key: const ValueKey<String>('merchant-notifications-btn'),
                onPressed: () => context.push('/notifications'),
                constraints: const BoxConstraints(minWidth: 42, minHeight: 44),
                tooltip: strings.notificationsTitle,
                icon: Badge.count(
                  count: unread,
                  isLabelVisible: unread > 0,
                  child: Icon(
                    Icons.notifications_none_rounded,
                    size: 22,
                    color: tokens.textPrimary,
                  ),
                ),
              );
            },
          ),
          IconButton(
            key: const ValueKey<String>('merchant-refresh-btn'),
            onPressed: ctxState.loading
                ? null
                : () {
                    ref.read(merchantContextProvider.notifier).load();
                    ref.invalidate(notificationsProvider);
                  },
            constraints: const BoxConstraints(minWidth: 44, minHeight: 44),
            tooltip: strings.refresh,
            icon: Icon(
              Icons.refresh_rounded,
              size: 21,
              color: tokens.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}
