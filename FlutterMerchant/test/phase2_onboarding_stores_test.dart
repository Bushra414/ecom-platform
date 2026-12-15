import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/app.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/widgets/shaabyati_toast.dart';

class _FakePhase2Adapter implements HttpClientAdapter {
  bool storeCreated = false;
  bool storeDeactivated = false;
  int createStoreCalls = 0;
  int deactivateCalls = 0;

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<List<int>>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.uri.path;

    if (path.endsWith('/me')) {
      return ResponseBody.fromString(
        '{"data":{"id":"u-1","first_name":"Ahmed","last_name":"Ali","name":"Ahmed Ali","phone":"+201001234567","locale":"en","roles":["customer","merchant"]}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses')) {
      return ResponseBody.fromString(
        '{"data":[{"id":"biz-1","display_name":"Al-Basha Tech","business_type":"retail","verification_status":"approved","status":"active"}]}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses/biz-1/onboarding-progress')) {
      return ResponseBody.fromString(
        '{"data":{"merchant_id":"biz-1","display_name":"Al-Basha Tech","verification_status":"approved","milestones":{"registration":{"label":"Registration","status":"completed","steps":[{"key":"business_created","label":"Business Profile Created","done":true}]}}}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/taxonomy/bootstrap')) {
      return ResponseBody.fromString(
        '{"data":{"store_types":[{"id":1,"name_ar":"إلكترونيات","name_en":"Electronics","preset_category_ids":[3]}],"governorates":[{"id":1,"name_ar":"القاهرة","name_en":"Cairo","cities":[{"id":10,"name_ar":"وسط البلد","name_en":"Downtown"}]}],"markets":[{"id":5,"name_ar":"شارع عبد العزيز","name_en":"Abdel Aziz Street","city_id":10}]}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses/biz-1/stores') &&
        options.method == 'POST') {
      createStoreCalls++;
      storeCreated = true;
      return ResponseBody.fromString(
        '{"data":{"id":"st-new","merchant_id":"biz-1","name_ar":"فرع جديد","name_en":"New Branch","slug":"new-branch","status":"active","verification_status":"verified","visibility":"public"}}',
        201,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses/biz-1/stores')) {
      final list = storeCreated
          ? '[{"id":"st-1","merchant_id":"biz-1","name_ar":"فرع عبد العزيز","name_en":"Abdel Aziz Branch","slug":"abdel-aziz","status":"${storeDeactivated ? 'inactive' : 'active'}","verification_status":"verified","visibility":"public"},{"id":"st-new","merchant_id":"biz-1","name_ar":"فرع جديد","name_en":"New Branch","slug":"new-branch","status":"active","verification_status":"verified","visibility":"public"}]'
          : '[{"id":"st-1","merchant_id":"biz-1","name_ar":"فرع عبد العزيز","name_en":"Abdel Aziz Branch","slug":"abdel-aziz","status":"${storeDeactivated ? 'inactive' : 'active'}","verification_status":"verified","visibility":"public"}]';
      return ResponseBody.fromString(
        '{"data":$list}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/stores/st-1') && options.method == 'GET') {
      return ResponseBody.fromString(
        '{"data":{"id":"st-1","merchant_id":"biz-1","name_ar":"فرع عبد العزيز","name_en":"Abdel Aziz Branch","slug":"abdel-aziz","status":"${storeDeactivated ? 'inactive' : 'active'}","verification_status":"verified","visibility":"public"}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/stores/st-1/deactivate')) {
      deactivateCalls++;
      storeDeactivated = true;
      return ResponseBody.fromString(
        '{"data":{"id":"st-1","merchant_id":"biz-1","name_ar":"فرع عبد العزيز","name_en":"Abdel Aziz Branch","slug":"abdel-aziz","status":"inactive","verification_status":"verified","visibility":"hidden"}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    return ResponseBody.fromString('{}', 404);
  }
}

void main() {
  testWidgets(
      'should open OnboardingHub, navigate to StoresList, create store, and deactivate store with confirmation',
      (tester) async {
    addTearDown(ShaabyatiToast.dismiss);
    SharedPreferences.setMockInitialValues({
      'merchant_app_locale': 'en',
      'merchant_cached_user_json':
          '{"id":"u-1","first_name":"Ahmed","last_name":"Ali","name":"Ahmed Ali","phone":"+201001234567","locale":"en","roles":["customer","merchant"]}',
    });
    FlutterSecureStorage.setMockInitialValues({
      'merchant_sanctum_auth_token': 'tok-123',
    });
    final prefs = await SharedPreferences.getInstance();
    final storage = TokenStorage(prefs: prefs);
    final adapter = _FakePhase2Adapter();
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'))
      ..httpClientAdapter = adapter;

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(storage),
          dioProvider.overrideWithValue(dio),
        ],
        child: const ShaabyatiMerchantApp(),
      ),
    );
    await tester.pumpAndSettle();

    // Open Onboarding Hub from Home
    await tester.tap(find.byKey(const ValueKey<String>('home-onboarding-btn')));
    await tester.pumpAndSettle();
    expect(find.text('Business Profile Created'), findsOneWidget);

    // Go back and open Stores management
    await tester.pageBack();
    await tester.pumpAndSettle();
    await tester.tap(
      find.byKey(const ValueKey<String>('home-manage-stores-btn')),
    );
    await tester.pumpAndSettle();
    expect(find.text('Abdel Aziz Branch'), findsOneWidget);

    // Add Store: Governorate -> City -> Market + Merchant phone prefilled + Map picker button
    await tester.tap(find.byKey(const ValueKey<String>('stores-add-btn')));
    await tester.pumpAndSettle();

    expect(
      find.byKey(const ValueKey<String>('store-city-dropdown')),
      findsNothing,
    );
    expect(
      find.byKey(const ValueKey<String>('store-market-dropdown')),
      findsNothing,
    );
    expect(find.text('+201001234567'), findsOneWidget);
    expect(
      find.byKey(const ValueKey<String>('store-pick-map-btn')),
      findsOneWidget,
    );

    // 1. Select Governorate -> loads City
    await tester.tap(
      find.byKey(const ValueKey<String>('store-governorate-dropdown')),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Cairo').last);
    await tester.pumpAndSettle();
    expect(
      find.byKey(const ValueKey<String>('store-city-dropdown')),
      findsOneWidget,
    );

    // 2. Select City -> loads Market
    await tester.tap(
      find.byKey(const ValueKey<String>('store-city-dropdown')),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Downtown').last);
    await tester.pumpAndSettle();
    expect(
      find.byKey(const ValueKey<String>('store-market-dropdown')),
      findsOneWidget,
    );

    // 3. Select Market
    await tester.tap(
      find.byKey(const ValueKey<String>('store-market-dropdown')),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Abdel Aziz Street').last);
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const ValueKey<String>('store-name-ar-field')),
      'فرع جديد',
    );
    await tester.enterText(
      find.byKey(const ValueKey<String>('store-name-en-field')),
      'New Branch',
    );
    await tester.ensureVisible(
      find.byKey(const ValueKey<String>('store-save-btn')),
    );
    await tester.tap(find.byKey(const ValueKey<String>('store-save-btn')));
    await tester.pumpAndSettle();
    ShaabyatiToast.dismiss();
    await tester.pumpAndSettle();

    expect(adapter.createStoreCalls, equals(1));
    expect(find.text('New Branch'), findsOneWidget);

    // Open st-1 and deactivate with warning dialog
    await tester.tap(find.byKey(const ValueKey<String>('store-card-st-1')));
    await tester.pumpAndSettle();
    await tester.tap(
      find.byKey(const ValueKey<String>('store-toggle-active-btn')),
    );
    await tester.pumpAndSettle();
    expect(find.text('Deactivate Store?'), findsOneWidget);
    await tester.tap(find.text('Deactivate Store').last);
    await tester.pumpAndSettle();
    ShaabyatiToast.dismiss();
    await tester.pumpAndSettle();

    expect(adapter.deactivateCalls, equals(1));
  });
}
