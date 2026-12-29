import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/kurir_tugas_repository.dart';
import '../domain/kurir_tugas.dart';

/// Hasil satu permintaan pembaruan status tugas oleh kurir.
class UpdateStatusResult {
  const UpdateStatusResult({
    required this.success,
    this.message,
    this.updatedTugas,
  });

  final bool success;
  final String? message;
  final KurirTugas? updatedTugas;
}

/// Controller daftar tugas pengiriman milik Kurir Android (US-26, US-27).
class KurirTugasController extends ChangeNotifier {
  KurirTugasController({
    required KurirTugasRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  final KurirTugasRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  TabTugasKurir _tab = TabTugasKurir.aktif;
  List<KurirTugas> _tugasList = const [];
  int _jumlahAktif = 0;
  String? _qrUrl;
  Uint8List? _qrBytes;

  bool _isLoading = false;
  bool _hasLoaded = false;
  String? _errorMessage;
  int? _updatingTugasId;
  int _requestSequence = 0;

  TabTugasKurir get tab => _tab;
  List<KurirTugas> get tugasList => _tugasList;
  int get jumlahAktif => _jumlahAktif;
  String? get qrUrl => _qrUrl;
  Uint8List? get qrBytes => _qrBytes;
  bool get isLoading => _isLoading;
  bool get hasLoaded => _hasLoaded;
  String? get errorMessage => _errorMessage;
  int? get updatingTugasId => _updatingTugasId;
  bool isUpdating(int tugasId) => _updatingTugasId == tugasId;

  Future<void> loadTugas() => _fetchForTab(_tab);

  Future<void> pilihTab(TabTugasKurir tabBaru) async {
    if (_tab == tabBaru && (_hasLoaded || _isLoading)) {
      return;
    }

    _tab = tabBaru;
    _tugasList = const [];
    _errorMessage = null;
    notifyListeners();

    await _fetchForTab(tabBaru, allowSwitchOverride: true);
  }

  /// Perbarui status tugas COD secara berurutan (US-27).
  ///
  /// - Mencegah klik ganda lewat `_updatingTugasId`.
  /// - Tidak pernah melakukan kirim ulang otomatis saat timeout/jaringan putus (`statusCode == null`).
  Future<UpdateStatusResult> perbaruiStatus({
    required KurirTugas tugas,
    required StatusTugasCod statusBaru,
    bool pembayaranDikonfirmasi = false,
  }) async {
    if (_updatingTugasId != null) {
      return const UpdateStatusResult(success: false);
    }

    _updatingTugasId = tugas.id;
    _errorMessage = null;
    notifyListeners();

    try {
      final diperbarui = await _repository.updateStatus(
        transaksiId: tugas.id,
        statusBaru: statusBaru,
        pembayaranDikonfirmasi: pembayaranDikonfirmasi,
      );

      final pesan = diperbarui.status == StatusTugasCod.selesai
          ? 'Pesanan #COD-${diperbarui.id} selesai.'
          : 'Pesanan #COD-${diperbarui.id} kini berstatus ${diperbarui.displayStatusLabel}.';

      // Perbarui daftar lokal segera agar badge/tombol langsung konsisten,
      // lalu muat ulang jumlah aktif bila pesanan selesai.
      if (diperbarui.status == StatusTugasCod.selesai && _tab == TabTugasKurir.aktif) {
        _tugasList = _tugasList.where((item) => item.id != diperbarui.id).toList();
        _jumlahAktif = _jumlahAktif > 0 ? _jumlahAktif - 1 : 0;
      } else {
        _tugasList = [
          for (final item in _tugasList)
            if (item.id == diperbarui.id) diperbarui else item,
        ];
      }

      return UpdateStatusResult(
        success: true,
        message: pesan,
        updatedTugas: diperbarui,
      );
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return UpdateStatusResult(success: false, message: e.message);
      }

      final pesan = e.statusCode == null
          ? 'Koneksi terputus atau habis waktu. Perubahan tidak dikirim ulang otomatis. '
              'Segarkan daftar tugas terlebih dahulu untuk mengecek status terbaru.'
          : e.message;

      _errorMessage = pesan;
      return UpdateStatusResult(success: false, message: pesan);
    } finally {
      _updatingTugasId = null;
      notifyListeners();
    }
  }

  Future<void> _fetchForTab(
    TabTugasKurir targetTab, {
    bool allowSwitchOverride = false,
  }) async {
    if (_isLoading && !allowSwitchOverride) {
      return;
    }

    final seq = ++_requestSequence;
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await _repository.fetchTugas(tab: targetTab);
      if (seq != _requestSequence) {
        return;
      }

      _tugasList = result.tugasList;
      _jumlahAktif = result.jumlahAktif;
      final previousQrUrl = _qrUrl;
      _qrUrl = result.qrUrl;
      if (result.qrUrl == null) {
        _qrBytes = null;
      } else if (result.qrUrl != previousQrUrl || _qrBytes == null) {
        _muatQrBytes(result.qrUrl!);
      }
      _hasLoaded = true;
    } on ApiException catch (e) {
      if (seq != _requestSequence) {
        return;
      }
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _errorMessage = e.message;
    } finally {
      if (seq == _requestSequence) {
        _isLoading = false;
        notifyListeners();
      }
    }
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
