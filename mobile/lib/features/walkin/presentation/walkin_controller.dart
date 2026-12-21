import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/walkin_repository.dart';
import '../domain/katalog_produk.dart';
import '../domain/walkin_transaksi.dart';

/// Controller form transaksi walk-in & galon baru di aplikasi Kasir Android (US-24).
class WalkInController extends ChangeNotifier {
  WalkInController({
    required WalkInRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  /// Batas maksimal total galon per transaksi, sama dengan `KeranjangService::MAKSIMAL_STAF`.
  static const int maxTotalGalon = 500;

  final WalkInRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  List<KatalogProduk> _katalog = const [];
  final Map<String, int> _keranjang = {};
  MetodePembayaranWalkIn _metodeBayar = MetodePembayaranWalkIn.tunai;

  bool _isLoadingKatalog = false;
  bool _isSubmitting = false;
  bool _katalogLoaded = false;

  String? _katalogError;
  String? _submitError;
  bool _isAmbiguousNetworkError = false;
  WalkInTransaksiResult? _transaksiTerakhir;

  List<KatalogProduk> get katalog => _katalog;
  MetodePembayaranWalkIn get metodeBayar => _metodeBayar;
  bool get isLoadingKatalog => _isLoadingKatalog;
  bool get isSubmitting => _isSubmitting;
  bool get katalogLoaded => _katalogLoaded;
  String? get katalogError => _katalogError;
  String? get submitError => _submitError;
  bool get isAmbiguousNetworkError => _isAmbiguousNetworkError;
  WalkInTransaksiResult? get transaksiTerakhir => _transaksiTerakhir;

  int jumlahProduk(String kode) => _keranjang[kode] ?? 0;

  int get totalGalon {
    var total = 0;
    for (final qty in _keranjang.values) {
      total += qty;
    }
    return total;
  }

  /// Estimasi total harga di tampilan berdasarkan katalog yang dimuat dari server.
  /// Total resmi tetap dihitung dan dikembalikan oleh backend saat submit.
  int get estimasiTotalHarga {
    var total = 0;
    for (final produk in _katalog) {
      total += jumlahProduk(produk.produk) * produk.hargaWalkIn;
    }
    return total;
  }

  List<({KatalogProduk produk, int jumlah, int subtotal})> get rincianTerpilih {
    final hasil = <({KatalogProduk produk, int jumlah, int subtotal})>[];
    for (final produk in _katalog) {
      final qty = jumlahProduk(produk.produk);
      if (qty > 0) {
        hasil.add((
          produk: produk,
          jumlah: qty,
          subtotal: qty * produk.hargaWalkIn,
        ));
      }
    }
    return hasil;
  }

  /// Muat katalog produk dari backend (`GET /api/v1/katalog`).
  Future<void> loadKatalog() async {
    if (_isLoadingKatalog) {
      return;
    }

    _isLoadingKatalog = true;
    _katalogError = null;
    notifyListeners();

    try {
      final items = await _repository.fetchKatalog();
      _katalog = items;
      _katalogLoaded = true;
      _resetKeranjangKeDefault();
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _katalogError = e.message;
    } finally {
      _isLoadingKatalog = false;
      notifyListeners();
    }
  }

  void ubahJumlah(String kode, int delta) {
    final current = jumlahProduk(kode);
    final nextRaw = current + delta;
    if (nextRaw < 0) {
      _keranjang[kode] = 0;
      notifyListeners();
      return;
    }

    final totalLain = totalGalon - current;
    final sisaBatas = maxTotalGalon - totalLain;
    if (sisaBatas <= 0 && delta > 0) {
      _submitError = 'Jumlah galon maksimal $maxTotalGalon per transaksi.';
      _isAmbiguousNetworkError = false;
      notifyListeners();
      return;
    }

    final clamped = nextRaw > sisaBatas ? sisaBatas : nextRaw;
    _keranjang[kode] = clamped;

    if (nextRaw > sisaBatas) {
      _submitError = 'Jumlah galon maksimal $maxTotalGalon per transaksi.';
      _isAmbiguousNetworkError = false;
    } else if (_submitError != null && !_isAmbiguousNetworkError) {
      _submitError = null;
    }
    notifyListeners();
  }

  void pilihMetode(MetodePembayaranWalkIn metode) {
    if (_metodeBayar == metode) {
      return;
    }
    _metodeBayar = metode;
    notifyListeners();
  }

  void tutupKonfirmasi() {
    if (_transaksiTerakhir != null) {
      _transaksiTerakhir = null;
      notifyListeners();
    }
  }

  /// Kirim transaksi walk-in ke backend (`POST /api/v1/transaksi/walk-in`).
  ///
  /// Tidak pernah melakukan kirim ulang otomatis. Jika gagal karena timeout atau
  /// gangguan jaringan (`statusCode == null`), keranjang dipertahankan dan kasir
  /// diminta mengecek daftar transaksi sebelum mencoba lagi.
  Future<bool> simpan() async {
    if (_isSubmitting) {
      return false;
    }

    final total = totalGalon;
    if (total < 1) {
      _submitError = 'Pilih minimal 1 galon sebelum menyimpan transaksi.';
      _isAmbiguousNetworkError = false;
      notifyListeners();
      return false;
    }

    if (total > maxTotalGalon) {
      _submitError = 'Jumlah galon maksimal $maxTotalGalon per transaksi.';
      _isAmbiguousNetworkError = false;
      notifyListeners();
      return false;
    }

    final itemsPayload = <Map<String, Object>>[];
    for (final produk in _katalog) {
      final qty = jumlahProduk(produk.produk);
      if (qty > 0) {
        itemsPayload.add({
          'produk': produk.produk,
          'jumlah': qty,
        });
      }
    }

    _isSubmitting = true;
    _submitError = null;
    _isAmbiguousNetworkError = false;
    _transaksiTerakhir = null;
    notifyListeners();

    try {
      final hasil = await _repository.simpanWalkIn(
        items: itemsPayload,
        metodeBayar: _metodeBayar,
      );

      _transaksiTerakhir = hasil;
      _metodeBayar = MetodePembayaranWalkIn.tunai;
      _resetKeranjangKeDefault();
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return false;
      }

      if (e.statusCode == null) {
        _isAmbiguousNetworkError = true;
        _submitError =
            'Koneksi terputus atau habis waktu. Transaksi tidak dikirim ulang otomatis. '
            'Silakan cek daftar transaksi di web terlebih dahulu sebelum mencoba lagi '
            'agar tidak tercatat ganda.';
      } else {
        _isAmbiguousNetworkError = false;
        _submitError = e.message;
      }
      notifyListeners();
      return false;
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }

  void _resetKeranjangKeDefault() {
    _keranjang.clear();
    for (final produk in _katalog) {
      _keranjang[produk.produk] = 0;
    }
    if (_katalog.any((p) => p.produk == 'isi_ulang')) {
      _keranjang['isi_ulang'] = 1;
    }
  }
}
