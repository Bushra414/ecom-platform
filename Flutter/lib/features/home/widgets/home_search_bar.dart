import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';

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
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = tokens.surfaceSubtle;
    final borderColor = tokens.borderSubtle;
    final mutedColor = tokens.textMuted;

    return Padding(
      padding: EdgeInsets.fromLTRB(
        tokens.space16,
        tokens.space4,
        tokens.space16,
        tokens.space12,
      ),
      child: ShaabyatiPressable(
        key: const ValueKey<String>('home-search-bar'),
        semanticLabel: strings.searchPlaceholder,
        borderRadius: BorderRadius.circular(999),
        onPressed: onTap,
        child: Container(
          constraints: const BoxConstraints(minHeight: 48),
          padding: const EdgeInsetsDirectional.fromSTEB(16, 4, 4, 4),
          decoration: BoxDecoration(
            color: bgColor,
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: borderColor, width: 1),
          ),
          child: Row(
            children: [
              Icon(Icons.search_rounded, size: 21, color: mutedColor),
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
                key: const ValueKey<String>('home-barcode-btn'),
                onPressed: onBarcodeTap,
                constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
                padding: EdgeInsets.zero,
                tooltip: strings.barcodeScanNotice,
                icon: Icon(
                  Icons.qr_code_scanner_rounded,
                  size: 20,
                  color: isDark ? tokens.brandAccent : tokens.brandAccentText,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
