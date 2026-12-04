import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/core/localization/locale_provider.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/core/theme/app_theme.dart';
import 'package:shaabyati_customer/core/theme/theme_provider.dart';
import 'package:shaabyati_customer/features/home/screens/main_shell_screen.dart';
import 'package:shaabyati_customer/features/settings/screens/settings_screen.dart';

void main() {
  Future<Widget> buildSettingsTestApp({
    Locale initialLocale = const Locale('ar', 'EG'),
    ThemeMode initialTheme = ThemeMode.light,
  }) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);

    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(tokenStorage),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(tokenStorage)..state = initialLocale,
        ),
        themeModeProvider.overrideWith(
          (ref) => ThemeModeNotifier(tokenStorage)..state = initialTheme,
        ),
      ],
      child: Consumer(
        builder: (context, ref, _) {
          final locale = ref.watch(localeProvider);
          final themeMode = ref.watch(themeModeProvider);
          return MaterialApp(
            theme: AppTheme.lightTheme,
            darkTheme: AppTheme.darkTheme,
            themeMode: themeMode,
            locale: locale,
            supportedLocales: const [Locale('ar', 'EG'), Locale('en', 'US')],
            localizationsDelegates: const [
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            home: const SettingsScreen(),
          );
        },
      ),
    );
  }

  testWidgets('SettingsScreen switches language between Arabic and English',
      (tester) async {
    final app = await buildSettingsTestApp(initialLocale: const Locale('ar', 'EG'));
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('الإعدادات'), findsOneWidget);
    expect(find.text('التفضيلات'), findsOneWidget);

    await tester.tap(find.text('English'));
    await tester.pumpAndSettle();

    expect(find.text('Settings'), findsOneWidget);
    expect(find.text('Preferences'), findsOneWidget);
  });

  testWidgets('SettingsScreen switches theme between Light and Dark',
      (tester) async {
    final app = await buildSettingsTestApp(
      initialLocale: const Locale('en', 'US'),
      initialTheme: ThemeMode.light,
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    final container = ProviderScope.containerOf(
      tester.element(find.byType(SettingsScreen)),
    );
    expect(container.read(themeModeProvider), ThemeMode.light);

    await tester.tap(find.text('Dark'));
    await tester.pumpAndSettle();

    expect(container.read(themeModeProvider), ThemeMode.dark);
  });

  testWidgets('HomeHeader no longer displays EN/عربي toggle pill',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(tokenStorage),
          localeProvider.overrideWith(
            (ref) => LocaleNotifier(tokenStorage)..state = const Locale('ar', 'EG'),
          ),
        ],
        child: const MaterialApp(home: MainShellScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('EN'), findsNothing);
  });
}
