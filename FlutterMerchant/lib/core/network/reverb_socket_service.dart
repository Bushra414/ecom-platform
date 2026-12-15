import 'dart:async';
import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:web_socket_channel/web_socket_channel.dart';

import 'api_client.dart';

class ReverbEvent {
  final String channel;
  final String event;
  final Map<String, dynamic> data;

  const ReverbEvent({
    required this.channel,
    required this.event,
    required this.data,
  });

  static ReverbEvent? tryParseFrame(String rawFrame) {
    try {
      final decoded = jsonDecode(rawFrame);
      if (decoded is! Map<String, dynamic>) return null;
      final event = decoded['event']?.toString() ?? '';
      final channel = decoded['channel']?.toString() ?? '';
      final rawData = decoded['data'];
      Map<String, dynamic> data = const {};
      if (rawData is String && rawData.isNotEmpty) {
        final inner = jsonDecode(rawData);
        if (inner is Map<String, dynamic>) data = inner;
      } else if (rawData is Map<String, dynamic>) {
        data = rawData;
      }
      return ReverbEvent(channel: channel, event: event, data: data);
    } catch (_) {
      return null;
    }
  }
}

class ReverbSocketSubscription {
  final Dio _dio;
  final String channelName;
  final void Function(ReverbEvent event) onEvent;
  final void Function(bool connected)? onConnectionChanged;

  WebSocketChannel? _channel;
  StreamSubscription<dynamic>? _sub;
  Timer? _reconnectTimer;
  bool _disposed = false;
  int _retrySeconds = 2;

  ReverbSocketSubscription({
    required Dio dio,
    required this.channelName,
    required this.onEvent,
    this.onConnectionChanged,
  }) : _dio = dio;

  Future<void> connect() async {
    if (_disposed) return;

    try {
      final cfgRes = await _dio.get('/broadcasting/config');
      final cfg = (cfgRes.data?['data'] as Map<String, dynamic>?) ?? const {};
      final key = cfg['key']?.toString() ?? '';
      final port = (cfg['port'] as num?)?.toInt() ?? 8080;
      final scheme = cfg['scheme']?.toString() ?? 'http';
      if (key.isEmpty || _disposed) return;

      final apiUri = Uri.parse(_dio.options.baseUrl);
      final wsScheme = scheme == 'https' ? 'wss' : 'ws';
      final wsUri = Uri(
        scheme: wsScheme,
        host: apiUri.host,
        port: port,
        path: '/app/$key',
        queryParameters: const {
          'protocol': '7',
          'client': 'flutter',
          'version': '1.0',
        },
      );

      _channel = WebSocketChannel.connect(wsUri);
      await _channel!.ready;
      if (_disposed) return;

      _sub = _channel!.stream.listen(
        (raw) => _handleFrame(raw.toString(), apiUri),
        onError: (_) => _scheduleReconnect(),
        onDone: _scheduleReconnect,
        cancelOnError: true,
      );
    } catch (_) {
      _scheduleReconnect();
    }
  }

  Future<void> _handleFrame(String rawFrame, Uri apiUri) async {
    final parsed = ReverbEvent.tryParseFrame(rawFrame);
    if (parsed == null) return;

    if (parsed.event == 'pusher:ping') {
      _channel?.sink.add(jsonEncode({'event': 'pusher:pong', 'data': {}}));
      return;
    }

    if (parsed.event == 'pusher:connection_established') {
      final socketId = parsed.data['socket_id']?.toString() ?? '';
      if (socketId.isEmpty) return;
      _retrySeconds = 2;
      await _subscribePrivate(socketId, apiUri);
      return;
    }

    if (parsed.event == 'pusher_internal:subscription_succeeded') {
      onConnectionChanged?.call(true);
      return;
    }

    if (parsed.channel == channelName &&
        !parsed.event.startsWith('pusher')) {
      onEvent(parsed);
    }
  }

  Future<void> _subscribePrivate(String socketId, Uri apiUri) async {
    try {
      final authUrl = Uri(
        scheme: apiUri.scheme,
        host: apiUri.host,
        port: apiUri.hasPort ? apiUri.port : null,
        path: '/api/broadcasting/auth',
      ).toString();

      final authRes = await _dio.post(
        authUrl,
        data: {
          'socket_id': socketId,
          'channel_name': channelName,
        },
      );

      final authSig = (authRes.data?['auth'] as String?) ?? '';
      if (authSig.isEmpty || _disposed) return;

      _channel?.sink.add(jsonEncode({
        'event': 'pusher:subscribe',
        'data': {
          'channel': channelName,
          'auth': authSig,
        },
      }));
    } catch (_) {
      onConnectionChanged?.call(false);
    }
  }

  void _scheduleReconnect() {
    onConnectionChanged?.call(false);
    _sub?.cancel();
    _channel?.sink.close();
    if (_disposed) return;

    _reconnectTimer?.cancel();
    _reconnectTimer = Timer(Duration(seconds: _retrySeconds), connect);
    _retrySeconds = (_retrySeconds * 2).clamp(2, 30);
  }

  void dispose() {
    _disposed = true;
    _reconnectTimer?.cancel();
    _sub?.cancel();
    _channel?.sink.close();
  }
}

final reverbSocketFactoryProvider = Provider<
    ReverbSocketSubscription Function({
      required String channelName,
      required void Function(ReverbEvent event) onEvent,
      void Function(bool connected)? onConnectionChanged,
    })>((ref) {
  final dio = ref.watch(dioProvider);
  return ({
    required String channelName,
    required void Function(ReverbEvent event) onEvent,
    void Function(bool connected)? onConnectionChanged,
  }) =>
      ReverbSocketSubscription(
        dio: dio,
        channelName: channelName,
        onEvent: onEvent,
        onConnectionChanged: onConnectionChanged,
      );
});
