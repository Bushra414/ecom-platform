import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../firebase_options.dart';
import '../config/env_config.dart';
import '../constants/api_endpoints.dart';
import '../network/api_client.dart';

const AndroidNotificationChannel orderUpdatesChannel =
    AndroidNotificationChannel(
  'shaabyati_order_updates',
  'Order Updates',
  description: 'Notifications for order and shipment status updates',
  importance: Importance.max,
  playSound: true,
  enableVibration: true,
);

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp(
        options: DefaultFirebaseOptions.currentPlatform,
      );
    }
  } catch (_) {
    // Firebase native config may not be present in local/test builds.
  }
}

final pushNotificationServiceProvider = Provider<PushNotificationService>((
  ref,
) {
  return PushNotificationService(ref.watch(dioProvider));
});

/// Handles FCM initialization, local sound/heads-up notifications, and
/// device token registration/revocation with the Laravel backend.
class PushNotificationService {
  PushNotificationService(this._dio);

  final Dio _dio;
  final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  bool _initialized = false;
  bool _firebaseReady = false;
  String? _lastRegisteredToken;

  String get _platform {
    if (kIsWeb) {
      return 'web';
    }
    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        return 'android';
      case TargetPlatform.iOS:
        return 'ios';
      default:
        return 'web';
    }
  }

  /// Initializes Firebase Messaging & local notifications safely.
  /// No-ops gracefully if native Firebase config is missing (e.g. widget tests).
  Future<void> initialize({
    void Function(String orderId)? onOrderNotificationTap,
    VoidCallback? onNotificationReceived,
  }) async {
    if (_initialized) {
      return;
    }
    _initialized = true;

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp(
          options: DefaultFirebaseOptions.currentPlatform,
        );
      }
      _firebaseReady = true;
    } catch (_) {
      _firebaseReady = false;
      return;
    }

    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const darwinInit = DarwinInitializationSettings(
      requestAlertPermission: true,
      requestBadgePermission: true,
      requestSoundPermission: true,
    );

    await _localNotifications.initialize(
      const InitializationSettings(android: androidInit, iOS: darwinInit),
      onDidReceiveNotificationResponse: (details) {
        final payload = details.payload;
        if (payload == null || payload.isEmpty) {
          return;
        }
        try {
          final decoded = jsonDecode(payload);
          if (decoded is Map<String, dynamic>) {
            final orderId = decoded['order_id']?.toString();
            if (orderId != null && orderId.isNotEmpty) {
              onOrderNotificationTap?.call(orderId);
            }
          }
        } catch (_) {}
      },
    );

    final androidPlugin = _localNotifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    await androidPlugin?.createNotificationChannel(orderUpdatesChannel);
    await androidPlugin?.requestNotificationsPermission();

    await FirebaseMessaging.instance.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    await FirebaseMessaging.instance
        .setForegroundNotificationPresentationOptions(
      alert: true,
      badge: true,
      sound: true,
    );

    FirebaseMessaging.onMessage.listen((message) {
      _showForegroundNotification(message);
      onNotificationReceived?.call();
    });

    FirebaseMessaging.onMessageOpenedApp.listen((message) {
      final orderId = message.data['order_id']?.toString();
      if (orderId != null && orderId.isNotEmpty) {
        onOrderNotificationTap?.call(orderId);
      }
    });

    final initialMessage = await FirebaseMessaging.instance.getInitialMessage();
    final initialOrderId = initialMessage?.data['order_id']?.toString();
    if (initialOrderId != null && initialOrderId.isNotEmpty) {
      onOrderNotificationTap?.call(initialOrderId);
    }
  }

  Future<void> _showForegroundNotification(RemoteMessage message) async {
    final title = message.notification?.title ??
        message.data['title']?.toString() ??
        'Shaabyati';
    final body =
        message.notification?.body ?? message.data['body']?.toString() ?? '';

    await _localNotifications.show(
      message.hashCode,
      title,
      body,
      NotificationDetails(
        android: AndroidNotificationDetails(
          orderUpdatesChannel.id,
          orderUpdatesChannel.name,
          channelDescription: orderUpdatesChannel.description,
          importance: Importance.max,
          priority: Priority.high,
          playSound: true,
        ),
        iOS: const DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      ),
      payload: jsonEncode(message.data),
    );
  }

  Future<String?> getFcmToken() async {
    if (!_firebaseReady) {
      return null;
    }
    try {
      return await FirebaseMessaging.instance.getToken(
        vapidKey: kIsWeb ? EnvConfig.firebaseVapidKey : null,
      );
    } catch (_) {
      return null;
    }
  }

  /// Registers the current device's FCM token when Firebase is configured.
  Future<void> registerCurrentDevice({String? locale}) async {
    final token = await getFcmToken();
    if (token == null || token.isEmpty) {
      return;
    }
    try {
      await registerToken(token, locale: locale);
      _lastRegisteredToken = token;
    } catch (_) {
      // Non-fatal if offline or backend rejects token
    }
  }

  /// Revokes the previously registered device token (if any).
  Future<void> unregisterCurrentDevice() async {
    final token = _lastRegisteredToken ?? await getFcmToken();
    if (token == null || token.isEmpty) {
      return;
    }
    try {
      await revokeToken(token);
      _lastRegisteredToken = null;
    } catch (_) {
      // Non-fatal on logout
    }
  }

  /// Registers or refreshes an FCM [token] for the authenticated user.
  Future<void> registerToken(
    String token, {
    String? deviceName,
    String? locale,
  }) async {
    await _dio.post(
      ApiEndpoints.devices,
      data: {
        'token': token,
        'platform': _platform,
        'device_name': ?deviceName,
        'locale': ?locale,
      },
    );
  }

  /// Revokes a registered FCM [deviceIdOrToken] on logout.
  Future<void> revokeToken(String deviceIdOrToken) async {
    await _dio.delete(ApiEndpoints.device(deviceIdOrToken));
  }
}
