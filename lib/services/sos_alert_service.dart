import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import '../config/app_router.dart';

/// Rings and shows the full-screen alert for an SOS sent by a contact
/// (see api/send-sos-fcm.php). Only contacts who have the app receive this.
class SosAlertService {
  static const String alertType = 'sos_alert';
  static const String _channelId = 'sos_alerts_v2';
  static const String _channelName = 'SOS alerts';
  // The phone's own default ringtone, so it sounds like a normal incoming call.
  static final UriAndroidNotificationSound _sound =
      UriAndroidNotificationSound('content://settings/system/ringtone');
  static const int _notificationId = 9101;

  // Android flag FLAG_INSISTENT: the sound repeats until the notification is cancelled.
  static const int _flagInsistent = 4;

  static final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  static bool _initialized = false;
  static bool _alertScreenOpen = false;

  // Importance.max + alarm usage + the phone's ringtone. Channel settings are fixed once
  // created, so change the channel id (_channelId) if these ever need to change.
  static final AndroidNotificationChannel _channel = AndroidNotificationChannel(
    _channelId,
    _channelName,
    description: 'Ringing full-screen alert when a contact sends an SOS',
    importance: Importance.max,
    playSound: true,
    sound: _sound,
    audioAttributesUsage: AudioAttributesUsage.alarm,
    enableVibration: true,
  );

  static Future<void> initialize() async {
    if (_initialized) return;

    await _plugin.initialize(
      const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      ),
      onDidReceiveNotificationResponse: _onNotificationResponse,
    );

    await _plugin
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(_channel);

    _initialized = true;
  }

  /// Shows the ringing, full-screen-capable notification. Called from the
  /// background isolate too, so it initializes the plugin itself.
  static Future<void> showAlarm(Map<String, String> data) async {
    await initialize();

    await _plugin.show(
      _notificationId,
      data['title'] ?? '🚨 SOS ALERT',
      data['body'] ?? 'Someone needs help. Tap to see location.',
      NotificationDetails(
        android: AndroidNotificationDetails(
          _channelId,
          _channelName,
          channelDescription: _channel.description,
          importance: Importance.max,
          priority: Priority.max,
          category: AndroidNotificationCategory.alarm,
          visibility: NotificationVisibility.public,
          fullScreenIntent: true,
          ongoing: true,
          autoCancel: false,
          playSound: true,
          sound: _sound,
          audioAttributesUsage: AudioAttributesUsage.alarm,
          additionalFlags: Int32List.fromList([_flagInsistent]),
          enableVibration: true,
          ticker: 'SOS alert',
        ),
      ),
      payload: jsonEncode(data),
    );
  }

  /// Opens the full-screen alert in the app. Does nothing if it is already open.
  static void openAlert(Map<String, String> data) {
    final router = AppRouter.router;
    if (router == null || _alertScreenOpen) return;

    _alertScreenOpen = true;
    router.push('/sos-alert', extra: data);
  }

  /// Called by the alert screen when it closes: stops the alarm and re-arms opening.
  static Future<void> onAlertClosed() async {
    _alertScreenOpen = false;
    await _plugin.cancel(_notificationId);
  }

  /// If the app was launched by tapping the alarm while it was closed, open the alert.
  static Future<void> openFromLaunchIfNeeded() async {
    await initialize();

    final details = await _plugin.getNotificationAppLaunchDetails();
    final payload = details?.notificationResponse?.payload;
    if (details?.didNotificationLaunchApp != true || payload == null) return;

    // Let the splash screen and its redirect finish before pushing the alert.
    await Future.delayed(const Duration(seconds: 4));
    openAlert(_decode(payload));
  }

  static void _onNotificationResponse(NotificationResponse response) {
    final payload = response.payload;
    if (payload == null) return;
    openAlert(_decode(payload));
  }

  static Map<String, String> _decode(String payload) {
    final decoded = jsonDecode(payload) as Map<String, dynamic>;
    return decoded.map((key, value) => MapEntry(key, value?.toString() ?? ''));
  }
}
