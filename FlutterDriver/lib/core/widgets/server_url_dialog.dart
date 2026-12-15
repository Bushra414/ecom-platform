import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../localization/app_strings.dart';
import '../network/api_client.dart';
import '../theme/shaabyati_tokens.dart';

Future<void> showServerUrlDialog({
  required BuildContext context,
  required WidgetRef ref,
  required AppStrings strings,
}) async {
  final controller = TextEditingController(text: ref.read(apiBaseUrlProvider));
  final tokens = context.tokens;

  await showDialog<void>(
    context: context,
    builder: (dialogCtx) => AlertDialog(
      backgroundColor: tokens.surfaceElevated,
      title: Text(strings.serverUrlLabel),
      content: TextField(
        controller: controller,
        decoration: const InputDecoration(border: OutlineInputBorder()),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(dialogCtx).pop(),
          child: Text(strings.cancel),
        ),
        FilledButton(
          onPressed: () async {
            final url = controller.text.trim();
            if (url.isNotEmpty) {
              await ref
                  .read(sharedPreferencesProvider)
                  .saveApiBaseUrlOverride(url);
              ref.read(apiBaseUrlProvider.notifier).state = url;
            }
            if (dialogCtx.mounted) Navigator.of(dialogCtx).pop();
          },
          child: Text(strings.save),
        ),
      ],
    ),
  );
  controller.dispose();
}
