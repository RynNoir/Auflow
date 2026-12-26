import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/kasir_pesanan.dart';

/// Repository daftar pesanan COD & penugasan kurir untuk Kasir Android (US-32).
class KasirPesananRepository {
  KasirPesananRepository({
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

  /// Ambil pesanan COD cabang dari `GET /api/v1/kasir/pesanan?tab=...`.
  Future<KasirPesananDaftarResult> fetchPesanan(TabPesananKasir tab) async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/kasir/pesanan?tab=${tab.apiValue}',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format daftar pesanan dari server tidak valid.',
      );
    }

    final rawMeta = payload['meta'];
    final meta =
        rawMeta is Map<String, dynamic> ? rawMeta : const <String, dynamic>{};

    return KasirPesananDaftarResult(
      pesananList: [
        for (final entry in rawData)
          if (entry is Map<String, dynamic>) KasirPesanan.fromJson(entry),
      ],
      jumlahAktif: (meta['jumlah_aktif'] as num?)?.toInt() ?? 0,
      jumlahBelumAdaKurir:
          (meta['jumlah_belum_ada_kurir'] as num?)?.toInt() ?? 0,
    );
  }

  /// Ambil kurir aktif di cabang Kasir dari `GET /api/v1/kasir/kurir`.
  Future<List<KurirPilihan>> fetchKurir() async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/kasir/kurir',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format daftar kurir dari server tidak valid.',
      );
    }

    return [
      for (final entry in rawData)
        if (entry is Map<String, dynamic>) KurirPilihan.fromJson(entry),
    ];
  }

  /// Tugaskan atau ganti kurir via `POST /api/v1/kasir/pesanan/{id}/kurir`.
  Future<KasirPesanan> tugaskanKurir({
    required int pesananId,
    required int kurirId,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/kasir/pesanan/$pesananId/kurir',
      body: {'kurir_id': kurirId},
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons penugasan kurir dari server tidak valid.',
      );
    }

    return KasirPesanan.fromJson(rawData);
  }
}
