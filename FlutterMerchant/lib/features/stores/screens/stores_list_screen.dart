import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../merchant/providers/merchant_context_provider.dart';

class StoresListScreen extends ConsumerWidget {
  const StoresListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final ctxState = ref.watch(merchantContextProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.manageStoresTitle),
        actions: [
          IconButton(
            key: const ValueKey<String>('stores-add-btn'),
            tooltip: strings.addStoreTitle,
            onPressed: ctxState.activeBusiness == null
                ? null
                : () async {
                    await context.push('/stores/create');
                    if (context.mounted) {
                      ref.read(merchantContextProvider.notifier).load();
                    }
                  },
            icon: Icon(Icons.add_business_outlined, color: tokens.brandAccentText),
          ),
        ],
      ),
      body: ctxState.loading && ctxState.stores.isEmpty
          ? const Center(child: ShaabyatiLoader())
          : RefreshIndicator(
              color: tokens.brandAccent,
              onRefresh: () =>
                  ref.read(merchantContextProvider.notifier).load(),
              child: ctxState.stores.isEmpty
                  ? ListView(
                      padding: EdgeInsets.all(tokens.space24),
                      children: [
                        Container(
                          padding: EdgeInsets.all(tokens.space24),
                          decoration: BoxDecoration(
                            color: tokens.surfaceElevated,
                            borderRadius: BorderRadius.circular(tokens.radiusLg),
                            border: Border.all(color: tokens.borderSubtle),
                          ),
                          child: Column(
                            children: [
                              Icon(
                                Icons.store_outlined,
                                size: 48,
                                color: tokens.brandAccentText,
                              ),
                              SizedBox(height: tokens.space12),
                              Text(
                                isAr
                                    ? 'لم تقم بإضافة متجر بعد'
                                    : 'No stores added yet',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700,
                                  color: tokens.textPrimary,
                                ),
                              ),
                              SizedBox(height: tokens.space16),
                              ElevatedButton.icon(
                                key: const ValueKey<String>(
                                  'stores-empty-add-btn',
                                ),
                                onPressed: ctxState.activeBusiness == null
                                    ? null
                                    : () => context.push('/stores/create'),
                                icon: const Icon(Icons.add_rounded),
                                label: Text(strings.addStoreTitle),
                              ),
                            ],
                          ),
                        ),
                      ],
                    )
                  : ListView.separated(
                      padding: EdgeInsets.all(tokens.space16),
                      itemCount: ctxState.stores.length,
                      separatorBuilder: (_, _) =>
                          SizedBox(height: tokens.space12),
                      itemBuilder: (_, idx) {
                        final store = ctxState.stores[idx];
                        final isSelected = ctxState.activeStore?.id == store.id;
                        return ShaabyatiPressable(
                          key: ValueKey<String>('store-card-${store.id}'),
                          onPressed: () =>
                              context.push('/stores/${store.id}', extra: store),
                          borderRadius: BorderRadius.circular(tokens.radiusLg),
                          child: Container(
                            padding: EdgeInsets.all(tokens.space16),
                            decoration: BoxDecoration(
                              color: tokens.surfaceElevated,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusLg),
                              border: Border.all(
                                color: isSelected
                                    ? tokens.brandAccent.withValues(alpha: 0.6)
                                    : tokens.borderSubtle,
                              ),
                            ),
                            child: Row(
                              children: [
                                Container(
                                  width: 44,
                                  height: 44,
                                  decoration: BoxDecoration(
                                    color: store.isActive
                                        ? tokens.statusSuccess
                                            .withValues(alpha: 0.14)
                                        : tokens.brandAccentSoft,
                                    borderRadius: BorderRadius.circular(
                                      tokens.radiusMd,
                                    ),
                                  ),
                                  child: Icon(
                                    Icons.storefront_outlined,
                                    color: store.isActive
                                        ? tokens.statusSuccess
                                        : tokens.brandAccentText,
                                  ),
                                ),
                                SizedBox(width: tokens.space12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        store.localizedName(isAr),
                                        style: TextStyle(
                                          fontSize: 15,
                                          fontWeight: FontWeight.w700,
                                          color: tokens.textPrimary,
                                        ),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        store.localizedMarket(isAr) ??
                                            store.addressText ??
                                            store.status,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 12.5,
                                          color: tokens.textMuted,
                                        ),
                                      ),
                                      const SizedBox(height: 6),
                                      Text(
                                        '${store.status} · ${strings.verificationLabel(store.verificationStatus)}',
                                        style: TextStyle(
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.w600,
                                          color: store.isVerified
                                              ? tokens.statusSuccess
                                              : tokens.brandAccentText,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Icon(
                                  Icons.chevron_right_rounded,
                                  color: tokens.textMuted,
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
            ),
    );
  }
}
