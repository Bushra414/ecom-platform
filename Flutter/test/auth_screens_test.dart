import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/app.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/features/auth/screens/login_screen.dart';
import 'package:shaabyati_customer/features/auth/screens/register_screen.dart';
import 'package:shaabyati_customer/features/home/screens/main_shell_screen.dart';
import 'package:shaabyati_customer/features/home/screens/customer_home_screen.dart';

void main() {
  Future<TokenStorage> createStorage() async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    return TokenStorage(prefs: prefs);
  }

  testWidgets('LoginScreen validates empty fields and toggles language AR/EN',
      (WidgetTester tester) async {
    final storage = await createStorage();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [sharedPreferencesProvider.overrideWithValue(storage)],
        child: const ShaabyatiApp(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.text('تسجيل الدخول'), findsOneWidget);

    // Submit empty form
    await tester.tap(find.text('دخول'));
    await tester.pump();
    expect(find.text('يرجى إدخال البريد الإلكتروني أو رقم الهاتف'), findsOneWidget);
    expect(find.text('يرجى إدخال كلمة المرور'), findsOneWidget);

    // Toggle to English
    await tester.tap(find.text('English'));
    await tester.pumpAndSettle();
    expect(find.text('Sign In'), findsNWidgets(2)); // Heading + button
  });

  testWidgets('LoginScreen navigates to RegisterScreen and validates inputs',
      (WidgetTester tester) async {
    final storage = await createStorage();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [sharedPreferencesProvider.overrideWithValue(storage)],
        child: const ShaabyatiApp(),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('إنشاء حساب جديد'));
    await tester.pumpAndSettle();

    expect(find.byType(RegisterScreen), findsOneWidget);

    // Scroll to submit button and tap with empty fields
    final registerBtn = find.widgetWithText(ElevatedButton, 'تسجيل الحساب');
    await tester.ensureVisible(registerBtn);
    await tester.tap(registerBtn);
    await tester.pump();

    expect(find.text('يرجى إدخال الاسم الكامل'), findsOneWidget);
    expect(find.text('يرجى إدخال البريد الإلكتروني أو رقم الهاتف على الأقل'), findsNWidgets(2));
  });

  testWidgets('Continue as Guest navigates to MainShellScreen',
      (WidgetTester tester) async {
    final storage = await createStorage();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [sharedPreferencesProvider.overrideWithValue(storage)],
        child: const ShaabyatiApp(),
      ),
    );
    await tester.pumpAndSettle();

    final guestBtn = find.text('المتابعة كزائر');
    await tester.ensureVisible(guestBtn);
    await tester.tap(guestBtn);
    await tester.pumpAndSettle();

    expect(find.byType(MainShellScreen), findsOneWidget);
    expect(find.byType(CustomerHomeScreen), findsOneWidget);
  });
}
