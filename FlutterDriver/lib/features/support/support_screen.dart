import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/localization/app_strings.dart';
import '../../core/localization/locale_provider.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/shaabyati_tokens.dart';
import '../auth/providers/driver_auth_provider.dart';

class SupportScreen extends ConsumerWidget {
  const SupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final driver = ref.watch(driverAuthProvider).driver;

    final faqs = [
      (
        isAr ? 'كيف أؤكد تسليم الطلب للعميل؟' : 'How do I verify customer delivery?',
        isAr
            ? 'عند الوصول لعنوان العميل اطلب رمز التحقق المكون من 6 أرقام من العميل وأدخله في التطبيق. لا يمكن إتمام التسليم بدون رمز صحيح.'
            : 'Ask the customer for the 6-digit handover OTP upon arrival and enter it in the app.',
      ),
      (
        isAr ? 'كيف تتم تسوية الكاش المحصل؟' : 'How does cash reconciliation work?',
        isAr
            ? 'من تبويب الأرباح، اضغط تقديم تسوية كاش للإدارة لتحصل على كود تأكيد (HND-...) تقدمه للإدارة عند تسليم المبلغ.'
            : 'From the Earnings tab, tap Submit Cash Handoff to receive a confirmation code (HND-...) to show admin when handing over cash.',
      ),
      (
        isAr ? 'ماذا أفعل إذا قبل سائق آخر الطلب قبلي؟' : 'What if another driver accepts first?',
        isAr
            ? 'العروض المتاحة تُسند لأول سائق يقبلها. سيتم تحديث قائمة العروض تلقائياً.'
            : 'Offers are assigned to the first driver who accepts. Your offers list refreshes automatically.',
      ),
    ];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.supportTitle)),
      body: ListView(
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
                  isAr ? 'دعم السائقين' : 'Driver Support',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Icon(Icons.phone_outlined, color: AppColors.accent, size: 18),
                    const SizedBox(width: 8),
                    const Expanded(child: Text('+20 100 000 0000')),
                    IconButton(
                      icon: const Icon(Icons.copy_rounded, size: 18),
                      onPressed: () => Clipboard.setData(
                        const ClipboardData(text: '+201000000000'),
                      ),
                    ),
                  ],
                ),
                if (driver != null)
                  Row(
                    children: [
                      const Icon(Icons.badge_outlined, color: AppColors.accent, size: 18),
                      const SizedBox(width: 8),
                      Expanded(child: Text('Driver ID: ${driver.id}')),
                      IconButton(
                        icon: const Icon(Icons.copy_rounded, size: 18),
                        onPressed: () =>
                            Clipboard.setData(ClipboardData(text: driver.id)),
                      ),
                    ],
                  ),
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
          ...faqs.map(
            (faq) => Padding(
              padding: EdgeInsets.only(bottom: tokens.space8),
              child: Material(
                color: tokens.surfaceElevated,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                  side: BorderSide(color: tokens.borderSubtle),
                ),
                clipBehavior: Clip.antiAlias,
                child: ExpansionTile(
                  title: Text(
                    faq.$1,
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                  ),
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
                      child: Text(
                        faq.$2,
                        style: TextStyle(fontSize: 13, color: tokens.textSecondary),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
