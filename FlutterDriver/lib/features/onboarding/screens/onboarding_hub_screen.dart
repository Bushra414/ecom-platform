import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../providers/onboarding_provider.dart';

class OnboardingHubScreen extends ConsumerWidget {
  const OnboardingHubScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final asyncStatus = ref.watch(driverOnboardingProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.onboardingTitle)),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(driverOnboardingProvider.future),
        child: asyncStatus.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (_, _) => ListView(
            padding: EdgeInsets.all(tokens.space24),
            children: [
              const SizedBox(height: 60),
              Center(
                child: OutlinedButton(
                  onPressed: () => ref.invalidate(driverOnboardingProvider),
                  child: Text(strings.retry),
                ),
              ),
            ],
          ),
          data: (status) {
            return ListView(
              padding: EdgeInsets.all(tokens.space16),
              children: [
                _VerificationBanner(
                  verificationStatus: status.verificationStatus,
                  accountStatus: status.accountStatus,
                  rejectionReason: status.rejectionReason,
                  strings: strings,
                ),
                SizedBox(height: tokens.space16),
                _StepCard(
                  stepNumber: '1',
                  title: strings.personalInfoTitle,
                  completed: status.personalCompleted,
                  onTap: () => context.push('/onboarding/personal'),
                ),
                SizedBox(height: tokens.space12),
                _StepCard(
                  stepNumber: '2',
                  title: strings.documentsTitle,
                  completed: status.documentsCompleted,
                  enabled: status.personalCompleted,
                  onTap: () => context.push('/onboarding/documents'),
                ),
                SizedBox(height: tokens.space12),
                _StepCard(
                  stepNumber: '3',
                  title: strings.vehicleTitle,
                  completed: status.vehicleCompleted,
                  enabled: status.personalCompleted &&
                      (!status.vehicleCompleted ||
                          status.verificationStatus == 'rejected'),
                  onTap: () => context.push('/onboarding/vehicle'),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _VerificationBanner extends StatelessWidget {
  const _VerificationBanner({
    required this.verificationStatus,
    required this.accountStatus,
    this.rejectionReason,
    required this.strings,
  });

  final String verificationStatus;
  final String accountStatus;
  final String? rejectionReason;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isSuspended =
        accountStatus == 'suspended' || verificationStatus == 'suspended';
    final isRejected = verificationStatus == 'rejected';
    final isVerified = verificationStatus == 'verified';

    final (Color color, String title, String? desc) = isSuspended
        ? (AppColors.error, strings.suspendedTitle, rejectionReason)
        : isRejected
            ? (AppColors.error, strings.verificationRejectedTitle, rejectionReason)
            : isVerified
                ? (
                    AppColors.success,
                    strings.isAr ? 'تم اعتماد الحساب' : 'Account Verified',
                    null
                  )
                : (
                    AppColors.warning,
                    strings.verificationPendingTitle,
                    strings.verificationPendingDesc,
                  );

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: color.withValues(alpha: 0.4)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: color,
            ),
          ),
          if (desc != null && desc.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              desc,
              style: TextStyle(fontSize: 13, color: tokens.textSecondary),
            ),
          ],
        ],
      ),
    );
  }
}

class _StepCard extends StatelessWidget {
  const _StepCard({
    required this.stepNumber,
    required this.title,
    required this.completed,
    this.enabled = true,
    required this.onTap,
  });

  final String stepNumber;
  final String title;
  final bool completed;
  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Opacity(
      opacity: enabled ? 1.0 : 0.5,
      child: ShaabyatiPressable(
        enabled: enabled,
        onPressed: onTap,
        child: Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(
              color: completed ? AppColors.success : tokens.borderSubtle,
            ),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 18,
                backgroundColor:
                    completed ? AppColors.success : tokens.brandAccentSoft,
                child: completed
                    ? const Icon(Icons.check, size: 18, color: Colors.white)
                    : Text(
                        stepNumber,
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: tokens.brandAccentText,
                        ),
                      ),
              ),
              SizedBox(width: tokens.space12),
              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: tokens.textPrimary,
                  ),
                ),
              ),
              const Icon(Icons.chevron_right_rounded),
            ],
          ),
        ),
      ),
    );
  }
}
