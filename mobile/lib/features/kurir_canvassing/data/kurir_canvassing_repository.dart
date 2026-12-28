import 'dart:typed_data';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/kurir_canvassing.dart';

/// Repository pencatatan & perbaikan canvassing untuk Kurir Android (US-28).
class KurirCanvassingRepository {
  KurirCanvassingRepository({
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

  /// Ambil daftar catatan canvassing milik kurir login dari `GET /api/v1/kurir/canvassing`.
  Future<KurirCanvassingDaftarResult> fetchCatatan() async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/kurir/canvassing',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format daftar canvassing dari server tidak valid.',
      );
    }

    final catatanList = <KurirCanvassingCatatan>[];
    for (final entry in rawData) {
      if (entry is Map<String, dynamic>) {
        catatanList.add(KurirCanvassingCatatan.fromJson(entry));
      }
    }

    final rawMeta = payload['meta'];
    final metaMap =
        rawMeta is Map<String, dynamic> ? rawMeta : const <String, dynamic>{};
    final jumlahDitolak = (metaMap['jumlah_ditolak'] as num?)?.toInt() ??
        catatanList.where((c) => c.bisaDiperbaiki).length;
    final hargaSatuan = (metaMap['harga_satuan'] as num?)?.toInt() ?? 7000;
    final rawQrUrl = metaMap['qr_url'];
    final qrUrl = rawQrUrl is String && rawQrUrl.trim().isNotEmpty
        ? _apiClient.resolveMediaUrl(rawQrUrl)
        : null;

    return KurirCanvassingDaftarResult(
      catatanList: catatanList,
      jumlahDitolak: jumlahDitolak,
      hargaSatuan: hargaSatuan,
      qrUrl: qrUrl,
    );
  }

  /// Simpan catatan penjualan canvassing baru via `POST /api/v1/transaksi/canvassing`.
  /// Tidak mengirim `cabang_id`, `total_harga`, atau data pelanggan.
  Future<KurirCanvassingCatatan> simpanCatatan({
    required int jumlahGalon,
    required MetodePembayaranCanvassing metodeBayar,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/transaksi/canvassing',
      body: {
        'jumlah_galon': jumlahGalon,
        'metode_bayar': metodeBayar.apiValue,
      },
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons simpan canvassing dari server tidak valid.',
      );
    }

    return KurirCanvassingCatatan.fromJson(rawData);
  }

  /// Perbaiki catatan canvassing yang ditolak kasir via `POST /api/v1/kurir/canvassing/{id}/perbaiki`.
  Future<KurirCanvassingCatatan> perbaikiCatatan({
    required int transaksiId,
    required int jumlahGalon,
    required MetodePembayaranCanvassing metodeBayar,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/kurir/canvassing/$transaksiId/perbaiki',
      body: {
        'jumlah_galon': jumlahGalon,
        'metode_bayar': metodeBayar.apiValue,
      },
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons perbaikan canvassing dari server tidak valid.',
      );
    }

    return KurirCanvassingCatatan.fromJson(rawData);
  }

  /// Ambil bytes gambar QR statis cabang milik kurir login.
  Future<Uint8List?> fetchQrBytes() async {
    final token = await _requireToken();
    return _apiClient.fetchCabangQrBytes(bearerToken: token);
  }
}
