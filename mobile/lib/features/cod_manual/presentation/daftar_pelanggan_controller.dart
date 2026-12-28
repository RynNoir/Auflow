import 'dart:async';

import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/cod_manual_repository.dart';
import '../domain/cod_pesanan.dart';

/// State panel daftar pelanggan di form COD manual: pencarian, muat lebih banyak, dan error.
class DaftarPelangganController extends ChangeNotifier {
  DaftarPelangganController({
    required CodManualRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
    this.jedaCari = const Duration(milliseconds: 350),
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  final CodManualRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  /// Jeda setelah kasir berhenti mengetik sebelum pencarian dikirim.
  final Duration jedaCari;

  final List<PelangganDaftarItem> _items = [];
  String _cari = '';
  int _halaman = 0;
  bool _adaBerikutnya = false;
  bool _isLoading = false;
  String? _error;
  Timer? _timerCari;
  int _permintaanTerakhir = 0;
  bool _disposed = false;

  List<PelangganDaftarItem> get items => List.unmodifiable(_items);
  String get cari => _cari;
  bool get adaBerikutnya => _adaBerikutnya;
  bool get isLoading => _isLoading;
  String? get error => _error;
  bool get sudahDimuat => _halaman > 0;

  /// Muat halaman pertama untuk kata kunci saat ini.
  Future<void> muatAwal() => _muat(halaman: 1);

  /// Tambahkan halaman berikutnya ke bawah daftar.
  Future<void> muatLagi() async {
    if (_isLoading || !_adaBerikutnya) {
      return;
    }
    await _muat(halaman: _halaman + 1);
  }

  /// Simpan kata kunci dan cari ulang setelah kasir berhenti mengetik.
  void ubahCari(String teks) {
    _cari = teks.trim();
    _timerCari?.cancel();
    _timerCari = Timer(jedaCari, muatAwal);
  }

  Future<void> _muat({required int halaman}) async {
    final nomorPermintaan = ++_permintaanTerakhir;
    _isLoading = true;
    _error = null;
    _beritahu();

    try {
      final hasil = await _repository.daftarPelanggan(
        cari: _cari,
        halaman: halaman,
      );

      // Abaikan jawaban dari pencarian lama yang datang terlambat.
      if (nomorPermintaan != _permintaanTerakhir) {
        return;
      }

      if (halaman == 1) {
        _items.clear();
      }
      _items.addAll(hasil.items);
      _halaman = hasil.halaman;
      _adaBerikutnya = hasil.adaBerikutnya;
    } on ApiException catch (e) {
      if (nomorPermintaan != _permintaanTerakhir) {
        return;
      }
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _error = e.message;
    } finally {
      if (nomorPermintaan == _permintaanTerakhir) {
        _isLoading = false;
        _beritahu();
      }
    }
  }

  void _beritahu() {
    if (!_disposed) {
      notifyListeners();
    }
  }

  @override
  void dispose() {
    _disposed = true;
    _timerCari?.cancel();
    super.dispose();
  }
}
