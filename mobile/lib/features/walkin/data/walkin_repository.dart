import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/katalog_produk.dart';
import '../domain/walkin_transaksi.dart';

/// Repository transaksi walk-in & katalog produk untuk aplikasi Kasir Android (US-24).
class WalkInRepository {
  WalkInRepository({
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

  /// Ambil katalog produk beserta harga walk-in dari `GET /api/v1/katalog`.
  Future<List<KatalogProduk>> fetchKatalog() async {
    final token = await _requireToken();
    final payload = await _apiClient.get(
      '/api/v1/katalog',
      bearerToken: token,
    );

    final rawData = payload['data'];
    if (rawData is! List) {
      throw const ApiException(
        message: 'Format data katalog dari server tidak valid.',
      );
    }

    final produkList = <KatalogProduk>[];
    for (final item in rawData) {
      if (item is Map<String, dynamic>) {
        final produk = KatalogProduk.fromJson(item);
        if (produk.produk.isNotEmpty) {
          produkList.add(produk);
        }
      }
    }

    return produkList;
  }

  /// Simpan transaksi walk-in ke `POST /api/v1/transaksi/walk-in`.
  ///
  /// Klien hanya mengirim daftar `{produk, jumlah}` dan `metode_bayar`.
  /// `cabang_id`, `total_harga`, dan `status` dihitung penuh di backend.
  Future<WalkInTransaksiResult> simpanWalkIn({
    required List<Map<String, Object>> items,
    required MetodePembayaranWalkIn metodeBayar,
  }) async {
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/transaksi/walk-in',
      bearerToken: token,
      body: {
        'items': items,
        'metode_bayar': metodeBayar.apiValue,
      },
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons server tidak valid saat menyimpan transaksi.',
      );
    }

    return WalkInTransaksiResult.fromJson(rawData);
  }
}
