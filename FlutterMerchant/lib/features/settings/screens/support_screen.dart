import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../merchant/providers/merchant_context_provider.dart';

class SupportScreen extends ConsumerWidget {
  const SupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final business = ref.watch(merchantContextProvider).activeBusiness;

    final faqs = [
      (
        isAr
            ? 'كيف يتم تسليم الطلبات لمندوب الشحن؟'
            : 'How do courier deliveries and driver handover work?',
        isAr
            ? 'عند تأكيد طلب التوصيل اختر نطاق الوزن التقديري، ثم جهّز الطلب وسلّمه للمندوب. تأكيد تسليم العميل يتم عبر تطبيق المندوب.'
            : 'Select the estimated parcel weight bracket when confirming a courier order, prepare it, and hand it over to the driver. Final customer delivery OTP is verified in the Driver App.',
      ),
      (
        isAr
            ? 'متى تظهر الأرباح في تبويب المالية؟'
            : 'When do earnings appear in the Finance tab?',
        isAr
            ? 'تُسجَّل القيود المالية تلقائياً في دفتر الحسابات بمجرد إتمام تسليم الطلب للعميل أو استلامه من المتجر.'
            : 'Financial ledger entries are recorded automatically by the server as soon as an order is marked delivered or picked up.',
      ),
      (
        isAr
            ? 'كيف أضيف موظفاً جديداً للمتجر؟'
            : 'How do I add a staff member to my business?',
        isAr
            ? 'من المزيد > إدارة الفريق والموظفين، أدخل رقم هاتف الموظف المسجل وأكّد الإضافة برمز التحقق المرسل لهاتف الموظف.'
            : 'Go to More > Team & Staff, enter the registered staff phone number, and verify with the 6-digit OTP sent to their phone.',
      ),
      (
        isAr
            ? 'ما دور التاجر في طلبات الاسترجاع والنزاعات؟'
            : 'What is the merchant role in refund disputes?',
        isAr
            ? 'يمكنك قبول طلب الاسترجاع أو الاعتراض عليه وإرفاق حتى 3 صور إثبات، بينما يصدر القرار المالي النهائي من إدارة المنصة.'
            : 'You can accept or contest a refund request with up to 3 evidence photos. Final financial decisions are issued exclusively by platform administration.',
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
                  isAr ? 'التواصل مع دعم التجار' : 'Merchant Support Contact',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 10),
                _ContactRow(
                  icon: Icons.email_outlined,
                  label: 'merchants@shaabyati.eg',
                  onCopy: () {
                    Clipboard.setData(
                      const ClipboardData(text: 'merchants@shaabyati.eg'),
                    );
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(isAr ? 'تم نسخ البريد' : 'Email copied'),
                      ),
                    );
                  },
                ),
                const SizedBox(height: 8),
                _ContactRow(
                  icon: Icons.phone_outlined,
                  label: '+20 100 000 0000',
                  onCopy: () {
                    Clipboard.setData(
                      const ClipboardData(text: '+201000000000'),
                    );
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(isAr ? 'تم نسخ الرقم' : 'Phone copied'),
                      ),
                    );
                  },
                ),
                if (business != null) ...[
                  const SizedBox(height: 8),
                  _ContactRow(
                    icon: Icons.badge_outlined,
                    label: '${isAr ? 'معرّف النشاط' : 'Business ID'}: ${business.id}',
                    onCopy: () {
                      Clipboard.setData(ClipboardData(text: business.id));
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(
                            isAr ? 'تم نسخ المعرّف' : 'Business ID copied',
                          ),
                        ),
                      );
                    },
                  ),
                ],
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
          Text(
            isAr ? 'الأسئلة الشائعة' : 'Frequently Asked Questions',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: tokens.textPrimary,
            ),
          ),
          SizedBox(height: tokens.space8),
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
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: tokens.textPrimary,
                    ),
                  ),
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
                      child: Text(
                        faq.$2,
                        style: TextStyle(
                          fontSize: 13,
                          color: tokens.textSecondary,
                          height: 1.45,
                        ),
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

class _ContactRow extends StatelessWidget {
  const _ContactRow({
    required this.icon,
    required this.label,
    required this.onCopy,
  });

  final IconData icon;
  final String label;
  final VoidCallback onCopy;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Row(
      children: [
        Icon(icon, size: 18, color: AppColors.accent),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            label,
            style: TextStyle(fontSize: 13, color: tokens.textSecondary),
          ),
        ),
        IconButton(
          icon: const Icon(Icons.copy_rounded, size: 18),
          onPressed: onCopy,
        ),
      ],
    );
  }
}
