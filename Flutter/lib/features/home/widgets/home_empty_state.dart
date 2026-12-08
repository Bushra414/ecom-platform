import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';

class HomeEmptyState extends StatelessWidget {
  final AppStrings strings;
  final VoidCallback onRetry;

  const HomeEmptyState({
    super.key,
    required this.strings,
    required this.onRetry,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: tokens.brandAccentSoft,
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.storefront_outlined,
                size: 36,
                color: tokens.brandAccentText,
              ),
            ),
            SizedBox(height: tokens.space16),
            Text(
              strings.emptyFeedTitle,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: tokens.textPrimary,
              ),
            ),
            SizedBox(height: tokens.space8),
            Text(
              strings.emptyFeedSubtitle,
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 13, color: tokens.textMuted),
            ),
            SizedBox(height: tokens.space24),
            ElevatedButton.icon(
              key: const ValueKey<String>('home-retry-btn'),
              onPressed: onRetry,
              style: ElevatedButton.styleFrom(
                backgroundColor: tokens.brandPrimary,
                foregroundColor: Colors.white,
                minimumSize: const Size(160, 48),
              ),
              icon: Icon(Icons.refresh_rounded, color: tokens.brandAccent),
              label: Text(strings.retry),
            ),
          ],
        ),
      ),
    );
  }
}
