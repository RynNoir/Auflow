import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/kurir_canvassing_repository.dart';
import '../domain/kurir_canvassing.dart';

class CanvassingActionResult {
  const CanvassingActionResult({
    required this.success,
    this.message,
  });

  final bool success;
  final String? message;
}

class KurirCanvassingController extends ChangeNotifier {
  KurirCanvassingController({
    required KurirCanvassingRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  static const int jumlahMaksimal = 500;

  final KurirCanvassingRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  List<KurirCanvassingCatatan> _catatanList = const [];
  int _jumlahDitolak = 0;
  int _hargaSatuan = 7000;
  String? _qrUrl;
  Uint8List? _qrBytes;
  bool _isLoading = false;
  bool _hasLoaded = false;
  bool _isSubmitting = false;
  int? _updatingId;
  String? _errorMessage;
  String? _formError;
  bool _isNetworkUncertain = false;

  int _jumlahGalon = 1;
  MetodePembayaranCanvassing _metodeBayar = MetodePembayaranCanvassing.tunai;
  bool _qrDikonfirmasi = false;

  List<KurirCanvassingCatatan> get catatanList => _catatanList;
  int get jumlahDitolak => _jumlahDitolak;
  int get hargaSatuan => _hargaSatuan;
  String? get qrUrl => _qrUrl;
  Uint8List? get qrBytes => _qrBytes;
  bool get isLoading => _isLoading;
  bool get hasLoaded => _hasLoaded;
  bool get isSubmitting => _isSubmitting;
  int? get updatingId => _updatingId;
  String? get errorMessage => _errorMessage;
  String? get formError => _formError;
  bool get isNetworkUncertain => _isNetworkUncertain;

  int get jumlahGalon => _jumlahGalon;
  MetodePembayaranCanvassing get metodeBayar => _metodeBayar;
  bool get qrDikonfirmasi => _qrDikonfirmasi;
  int get perkiraanTotal => _jumlahGalon * _hargaSatuan;

  bool isUpdating(int id) => _updatingId == id;

  void setJumlahGalon(int nilai) {
    final clamped = nilai.clamp(1, jumlahMaksimal);
    if (_jumlahGalon != clamped || _formError != null) {
      _jumlahGalon = clamped;
      _formError = null;
      notifyListeners();
    }
  }

  void tambahJumlah(int delta) {
    setJumlahGalon(_jumlahGalon + delta);
  }

  void pilihMetode(MetodePembayaranCanvassing metode) {
    if (_metodeBayar != metode) {
      _metodeBayar = metode;
      _qrDikonfirmasi = false;
      _formError = null;
      notifyListeners();
    }
  }

  void setQrDikonfirmasi(bool nilai) {
    if (_qrDikonfirmasi != nilai || _formError != null) {
      _qrDikonfirmasi = nilai;
      _formError = null;
      notifyListeners();
    }
  }

  void clearFormError() {
    if (_formError != null || _isNetworkUncertain) {
      _formError = null;
      _isNetworkUncertain = false;
      notifyListeners();
    }
  }

  Future<void> loadCatatan() async {
    if (_isLoading) {
      return;
    }

    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await _repository.fetchCatatan();
      _catatanList = result.catatanList;
      _jumlahDitolak = result.jumlahDitolak;
      _hargaSatuan = result.hargaSatuan;
      final previousQrUrl = _qrUrl;
      _qrUrl = result.qrUrl;
      if (result.qrUrl == null) {
        _qrBytes = null;
      } else if (result.qrUrl != previousQrUrl || _qrBytes == null) {
        _muatQrBytes(result.qrUrl!);
      }
      _hasLoaded = true;
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _errorMessage = e.message;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Simpan catatan canvassing baru. Tidak melakukan auto-retry saat jaringan putus/timeout.
  Future<CanvassingActionResult> simpanCatatan() async {
    if (_isSubmitting) {
      return const CanvassingActionResult(success: false);
    }

    if (_jumlahGalon < 1 || _jumlahGalon > jumlahMaksimal) {
      _formError = 'Jumlah galon harus antara 1 dan $jumlahMaksimal.';
      notifyListeners();
      return CanvassingActionResult(success: false, message: _formError);
    }

    if (_metodeBayar == MetodePembayaranCanvassing.qr && !_qrDikonfirmasi) {
      _formError = 'Konfirmasi bukti pembayaran QR terlebih dahulu.';
      notifyListeners();
      return CanvassingActionResult(success: false, message: _formError);
    }

    _isSubmitting = true;
    _formError = null;
    _isNetworkUncertain = false;
    notifyListeners();

    try {
      final hasil = await _repository.simpanCatatan(
        jumlahGalon: _jumlahGalon,
        metodeBayar: _metodeBayar,
      );

      _jumlahGalon = 1;
      _metodeBayar = MetodePembayaranCanvassing.tunai;
      _qrDikonfirmasi = false;
      _catatanList = [hasil, ..._catatanList];
      _hasLoaded = true;

      return CanvassingActionResult(
        success: true,
        message:
            'Catatan #CV-${hasil.id} tersimpan dan menunggu verifikasi pembayaran oleh kasir.',
      );
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return const CanvassingActionResult(success: false);
      }

      if (e.statusCode == null) {
        _isNetworkUncertain = true;
        _formError =
            '${e.message} Jangan langsung kirim ulang; periksa daftar catatan terlebih dahulu untuk menghindari duplikasi.';
      } else {
        _formError = e.message;
      }

      return CanvassingActionResult(success: false, message: _formError);
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }

  /// Perbaiki catatan canvassing yang ditolak. Tidak melakukan auto-retry saat jaringan putus/timeout.
  Future<CanvassingActionResult> perbaikiCatatan({
    required KurirCanvassingCatatan catatan,
    required int jumlahGalon,
    required MetodePembayaranCanvassing metodeBayar,
  }) async {
    if (_updatingId != null) {
      return const CanvassingActionResult(success: false);
    }

    _updatingId = catatan.id;
    _errorMessage = null;
    notifyListeners();

    try {
      final hasil = await _repository.perbaikiCatatan(
        transaksiId: catatan.id,
        jumlahGalon: jumlahGalon,
        metodeBayar: metodeBayar,
      );

      _catatanList = _sortCatatan([
        for (final item in _catatanList)
          if (item.id == hasil.id) hasil else item,
      ]);
      _jumlahDitolak = _catatanList.where((c) => c.bisaDiperbaiki).length;

      return CanvassingActionResult(
        success: true,
        message:
            'Catatan #CV-${hasil.id} diperbaiki dan dikirim lagi ke kasir.',
      );
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return const CanvassingActionResult(success: false);
      }

      _errorMessage = e.statusCode == null
          ? '${e.message} Jangan kirim ulang sebelum memuat ulang daftar catatan.'
          : e.message;

      return CanvassingActionResult(success: false, message: _errorMessage);
    } finally {
      _updatingId = null;
      notifyListeners();
    }
  }

  List<KurirCanvassingCatatan> _sortCatatan(
    List<KurirCanvassingCatatan> items,
  ) {
    final sorted = [...items];
    sorted.sort((a, b) {
      final aDitolak = a.status == StatusCanvassing.ditolak ? 0 : 1;
      final bDitolak = b.status == StatusCanvassing.ditolak ? 0 : 1;
      if (aDitolak != bDitolak) {
        return aDitolak.compareTo(bDitolak);
      }
      return b.id.compareTo(a.id);
    });
    return sorted;
  }

  Future<void> _muatQrBytes(String targetQrUrl) async {
    try {
      final bytes = await _repository.fetchQrBytes();
      if (bytes != null && _qrUrl == targetQrUrl) {
        _qrBytes = bytes;
        notifyListeners();
      }
    } on ApiException {
      // Abaikan kegagalan prefetch QR; widget akan fallback ke Image.network.
    }
  }
}
