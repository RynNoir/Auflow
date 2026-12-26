import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/kasir_pesanan_repository.dart';
import '../domain/kasir_pesanan.dart';

class PenugasanActionResult {
  const PenugasanActionResult({required this.success, this.message});

  final bool success;
  final String? message;
}

/// State halaman pesanan COD & penugasan kurir Kasir (US-32).
class KasirPesananController extends ChangeNotifier {
  KasirPesananController({
    required KasirPesananRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  final KasirPesananRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  TabPesananKasir _tab = TabPesananKasir.aktif;
  List<KasirPesanan> _pesananList = const [];
  int _jumlahAktif = 0;
  int _jumlahBelumAdaKurir = 0;
  bool _isLoading = false;
  bool _hasLoaded = false;
  int? _updatingId;
  String? _errorMessage;
  int _permintaanTerakhir = 0;

  TabPesananKasir get tab => _tab;
  List<KasirPesanan> get pesananList => _pesananList;
  int get jumlahAktif => _jumlahAktif;
  int get jumlahBelumAdaKurir => _jumlahBelumAdaKurir;
  bool get isLoading => _isLoading;
  bool get hasLoaded => _hasLoaded;
  int? get updatingId => _updatingId;
  String? get errorMessage => _errorMessage;

  bool isUpdating(int id) => _updatingId == id;

  Future<void> pilihTab(TabPesananKasir tab) async {
    if (_tab == tab && _hasLoaded) {
      return;
    }
    _tab = tab;
    _pesananList = const [];
    notifyListeners();
    await loadPesanan();
  }

  Future<void> loadPesanan() async {
    // Hanya respons dari permintaan terakhir yang dipakai, agar pindah tab cepat tidak tertimpa data lama.
    final nomorPermintaan = ++_permintaanTerakhir;

    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await _repository.fetchPesanan(_tab);
      if (nomorPermintaan != _permintaanTerakhir) {
        return;
      }
      _pesananList = result.pesananList;
      _jumlahAktif = result.jumlahAktif;
      _jumlahBelumAdaKurir = result.jumlahBelumAdaKurir;
      _hasLoaded = true;
    } on ApiException catch (e) {
      if (nomorPermintaan != _permintaanTerakhir) {
        return;
      }
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _errorMessage = e.message;
    } finally {
      if (nomorPermintaan == _permintaanTerakhir) {
        _isLoading = false;
        notifyListeners();
      }
    }
  }

  /// Ambil kurir aktif untuk lembar pilihan. Melempar [ApiException] selain sesi berakhir.
  Future<List<KurirPilihan>?> muatKurir() async {
    try {
      return await _repository.fetchKurir();
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return null;
      }
      rethrow;
    }
  }

  /// Tugaskan atau ganti kurir. Tanpa kirim ulang otomatis saat jaringan putus.
  Future<PenugasanActionResult> tugaskanKurir({
    required KasirPesanan pesanan,
    required KurirPilihan kurir,
  }) async {
    if (_updatingId != null) {
      return const PenugasanActionResult(success: false);
    }

    _updatingId = pesanan.id;
    _errorMessage = null;
    notifyListeners();

    try {
      final hasil = await _repository.tugaskanKurir(
        pesananId: pesanan.id,
        kurirId: kurir.id,
      );

      if (!pesanan.sudahAdaKurir && hasil.sudahAdaKurir) {
        _jumlahBelumAdaKurir = (_jumlahBelumAdaKurir - 1).clamp(0, 1 << 30);
      }
      _pesananList = [
        for (final item in _pesananList)
          if (item.id == hasil.id) hasil else item,
      ];

      return PenugasanActionResult(
        success: true,
        message: 'Kurir ${hasil.namaKurir ?? kurir.nama} ditugaskan ke pesanan #COD-${hasil.id}.',
      );
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return const PenugasanActionResult(success: false);
      }

      _errorMessage = e.statusCode == null
          ? '${e.message} Muat ulang daftar dulu sebelum mencoba lagi, karena penugasan mungkin sudah tersimpan.'
          : e.message;
      return PenugasanActionResult(success: false, message: _errorMessage);
    } finally {
      _updatingId = null;
      notifyListeners();
    }
  }
}
