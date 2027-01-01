import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/cod_pesanan.dart';

/// Repository katalog harga COD, pencarian pelanggan, dan penyimpanan pesanan COD manual (US-25).
class CodManualRepository {
  CodManualRepository({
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

  /// Muat katalog produk dengan harga kanal COD dari `GET /api/v1/katalog`.
  Future<List<KatalogProdukCod>> fetchKatalog() async {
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

    final produkList = <KatalogProdukCod>[];
    for (final item in rawData) {
      if (item is Map<String, dynamic>) {
        final produk = KatalogProdukCod.fromJson(item);
        if (produk.produk.isNotEmpty) {
          produkList.add(produk);
        }
      }
    }

    return produkList;
  }

  /// Cari data pelanggan dengan nomor HP lengkap (`GET /api/v1/pelanggan?no_hp=...`).
  /// Mengembalikan `null` jika nomor belum tersimpan.
  Future<PelangganLookup?> cariPelanggan(String noHp) async {
    final token = await _requireToken();
    final pathWithQuery = Uri(
      path: '/api/v1/pelanggan',
      queryParameters: {'no_hp': noHp.trim()},
    ).toString();

    final payload = await _apiClient.get(
      pathWithQuery,
      bearerToken: token,
    );

    if (!payload.containsKey('data')) {
      throw const ApiException(
        message: 'Format data pelanggan dari server tidak valid.',
      );
    }

    final rawData = payload['data'];
    if (rawData == null) {
      return null;
    }

    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Format data pelanggan dari server tidak valid.',
      );
    }

    return PelangganLookup.fromJson(rawData);
  }

  /// Satu halaman daftar pelanggan dari semua cabang (`GET /api/v1/pelanggan/daftar`),
  /// dicari lewat nama atau potongan nomor HP.
  Future<HalamanPelanggan> daftarPelanggan({
    String cari = '',
    int halaman = 1,
  }) async {
    final token = await _requireToken();
    final query = <String, String>{'halaman': '$halaman'};
    if (cari.trim().isNotEmpty) {
      query['cari'] = cari.trim();
    }

    final payload = await _apiClient.get(
      Uri(path: '/api/v1/pelanggan/daftar', queryParameters: query).toString(),
      bearerToken: token,
    );

    final rawData = payload['data'];
    final rawMeta = payload['meta'];
    if (rawData is! List || rawMeta is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Format daftar pelanggan dari server tidak valid.',
      );
    }

    return HalamanPelanggan(
      items: [
        for (final item in rawData)
          if (item is Map<String, dynamic>) PelangganDaftarItem.fromJson(item),
      ],
      halaman: (rawMeta['halaman'] as num?)?.toInt() ?? halaman,
      halamanTerakhir: (rawMeta['halaman_terakhir'] as num?)?.toInt() ?? halaman,
      total: (rawMeta['total'] as num?)?.toInt() ?? 0,
    );
  }

  /// Simpan pesanan COD manual ke `POST /api/v1/transaksi/cod`.
  ///
  /// Klien hanya mengirim data pemesan, daftar `{produk, jumlah}`, dan `metode_bayar`.
  /// `cabang_id`, `total_harga`, `pelanggan_id`, dan `status` (`diproses`) diatur penuh oleh backend.
  Future<CodPesananResult> simpanCod({
    required String namaPemesan,
    required String noHpPemesan,
    required String alamatAntar,
    required List<Map<String, Object>> items,
    required MetodePembayaranCod metodeBayar,
    String lokasiAntar = '',
  }) async {
    final lokasi = lokasiAntar.trim();
    final token = await _requireToken();
    final payload = await _apiClient.post(
      '/api/v1/transaksi/cod',
      bearerToken: token,
      body: {
        'nama_pemesan': namaPemesan.trim(),
        'no_hp_pemesan': noHpPemesan.trim(),
        'alamat_antar': alamatAntar.trim(),
        // Tautan Google Maps opsional; domainnya divalidasi backend.
        if (lokasi.isNotEmpty) 'lokasi_antar': lokasi,
        'items': items,
        'metode_bayar': metodeBayar.apiValue,
      },
    );

    final rawData = payload['data'];
    if (rawData is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons server tidak valid saat menyimpan pesanan COD.',
      );
    }

    return CodPesananResult.fromJson(rawData);
  }
}
