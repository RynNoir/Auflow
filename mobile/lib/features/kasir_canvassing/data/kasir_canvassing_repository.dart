import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/kasir_canvassing.dart';

/// Repository verifikasi pembayaran canvassing untuk Kasir Android (US-32).
class KasirCanvassingRepository {
  KasirCanvassingRepository({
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

  /// Ambil catatan canvassing cabang dari `GET /api/v1/kasir/canvassing?tab=...`.
  Future<KasirCanvassingDaftarResult> fetchCatatan(
    TabVerifikasiCanvassing tab,
  ) async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/kasir/canvassing?tab=${tab.apiValue}',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format daftar canvassing dari server tidak valid.',
      );
    }

    final catatanList = <KasirCanvassingCatatan>[
      for (final entry in rawData)
        if (entry is Map<String, dynamic>) KasirCanvassingCatatan.fromJson(entry),
    ];

    final rawMeta = payload['meta'];
    final meta =
        rawMeta is Map<String, dynamic> ? rawMeta : const <String, dynamic>{};
    final rawJumlah = meta['jumlah_per_tab'];
    final jumlahMap = rawJumlah is Map<String, dynamic>
        ? rawJumlah
        : const <String, dynamic>{};

    return KasirCanvassingDaftarResult(
      catatanList: catatanList,
      jumlahPerTab: {
        for (final item in TabVerifikasiCanvassing.values)
          item: (jumlahMap[item.apiValue] as num?)?.toInt() ?? 0,
      },
      menungguGalon: (meta['menunggu_galon'] as num?)?.toInt() ?? 0,
      menungguSetoran: (meta['menunggu_setoran'] as num?)?.toInt() ?? 0,
    );
  }

  /// Terima catatan (pembayaran sesuai) via `POST /api/v1/kasir/canvassing/{id}/terima`.
  Future<KasirCanvassingCatatan> terima({
    required int transaksiId,
    String? catatan,
  }) async {
    final token = await _requireToken();
    final catatanBersih = catatan?.trim() ?? '';
    final payload = await _apiClient.post(
      '/api/v1/kasir/canvassing/$transaksiId/terima',
      body: {
        if (catatanBersih.isNotEmpty) 'catatan': catatanBersih,
      },
      bearerToken: token,
    );

    return _catatanDari(payload);
  }

  /// Tolak catatan dengan alasan wajib via `POST /api/v1/kasir/canvassing/{id}/tolak`.
  Future<KasirCanvassingCatatan> tolak({
    required int transaksiId,
    required String alasan,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/kasir/canvassing/$transaksiId/tolak',
      body: {'alasan': alasan.trim()},
      bearerToken: token,
    );

    return _catatanDari(payload);
  }

  KasirCanvassingCatatan _catatanDari(Map<String, dynamic> payload) {
    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons verifikasi canvassing dari server tidak valid.',
      );
    }
    return KasirCanvassingCatatan.fromJson(rawData);
  }
}
