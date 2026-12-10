import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/env_config.dart';
import '../localization/app_strings.dart';
import '../network/api_client.dart';
import '../theme/shaabyati_tokens.dart';
import 'shaabyati_toast.dart';

Future<void> showServerUrlDialog({
  required BuildContext context,
  required WidgetRef ref,
  required AppStrings strings,
}) async {
  final tokens = context.tokens;
  final current = ref.read(apiBaseUrlProvider);
  final controller = TextEditingController(text: current);

  final result = await showDialog<String?>(
    context: context,
    builder: (dialogContext) => AlertDialog(
      backgroundColor: tokens.surfaceElevated,
      title: Text(
        strings.serverUrlLabel,
        style: TextStyle(
          color: tokens.textPrimary,
          fontSize: 16,
          fontWeight: FontWeight.w700,
        ),
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            strings.isAr
                ? 'استخدم http://127.0.0.1:8000/api/v1 مع adb reverse أو عنوان الشبكة المحلية مثل http://192.168.1.10:8000/api/v1'
                : 'Use http://127.0.0.1:8000/api/v1 via USB adb reverse, or your PC LAN IP e.g. http://192.168.1.10:8000/api/v1',
            style: TextStyle(fontSize: 12, color: tokens.textMuted),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: controller,
            keyboardType: TextInputType.url,
            decoration: const InputDecoration(
              hintText: 'http://192.168.1.10:8000/api/v1',
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(dialogContext).pop(''),
          child: Text(strings.resetToDefault),
        ),
        TextButton(
          onPressed: () => Navigator.of(dialogContext).pop(null),
          child: Text(strings.cancelButton),
        ),
        ElevatedButton(
          onPressed: () => Navigator.of(dialogContext).pop(controller.text),
          style: ElevatedButton.styleFrom(minimumSize: const Size(80, 40)),
          child: Text(strings.saveButton),
        ),
      ],
    ),
  );

  controller.dispose();
  if (result == null) return;

  final storage = ref.read(sharedPreferencesProvider);
  final cleaned = result.trim();
  await storage.setApiBaseUrlOverride(cleaned.isEmpty ? null : cleaned);
  ref.read(apiBaseUrlProvider.notifier).state =
      cleaned.isEmpty ? EnvConfig.apiBaseUrl : cleaned;

  if (context.mounted) {
    ShaabyatiToast.show(context, message: strings.serverUrlUpdated);
  }
}
