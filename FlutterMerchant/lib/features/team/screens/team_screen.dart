import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/team_models.dart';
import '../providers/team_provider.dart';

class TeamScreen extends ConsumerWidget {
  const TeamScreen({super.key});

  Future<void> _showAddStaffDialog(
    BuildContext context,
    WidgetRef ref,
    AppStrings strings,
    String merchantId,
  ) async {
    final phoneCtrl = TextEditingController();
    final otpCtrl = TextEditingController();
    bool otpSent = false;
    bool busy = false;
    String? staffName;
    String? errorText;

    await showDialog<void>(
      context: context,
      builder: (dialogCtx) => StatefulBuilder(
        builder: (ctx, setState) {
          final tokens = ctx.tokens;
          return AlertDialog(
            backgroundColor: tokens.surfaceElevated,
            title: Text(strings.addStaffBtn),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                TextField(
                  controller: phoneCtrl,
                  enabled: !otpSent && !busy,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    labelText: strings.staffPhoneLabel,
                    hintText: '010XXXXXXXX',
                    border: const OutlineInputBorder(),
                  ),
                ),
                if (otpSent) ...[
                  const SizedBox(height: 12),
                  if (staffName != null && staffName!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Text(
                        staffName!,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: AppColors.accent,
                        ),
                      ),
                    ),
                  TextField(
                    controller: otpCtrl,
                    enabled: !busy,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    decoration: InputDecoration(
                      labelText: strings.enterOtpLabel,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                ],
                if (errorText != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    errorText!,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.error,
                    ),
                  ),
                ],
              ],
            ),
            actions: [
              TextButton(
                onPressed: busy ? null : () => Navigator.of(dialogCtx).pop(),
                child: Text(strings.cancelButton),
              ),
              FilledButton(
                onPressed: busy
                    ? null
                    : () async {
                        setState(() {
                          busy = true;
                          errorText = null;
                        });
                        try {
                          if (!otpSent) {
                            final res = await ref
                                .read(teamRepositoryProvider)
                                .sendStaffOtp(merchantId, phoneCtrl.text);
                            setState(() {
                              otpSent = true;
                              staffName = res.userName;
                            });
                          } else {
                            await ref
                                .read(teamRepositoryProvider)
                                .verifyAndAddStaff(
                                  merchantId,
                                  phone: phoneCtrl.text,
                                  otpCode: otpCtrl.text,
                                );
                            ref.invalidate(teamMembersProvider);
                            if (dialogCtx.mounted) {
                              Navigator.of(dialogCtx).pop();
                            }
                          }
                        } catch (e) {
                          setState(() => errorText = e.toString());
                        } finally {
                          setState(() => busy = false);
                        }
                      },
                child: Text(
                  otpSent ? strings.verifyAndAddBtn : strings.sendOtpBtn,
                ),
              ),
            ],
          );
        },
      ),
    );

    phoneCtrl.dispose();
    otpCtrl.dispose();
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final merchantId = ref.watch(merchantContextProvider).activeBusiness?.id;
    final asyncTeam = ref.watch(teamMembersProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.teamTitle)),
      floatingActionButton: merchantId == null
          ? null
          : FloatingActionButton.extended(
              onPressed: () =>
                  _showAddStaffDialog(context, ref, strings, merchantId),
              backgroundColor: AppColors.accent,
              foregroundColor: AppColors.primary,
              icon: const Icon(Icons.person_add_alt_1_rounded),
              label: Text(strings.addStaffBtn),
            ),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(teamMembersProvider.future),
        child: asyncTeam.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (_, _) => ListView(
            padding: EdgeInsets.all(tokens.space16),
            children: [
              const SizedBox(height: 60),
              Center(
                child: OutlinedButton(
                  onPressed: () => ref.invalidate(teamMembersProvider),
                  child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
                ),
              ),
            ],
          ),
          data: (members) {
            return ListView.separated(
              padding: EdgeInsets.fromLTRB(
                tokens.space16,
                tokens.space16,
                tokens.space16,
                88,
              ),
              itemCount: members.length,
              separatorBuilder: (_, _) => SizedBox(height: tokens.space12),
              itemBuilder: (_, idx) {
                final m = members[idx];
                return _MemberCard(
                  member: m,
                  strings: strings,
                  merchantId: merchantId ?? '',
                );
              },
            );
          },
        ),
      ),
    );
  }
}

class _MemberCard extends ConsumerWidget {
  const _MemberCard({
    required this.member,
    required this.strings,
    required this.merchantId,
  });

  final TeamMember member;
  final AppStrings strings;
  final String merchantId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final isSuspended = member.status == 'suspended';

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        children: [
          CircleAvatar(
            backgroundColor: tokens.brandAccentSoft,
            child: Text(
              (member.name.isNotEmpty ? member.name[0] : 'M').toUpperCase(),
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: tokens.brandAccentText,
              ),
            ),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  member.name,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  member.phone ?? member.email ?? '',
                  style: TextStyle(fontSize: 12, color: tokens.textMuted),
                ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  children: [
                    _Tag(
                      label: member.isOwner
                          ? strings.ownerRoleLabel
                          : strings.staffRoleLabel,
                      color: member.isOwner ? AppColors.accent : AppColors.info,
                    ),
                    if (isSuspended)
                      _Tag(
                        label: strings.isAr ? 'موقوف' : 'Suspended',
                        color: AppColors.error,
                      ),
                  ],
                ),
              ],
            ),
          ),
          if (!member.isOwner && merchantId.isNotEmpty)
            PopupMenuButton<String>(
              onSelected: (action) async {
                if (action == 'toggle') {
                  final next = isSuspended ? 'active' : 'suspended';
                  await ref
                      .read(teamRepositoryProvider)
                      .updateStatus(merchantId, member.id, next);
                  ref.invalidate(teamMembersProvider);
                } else if (action == 'remove') {
                  final ok = await showDialog<bool>(
                    context: context,
                    builder: (dCtx) => AlertDialog(
                      backgroundColor: tokens.surfaceElevated,
                      title: Text(strings.isAr ? 'إزالة الموظف' : 'Remove Staff'),
                      content: Text(member.name),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.of(dCtx).pop(false),
                          child: Text(strings.cancelButton),
                        ),
                        TextButton(
                          onPressed: () => Navigator.of(dCtx).pop(true),
                          style: TextButton.styleFrom(
                            foregroundColor: AppColors.error,
                          ),
                          child: Text(strings.isAr ? 'إزالة' : 'Remove'),
                        ),
                      ],
                    ),
                  );
                  if (ok == true) {
                    await ref
                        .read(teamRepositoryProvider)
                        .removeMember(merchantId, member.id);
                    ref.invalidate(teamMembersProvider);
                  }
                }
              },
              itemBuilder: (_) => [
                PopupMenuItem(
                  value: 'toggle',
                  child: Text(
                    isSuspended
                        ? (strings.isAr ? 'تفعيل الحساب' : 'Activate')
                        : (strings.isAr ? 'إيقاف مؤقت' : 'Suspend'),
                  ),
                ),
                PopupMenuItem(
                  value: 'remove',
                  child: Text(
                    strings.isAr ? 'إزالة من الفريق' : 'Remove',
                    style: const TextStyle(color: AppColors.error),
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag({required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}
