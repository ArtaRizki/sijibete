import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../config/server_config.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final bool isNetworkError;

  const ApiException(
    this.message, {
    this.statusCode,
    this.isNetworkError = false,
  });

  @override
  String toString() => message;
}

class DioClient {
  final Dio _dio;
  String? _bearerToken;

  DioClient({required String hostUrl})
      : _dio = Dio(
          BaseOptions(
            baseUrl: ServerConfig.toApiBaseUrl(hostUrl),
            connectTimeout: const Duration(seconds: 10),
            receiveTimeout: const Duration(seconds: 15),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          ),
        ) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          if (_bearerToken != null && _bearerToken!.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $_bearerToken';
          }
          handler.next(options);
        },
      ),
    );
  }

  void setHostUrl(String hostUrl) {
    _dio.options.baseUrl = ServerConfig.toApiBaseUrl(hostUrl);
  }

  void setBearerToken(String? token) {
    _bearerToken = token;
  }

  Future<Map<String, dynamic>> get(String path, {String? overrideHostUrl}) async {
    try {
      final url = overrideHostUrl != null
          ? '${ServerConfig.toApiBaseUrl(overrideHostUrl)}$path'
          : path;
      final res = await _dio.get<dynamic>(url);
      return _asMap(res.data);
    } on DioException catch (e) {
      throw _mapError(e);
    }
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? data,
  }) async {
    try {
      final res = await _dio.post<dynamic>(path, data: data);
      return _asMap(res.data);
    } on DioException catch (e) {
      throw _mapError(e);
    }
  }

  Map<String, dynamic> _asMap(dynamic data) {
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    return {'data': data};
  }

  ApiException _mapError(DioException e) {
    final status = e.response?.statusCode;
    final body = e.response?.data;

    if (e.type == DioExceptionType.connectionTimeout ||
        e.type == DioExceptionType.receiveTimeout ||
        e.type == DioExceptionType.sendTimeout ||
        e.type == DioExceptionType.connectionError) {
      return const ApiException(
        'Tidak dapat terhubung ke server CBT. Periksa alamat IP server atau koneksi Wi-Fi Anda.',
        isNetworkError: true,
      );
    }

    if (body is Map) {
      final errors = body['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final firstField = errors.values.first;
        if (firstField is List && firstField.isNotEmpty) {
          return ApiException(firstField.first.toString(), statusCode: status);
        }
      }
      if (body['message'] != null && body['message'].toString().isNotEmpty) {
        return ApiException(body['message'].toString(), statusCode: status);
      }
    }

    return ApiException(
      'Terjadi kesalahan server (${status ?? 'jaringan'}). Silakan coba lagi.',
      statusCode: status,
      isNetworkError: status == null,
    );
  }
}

final dioClientProvider = Provider<DioClient>((ref) {
  final hostUrl = ref.watch(serverHostUrlProvider);
  final client = DioClient(hostUrl: hostUrl);
  return client;
});
