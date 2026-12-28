import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';

import '../config/app_config.dart';
import 'api_exception.dart';

/// Klien HTTP terpusat untuk berkomunikasi dengan REST API Auflow Laravel.
class ApiClient {
  ApiClient({
    http.Client? httpClient,
    String? baseUrl,
    Duration timeout = const Duration(seconds: 15),
  })  : _httpClient = httpClient ?? _createDefaultClient(),
        _baseUrl = _trimTrailingSlashes(baseUrl ?? AppConfig.apiBaseUrl),
        _timeout = timeout;

  final http.Client _httpClient;
  final String _baseUrl;
  final Duration _timeout;

  static http.Client _createDefaultClient() {
    // Nonaktifkan keep-alive/idle pool agar server `php artisan serve` di Windows
    // tidak tersumbat oleh soket yang dibiarkan terbuka antar-request.
    final ioClient = HttpClient()..idleTimeout = Duration.zero;
    return IOClient(ioClient);
  }

  static String _trimTrailingSlashes(String url) {
    var result = url.trim();
    while (result.endsWith('/')) {
      result = result.substring(0, result.length - 1);
    }
    return result;
  }

  Uri buildUri(String path) {
    final normalizedPath = path.startsWith('/') ? path : '/$path';
    return Uri.parse('$_baseUrl$normalizedPath');
  }

  /// Normalisasi URL media dari server (mis. `qr_url`) agar `localhost`/`127.0.0.1`
  /// mengikuti host `baseUrl` saat berjalan di Android Emulator (`10.0.2.2`).
  String resolveMediaUrl(String url) {
    final trimmed = url.trim();
    if (trimmed.isEmpty) {
      return trimmed;
    }

    if (trimmed.startsWith('/')) {
      return buildUri(trimmed).toString();
    }

    final parsed = Uri.tryParse(trimmed);
    final base = Uri.tryParse(_baseUrl);
    if (parsed == null || base == null || !parsed.hasScheme) {
      return trimmed;
    }

    const loopbackHosts = {'localhost', '127.0.0.1', '::1'};
    if (loopbackHosts.contains(parsed.host) &&
        !loopbackHosts.contains(base.host)) {
      return parsed
          .replace(
            scheme: base.scheme,
            host: base.host,
            port: base.hasPort ? base.port : null,
          )
          .toString();
    }

    return trimmed;
  }

  /// Ambil bytes gambar QR statis cabang via endpoint API base64 JSON agar
  /// terhindar dari koneksi terputus saat server PHP dev mengirim file statis.
  Future<Uint8List?> fetchCabangQrBytes({required String bearerToken}) async {
    final payload = await get('/api/v1/cabang/qr', bearerToken: bearerToken);
    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      return null;
    }

    final rawBase64 = rawData['base64'];
    if (rawBase64 is! String || rawBase64.trim().isEmpty) {
      return null;
    }

    try {
      return base64Decode(rawBase64);
    } on FormatException {
      return null;
    }
  }

  Future<Map<String, dynamic>> get(
    String path, {
    String? bearerToken,
  }) async {
    return _send(() {
      return _httpClient.get(
        buildUri(path),
        headers: _headers(bearerToken: bearerToken),
      );
    });
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    String? bearerToken,
  }) async {
    return _send(() {
      return _httpClient.post(
        buildUri(path),
        headers: _headers(bearerToken: bearerToken, hasBody: body != null),
        body: body != null ? jsonEncode(body) : null,
      );
    });
  }

  Map<String, String> _headers({String? bearerToken, bool hasBody = false}) {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Connection': 'close',
    };
    if (hasBody) {
      headers['Content-Type'] = 'application/json';
    }
    if (bearerToken != null && bearerToken.isNotEmpty) {
      headers['Authorization'] = 'Bearer $bearerToken';
    }
    return headers;
  }

  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() requestFn,
  ) async {
    late final http.Response response;

    try {
      response = await requestFn().timeout(_timeout);
    } on TimeoutException {
      throw const ApiException(
        message: 'Koneksi ke server habis waktu. Periksa jaringan dan coba lagi.',
      );
    } on SocketException {
      throw const ApiException(
        message: 'Tidak dapat terhubung ke server Auflow. Pastikan server aktif dan koneksi internet tersedia.',
      );
    } on http.ClientException {
      throw const ApiException(
        message: 'Gagal menghubungi server Auflow. Periksa alamat server dan koneksi Anda.',
      );
    }

    final payload = _decodeJson(response.body);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return payload;
    }

    throw _buildException(response.statusCode, payload);
  }

  Map<String, dynamic> _decodeJson(String body) {
    if (body.trim().isEmpty) {
      return <String, dynamic>{};
    }
    try {
      final decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
    } on FormatException {
      // Abaikan body non-JSON agar pesan error fallback tetap aman.
    }
    return <String, dynamic>{};
  }

  ApiException _buildException(int statusCode, Map<String, dynamic> payload) {
    final fieldErrors = <String, String>{};
    final rawErrors = payload['errors'];
    if (rawErrors is Map<String, dynamic>) {
      rawErrors.forEach((key, value) {
        if (value is List && value.isNotEmpty && value.first is String) {
          fieldErrors[key] = value.first as String;
        } else if (value is String && value.isNotEmpty) {
          fieldErrors[key] = value;
        }
      });
    }

    final serverMessage = payload['message'] is String
        ? (payload['message'] as String).trim()
        : '';

    final fallbackMessage = switch (statusCode) {
      401 => 'Sesi masuk Anda telah berakhir. Silakan masuk kembali.',
      403 => 'Akun Anda tidak memiliki akses ke aplikasi Auflow.',
      422 => fieldErrors.values.isNotEmpty
          ? fieldErrors.values.first
          : 'Data yang dimasukkan tidak valid.',
      429 => 'Terlalu banyak percobaan masuk. Tunggu beberapa saat lalu coba lagi.',
      _ => 'Terjadi gangguan pada server ($statusCode). Coba lagi sebentar.',
    };

    return ApiException(
      statusCode: statusCode,
      message: serverMessage.isNotEmpty ? serverMessage : fallbackMessage,
      fieldErrors: fieldErrors,
    );
  }
}
