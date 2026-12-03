import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ServerConfig {
  static const String _prefBaseUrlKey = 'cbt_server_base_url';
  static const String _prefDeviceIdKey = 'cbt_device_fingerprint';

  static String get defaultHostUrl {
    if (kIsWeb) {
      return 'http://127.0.0.1:8000';
    }
    if (defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2:8000';
    }
    return 'http://127.0.0.1:8000';
  }

  static String normalizeHostUrl(String raw) {
    var trimmed = raw.trim();
    if (trimmed.isEmpty) return defaultHostUrl;
    if (!trimmed.startsWith('http://') && !trimmed.startsWith('https://')) {
      trimmed = 'http://$trimmed';
    }
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    if (trimmed.endsWith('/api/v1')) {
      trimmed = trimmed.substring(0, trimmed.length - '/api/v1'.length);
    }
    return trimmed;
  }

  static String toApiBaseUrl(String hostUrl) {
    return '${normalizeHostUrl(hostUrl)}/api/v1';
  }

  static Future<String> loadHostUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_prefBaseUrlKey);
    if (saved == null || saved.trim().isEmpty) {
      return defaultHostUrl;
    }
    return normalizeHostUrl(saved);
  }

  static Future<String> saveHostUrl(String rawUrl) async {
    final normalized = normalizeHostUrl(rawUrl);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_prefBaseUrlKey, normalized);
    return normalized;
  }

  static Future<String> getOrCreateDeviceFingerprint() async {
    final prefs = await SharedPreferences.getInstance();
    final cached = prefs.getString(_prefDeviceIdKey);
    if (cached != null && cached.isNotEmpty) {
      return cached;
    }

    String fingerprint = 'flutter-${DateTime.now().microsecondsSinceEpoch}';
    try {
      final deviceInfo = DeviceInfoPlugin();
      if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
        final android = await deviceInfo.androidInfo;
        fingerprint = 'android-${android.id}-${android.model}'.replaceAll(' ', '_');
      } else if (kIsWeb) {
        final web = await deviceInfo.webBrowserInfo;
        fingerprint = 'flutter-web-${web.browserName.name}-${DateTime.now().millisecondsSinceEpoch}';
      }
    } catch (_) {
      // Gunakan fallback fingerprint jika plugin platform tidak tersedia
    }

    await prefs.setString(_prefDeviceIdKey, fingerprint);
    return fingerprint;
  }
}

class ServerUrlNotifier extends Notifier<String> {
  @override
  String build() {
    _hydrate();
    return ServerConfig.defaultHostUrl;
  }

  Future<void> _hydrate() async {
    final saved = await ServerConfig.loadHostUrl();
    state = saved;
  }

  Future<void> updateHostUrl(String rawUrl) async {
    final saved = await ServerConfig.saveHostUrl(rawUrl);
    state = saved;
  }
}

final serverHostUrlProvider = NotifierProvider<ServerUrlNotifier, String>(
  ServerUrlNotifier.new,
);
