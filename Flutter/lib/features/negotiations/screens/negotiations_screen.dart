import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../auth/providers/auth_provider.dart';

class NegotiationsScreen extends ConsumerWidget {
  const NegotiationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);

    return Scaffold(
      appBar: AppBar(title: Text(strings.negotiationsTitle)),
      body: !auth.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.forum_outlined,
                        size: 52, color: AppColors.accent),
                    const SizedBox(height: 12),
                    Text(strings.signInRequiredTitle,
                        style: const TextStyle(
                            fontSize: 17, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => context.push('/login'),
                      child: Text(strings.signInButton),
                    ),
                  ],
                ),
              ),
            )
          : Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Text(
                  isAr
                      ? 'لا توجد مفاوضات نشطة حالياً. يمكنك بدء التفاوض من صفحة أي منتج.'
                      : 'No active negotiations yet. Start a price negotiation from any product offer.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppColors.textMutedLight),
                ),
              ),
            ),
    );
  }
}
