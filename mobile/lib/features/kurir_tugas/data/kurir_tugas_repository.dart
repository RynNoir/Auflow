import 'dart:typed_data';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/kurir_tugas.dart';

/// Repository daftar tugas pengantaran untuk Kurir Android (US-26).
class KurirTugasRepository {
  KurirTugasRepository({
    required ApiClient apiClient,
    required TokenStorage tokenStorage,
  })  : _apiClient = apiClient,
        _tokenStorage = tokenStorage;

  final ApiClient _apiClient;
  final TokenStorage _tokenStorage;

  Future<String> _requireToken() async {
    final token = await _tokenStorage.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
        statusCode: 401,
        message: 'Sesi masuk Anda telah berakhir. Silakan masuk kembali.',
      );
    }
    return token;
  }

  /// Ambil daftar tugas milik kurir login dari `GET /api/v1/kurir/tugas`.
  Future<KurirTugasDaftarResult> fetchTugas({
    TabTugasKurir tab = TabTugasKurir.aktif,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/kurir/tugas?tab=${tab.apiValue}',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format daftar tugas dari server tidak valid.',
      );
    }

    final tugasList = <KurirTugas>[];
    for (final entry in rawData) {
      if (entry is Map<String, dynamic>) {
        tugasList.add(KurirTugas.fromJson(entry));
      }
    }

    final rawMeta = payload['meta'];
    final metaMap = rawMeta is Map<String, dynamic> ? rawMeta : const <String, dynamic>{};
    final jumlahAktif = (metaMap['jumlah_aktif'] as num?)?.toInt() ??
        (tab == TabTugasKurir.aktif ? tugasList.length : 0);
    final rawQrUrl = metaMap['qr_url'];
    final qrUrl = rawQrUrl is String && rawQrUrl.trim().isNotEmpty
        ? _apiClient.resolveMediaUrl(rawQrUrl)
        : null;

    return KurirTugasDaftarResult(
      tab: TabTugasKurir.fromApi(metaMap['tab'] as String? ?? tab.apiValue),
      jumlahAktif: jumlahAktif,
      tugasList: tugasList,
      qrUrl: qrUrl,
    );
  }

  /// Perbarui status tugas COD lewat `POST /api/v1/kurir/tugas/{id}/status` (US-27).
  Future<KurirTugas> updateStatus({
    required int transaksiId,
    required StatusTugasCod statusBaru,
    bool pembayaranDikonfirmasi = false,
  }) async {
    final token = await _requireToken();
    final body = <String, dynamic>{
      'status': statusBaru.apiValue,
    };

    if (statusBaru == StatusTugasCod.selesai) {
      body['pembayaran_dikonfirmasi'] = pembayaranDikonfirmasi;
    }

    final payload = await _apiClient.post(
      '/api/v1/kurir/tugas/$transaksiId/status',
      body: body,
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons pembaruan status dari server tidak valid.',
      );
    }

    return KurirTugas.fromJson(rawData);
  }

  /// Ambil bytes gambar QR statis cabang milik kurir login.
  Future<Uint8List?> fetchQrBytes() async {
    final token = await _requireToken();
    return _apiClient.fetchCabangQrBytes(bearerToken: token);
  }
}
