import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/network/reverb_socket_service.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/theme/app_theme.dart';
import 'package:shaabyati_merchant/features/negotiations/models/negotiation_models.dart';
import 'package:shaabyati_merchant/features/negotiations/providers/negotiations_provider.dart';
import 'package:shaabyati_merchant/features/negotiations/screens/negotiation_chat_screen.dart';
import 'package:shaabyati_merchant/features/negotiations/screens/negotiations_list_screen.dart';
import 'package:shaabyati_merchant/features/notifications/models/notification_models.dart';
import 'package:shaabyati_merchant/features/notifications/providers/notifications_provider.dart';
import 'package:shaabyati_merchant/features/notifications/screens/notifications_screen.dart';

void main() {
  group('Phase 5 Models', () {
    test('MerchantNegotiation parses offers, messages, and unread state', () {
      final neg = MerchantNegotiation.fromJson({
        'id': 'neg_1',
        'status': 'open',
        'status_label': 'Open',
        'is_interactable': true,
        'last_offer_by': 'customer',
        'original_unit_price': 1500,
        'proposed_unit_price': 1350,
        'customer': {'name': 'Omar Ali'},
        'listing': {'product_name_ar': 'سماعة', 'product_name_en': 'Headset'},
        'messages': [
          {
            'id': 'msg_1',
            'sender_role': 'customer',
            'body': 'Can you do 1350 EGP?',
            'read_at': null,
          }
        ],
      });

      expect(neg.hasUnreadMessages, isTrue);
      expect(neg.proposedUnitPrice, 1350.0);
      expect(neg.messages.first.body, 'Can you do 1350 EGP?');
    });

    test('MerchantNotificationItem parses bilingual content and suborder ref',
        () {
      final notif = MerchantNotificationItem.fromJson({
        'id': 'n_1',
        'type': 'order_placed',
        'title_ar': 'طلب جديد',
        'title_en': 'New Order',
        'body_ar': 'تم استلام طلب جديد',
        'body_en': 'You received a new order',
        'suborder_id': 'sub_1',
        'is_read': false,
      });

      expect(notif.title(true), 'طلب جديد');
      expect(notif.title(false), 'New Order');
      expect(notif.suborderId, 'sub_1');
      expect(notif.isRead, isFalse);
    });

    test('ReverbEvent.tryParseFrame parses Pusher stringified JSON payload', () {
      final event = ReverbEvent.tryParseFrame(
        '{"event":"negotiation.message.sent","channel":"private-negotiations.neg_1","data":"{\\"negotiation_id\\":\\"neg_1\\",\\"message\\":{\\"body\\":\\"Hi\\"}}"}',
      );

      expect(event, isNotNull);
      expect(event!.event, 'negotiation.message.sent');
      expect(event.channel, 'private-negotiations.neg_1');
      expect(event.data['negotiation_id'], 'neg_1');
    });
  });

  group('Phase 5 Screens', () {
    testWidgets('NegotiationsListScreen and ChatScreen render offers & messages',
        (tester) async {
      SharedPreferences.setMockInitialValues({'locale': 'en'});
      final prefs = await SharedPreferences.getInstance();

      const seedNeg = MerchantNegotiation(
        id: 'neg_1',
        status: 'open',
        statusLabel: 'Open',
        isInteractable: true,
        lastOfferBy: 'customer',
        originalUnitPrice: 1500,
        proposedUnitPrice: 1350,
        customerName: 'Omar Ali',
        productNameEn: 'Headset',
        messages: [
          NegotiationMessageItem(
            id: 'msg_1',
            senderRole: 'customer',
            body: 'Can you do 1350 EGP?',
          ),
        ],
      );

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(TokenStorage(prefs: prefs)),
          merchantNegotiationsProvider.overrideWith((ref) async => [seedNeg]),
          negotiationDetailProvider('neg_1')
              .overrideWith((ref) async => seedNeg),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const NegotiationsListScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Omar Ali'), findsOneWidget);
      expect(find.text('1350 EGP (مقترح)'), findsOneWidget);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const NegotiationChatScreen(
                negotiationId: 'neg_1', seed: seedNeg),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Can you do 1350 EGP?'), findsOneWidget);
      expect(find.text('قبول العرض'), findsOneWidget);
      expect(find.text('عرض مضاد'), findsOneWidget);
    });

    testWidgets('NotificationsScreen renders notification items', (tester) async {
      SharedPreferences.setMockInitialValues({'locale': 'en'});
      final prefs = await SharedPreferences.getInstance();

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(TokenStorage(prefs: prefs)),
          notificationsProvider.overrideWith(
            (ref) async => (
              items: [
                const MerchantNotificationItem(
                  id: 'n_1',
                  type: 'order_placed',
                  titleAr: 'طلب جديد',
                  titleEn: 'New Order #SUB-1',
                  bodyAr: 'تفاصيل',
                  bodyEn: 'Awaiting store confirmation',
                  suborderId: 'sub_1',
                  isRead: false,
                ),
              ],
              unreadCount: 1,
            ),
          ),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const NotificationsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('طلب جديد'), findsOneWidget);
      expect(find.text('تحديد الكل كمقروء'), findsOneWidget);
    });
  });
}
