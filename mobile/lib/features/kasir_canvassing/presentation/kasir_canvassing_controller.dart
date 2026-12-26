import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../../kurir_canvassing/domain/kurir_canvassing.dart';
import '../data/kasir_canvassing_repository.dart';
import '../domain/kasir_canvassing.dart';

class VerifikasiActionResult {
  const VerifikasiActionResult({required this.success, this.message});

  final bool success;
  final String? message;
}

/// State halaman verifikasi canvassing Kasir (US-32).
class KasirCanvassingController extends ChangeNotifier {
  KasirCanvassingController({
    required KasirCanvassingRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  /// Sama dengan `VerifikasiCanvassingService::PANJANG_MINIMAL_ALASAN` / `PANJANG_MAKSIMAL_ALASAN`.
  static const int alasanMinimal = 5;
  static const int alasanMaksimal = 500;

  final KasirCanvassingRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  TabVerifikasiCanvassing _tab = TabVerifikasiCanvassing.menunggu;
  List<KasirCanvassingCatatan> _catatanList = const [];
  Map<TabVerifikasiCanvassing, int> _jumlahPerTab = const {};
  int _menungguGalon = 0;
  int _menungguSetoran = 0;
  bool _isLoading = false;
  bool _hasLoaded = false;
  int? _updatingId;
  String? _errorMessage;
  int _permintaanTerakhir = 0;

  TabVerifikasiCanvassing get tab => _tab;
  List<KasirCanvassingCatatan> get catatanList => _catatanList;
  int jumlahTab(TabVerifikasiCanvassing tab) => _jumlahPerTab[tab] ?? 0;
  int get menungguGalon => _menungguGalon;
  int get menungguSetoran => _menungguSetoran;
  bool get isLoading => _isLoading;
  bool get hasLoaded => _hasLoaded;
  int? get updatingId => _updatingId;
  String? get errorMessage => _errorMessage;

  bool isUpdating(int id) => _updatingId == id;

  /// Validasi alasan di aplikasi; server tetap memvalidasi ulang.
  static String? validasiAlasan(String alasan) {
    final panjang = alasan.trim().length;
    if (panjang == 0) {
      return 'Keterangan wajib diisi.';
    }
    if (panjang < alasanMinimal) {
      return 'Keterangan minimal $alasanMinimal karakter.';
    }
    if (panjang > alasanMaksimal) {
      return 'Keterangan maksimal $alasanMaksimal karakter.';
    }
    return null;
  }

  Future<void> pilihTab(TabVerifikasiCanvassing tab) async {
    if (_tab == tab && _hasLoaded) {
      return;
    }
    _tab = tab;
    _catatanList = const [];
    notifyListeners();
    await loadCatatan();
  }

  Future<void> loadCatatan() async {
    // Hanya respons dari permintaan terakhir yang dipakai, agar pindah tab cepat tidak tertimpa data lama.
    final nomorPermintaan = ++_permintaanTerakhir;
    final tabDiminta = _tab;

    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await _repository.fetchCatatan(tabDiminta);
      if (nomorPermintaan != _permintaanTerakhir) {
        return;
      }
      _catatanList = result.catatanList;
      _jumlahPerTab = result.jumlahPerTab;
      _menungguGalon = result.menungguGalon;
      _menungguSetoran = result.menungguSetoran;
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

  Future<VerifikasiActionResult> terima(
    KasirCanvassingCatatan catatan, {
    String? catatanKasir,
  }) {
    return _verifikasi(
      catatan,
      () => _repository.terima(transaksiId: catatan.id, catatan: catatanKasir),
      (hasil) => 'Pembayaran canvassing #CV-${hasil.id} dicatat sesuai.',
    );
  }

  Future<VerifikasiActionResult> tolak(
    KasirCanvassingCatatan catatan, {
    required String alasan,
  }) {
    final kesalahan = validasiAlasan(alasan);
    if (kesalahan != null) {
      return Future.value(
        VerifikasiActionResult(success: false, message: kesalahan),
      );
    }

    return _verifikasi(
      catatan,
      () => _repository.tolak(transaksiId: catatan.id, alasan: alasan),
      (hasil) =>
          'Pembayaran canvassing #CV-${hasil.id} dicatat tidak sesuai dan dikembalikan ke kurir.',
    );
  }

  /// Satu aksi verifikasi dalam satu waktu; tanpa kirim ulang otomatis saat jaringan putus.
  Future<VerifikasiActionResult> _verifikasi(
    KasirCanvassingCatatan catatan,
    Future<KasirCanvassingCatatan> Function() kirim,
    String Function(KasirCanvassingCatatan hasil) pesanBerhasil,
  ) async {
    if (_updatingId != null) {
      return const VerifikasiActionResult(success: false);
    }

    _updatingId = catatan.id;
    _errorMessage = null;
    notifyListeners();

    try {
      final hasil = await kirim();
      _terapkanHasil(hasil);
      return VerifikasiActionResult(success: true, message: pesanBerhasil(hasil));
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return const VerifikasiActionResult(success: false);
      }

      _errorMessage = e.statusCode == null
          ? '${e.message} Muat ulang daftar dulu sebelum mencoba lagi, karena verifikasi mungkin sudah tersimpan.'
          : e.message;
      return VerifikasiActionResult(success: false, message: _errorMessage);
    } finally {
      _updatingId = null;
      notifyListeners();
    }
  }

  void _terapkanHasil(KasirCanvassingCatatan hasil) {
    final tetapTampil = switch (_tab) {
      TabVerifikasiCanvassing.menunggu => hasil.menungguVerifikasi,
      TabVerifikasiCanvassing.semua => true,
      _ => false,
    };

    _catatanList = [
      for (final item in _catatanList)
        if (item.id != hasil.id) item else if (tetapTampil) hasil,
    ];

    final jumlah = Map<TabVerifikasiCanvassing, int>.from(_jumlahPerTab);
    final tabTujuan = hasil.status == StatusCanvassing.tervalidasi
        ? TabVerifikasiCanvassing.tervalidasi
        : TabVerifikasiCanvassing.ditolak;
    jumlah[TabVerifikasiCanvassing.menunggu] =
        ((jumlah[TabVerifikasiCanvassing.menunggu] ?? 0) - 1).clamp(0, 1 << 30);
    jumlah[tabTujuan] = (jumlah[tabTujuan] ?? 0) + 1;
    _jumlahPerTab = jumlah;

    _menungguGalon = (_menungguGalon - hasil.jumlahGalon).clamp(0, 1 << 30);
    _menungguSetoran = (_menungguSetoran - hasil.totalHarga).clamp(0, 1 << 30);
  }
}
