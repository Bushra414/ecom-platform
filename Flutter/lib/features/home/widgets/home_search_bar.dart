import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';

class HomeSearchBar extends StatelessWidget {
  final AppStrings strings;
  final VoidCallback onTap;
  final VoidCallback onBarcodeTap;

  const HomeSearchBar({
    super.key,
    required this.strings,
    required this.onTap,
    required this.onBarcodeTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = isDark ? AppColors.cardDark : AppColors.neutralSubtle;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final mutedColor = isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
      child: Material(
        color: bgColor,
        borderRadius: BorderRadius.circular(14),
        child: Semantics(
          button: true,
          label: strings.searchPlaceholder,
          child: InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(14),
            child: Container(
              constraints: const BoxConstraints(minHeight: 48),
              padding: const EdgeInsetsDirectional.fromSTEB(14, 4, 4, 4),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: borderColor, width: 1),
              ),
              child: Row(
                children: [
                  Icon(Icons.search_rounded, size: 22, color: mutedColor),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      strings.searchPlaceholder,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13.5,
                        color: mutedColor,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                  Container(
                    height: 22,
                    width: 1,
                    color: borderColor,
                    margin: const EdgeInsets.symmetric(horizontal: 4),
                  ),
                  IconButton(
                    onPressed: onBarcodeTap,
                    constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
                    padding: EdgeInsets.zero,
                    tooltip: strings.barcodeScanNotice,
                    icon: Icon(
                      Icons.qr_code_scanner_rounded,
                      size: 20,
                      color: isDark ? AppColors.accent : AppColors.primary,
                    ),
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
