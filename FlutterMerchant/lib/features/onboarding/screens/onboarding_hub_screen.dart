import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../merchant/models/merchant_models.dart';
import '../../merchant/providers/merchant_context_provider.dart';

class OnboardingHubScreen extends ConsumerStatefulWidget {
  const OnboardingHubScreen({super.key});

  @override
  ConsumerState<OnboardingHubScreen> createState() =>
      _OnboardingHubScreenState();
}

class _OnboardingHubScreenState extends ConsumerState<OnboardingHubScreen> {
  bool _loading = false;
  String? _error;
  OnboardingProgressModel? _progress;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final biz = ref.read(merchantContextProvider).activeBusiness;
    if (biz == null) {
      if (mounted) setState(() => _progress = null);
      return;
    }

    final isAr = ref.read(localeProvider).languageCode == 'ar';
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final res = await ref
          .read(dioProvider)
          .get(ApiEndpoints.merchantOnboardingProgress(biz.id));
      if (!mounted) return;
      final data = res.data['data'] as Map<String, dynamic>;
      setState(() {
        _progress = OnboardingProgressModel.fromJson(data);
        _loading = false;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = ApiException.fromDioException(e, isArabic: isAr).message;
      });
    }
  }

  Future<void> _openNextAction(String? actionKey) async {
    final biz = ref.read(merchantContextProvider).activeBusiness;
    if (biz == null || actionKey == 'create_business') {
      await context.push('/onboarding/business');
    } else if (actionKey == 'create_store' ||
        actionKey == 'complete_store_profile') {
      await context.push('/stores/create');
    } else {
      await context.push('/onboarding/verification');
    }
    if (mounted) {
      await ref.read(merchantContextProvider.notifier).load();
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final ctxState = ref.watch(merchantContextProvider);
    final biz = ctxState.activeBusiness;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.onboardingHubTitle)),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : RefreshIndicator(
              color: tokens.brandAccent,
              onRefresh: _load,
              child: ListView(
                padding: EdgeInsets.all(tokens.space16),
                children: [
                  if (_error != null) ...[
                    Container(
                      padding: EdgeInsets.all(tokens.space12),
                      decoration: BoxDecoration(
                        color: tokens.statusError.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                      ),
                      child: Text(
                        _error!,
                        style: TextStyle(color: tokens.statusError),
                      ),
                    ),
                    SizedBox(height: tokens.space12),
                  ],
                  if (biz == null) ...[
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
                            Icons.business_center_outlined,
                            size: 48,
                            color: tokens.brandAccentText,
                          ),
                          SizedBox(height: tokens.space12),
                          Text(
                            strings.noBusinessTitle,
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              color: tokens.textPrimary,
                            ),
                          ),
                          SizedBox(height: tokens.space8),
                          Text(
                            strings.noBusinessSubtitle,
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 13,
                              color: tokens.textMuted,
                            ),
                          ),
                          SizedBox(height: tokens.space16),
                          ElevatedButton(
                            key: const ValueKey<String>('onboarding-create-biz-btn'),
                            onPressed: () => _openNextAction('create_business'),
                            child: Text(strings.setupBusinessCta),
                          ),
                        ],
                      ),
                    ),
                  ] else ...[
                    // Quick Stage Navigation Cards
                    _ActionTile(
                      key: const ValueKey<String>('onboarding-business-tile'),
                      icon: Icons.business_outlined,
                      title: strings.businessProfileTitle,
                      subtitle: biz.displayName,
                      done: true,
                      onTap: () => _openNextAction('create_business'),
                    ),
                    SizedBox(height: tokens.space12),
                    _ActionTile(
                      key: const ValueKey<String>('onboarding-stores-tile'),
                      icon: Icons.storefront_outlined,
                      title: strings.manageStoresTitle,
                      subtitle: isAr
                          ? '${ctxState.stores.length} متجر مسجل'
                          : '${ctxState.stores.length} store(s) configured',
                      done: ctxState.stores.isNotEmpty,
                      onTap: () async {
                        await context.push('/stores');
                        if (mounted) _load();
                      },
                    ),
                    SizedBox(height: tokens.space12),
                    _ActionTile(
                      key: const ValueKey<String>('onboarding-kyc-tile'),
                      icon: Icons.verified_user_outlined,
                      title: strings.kycTitle,
                      subtitle: strings.verificationLabel(
                        _progress?.verificationStatus ?? biz.verificationStatus,
                      ),
                      done: biz.isVerified,
                      onTap: () => _openNextAction('submit_verification'),
                    ),
                    if (_progress != null) ...[
                      SizedBox(height: tokens.space24),
                      Text(
                        strings.onboardingProgressTitle,
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: tokens.textPrimary,
                        ),
                      ),
                      SizedBox(height: tokens.space12),
                      for (final m in _progress!.milestones) ...[
                        Container(
                          margin: EdgeInsets.only(bottom: tokens.space12),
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
                                m.label,
                                style: TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w700,
                                  color: tokens.textPrimary,
                                ),
                              ),
                              SizedBox(height: tokens.space8),
                              for (final s in m.steps)
                                Padding(
                                  padding: const EdgeInsets.symmetric(
                                    vertical: 4,
                                  ),
                                  child: Row(
                                    children: [
                                      Icon(
                                        s.done
                                            ? Icons.check_circle_rounded
                                            : Icons.radio_button_unchecked,
                                        size: 18,
                                        color: s.done
                                            ? tokens.statusSuccess
                                            : tokens.textMuted,
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Text(
                                          s.label,
                                          style: TextStyle(
                                            fontSize: 13,
                                            color: s.done
                                                ? tokens.textPrimary
                                                : tokens.textMuted,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ],
                ],
              ),
            ),
    );
  }
}

class _ActionTile extends StatelessWidget {
  const _ActionTile({
    super.key,
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.done,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final bool done;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      child: Container(
        padding: EdgeInsets.all(tokens.space16),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: done
                    ? tokens.statusSuccess.withValues(alpha: 0.14)
                    : tokens.brandAccentSoft,
                borderRadius: BorderRadius.circular(tokens.radiusMd),
              ),
              child: Icon(
                icon,
                color: done ? tokens.statusSuccess : tokens.brandAccentText,
              ),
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
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: TextStyle(fontSize: 12.5, color: tokens.textMuted),
                  ),
                ],
              ),
            ),
            Icon(Icons.chevron_right_rounded, color: tokens.textMuted),
          ],
        ),
      ),
    );
  }
}
