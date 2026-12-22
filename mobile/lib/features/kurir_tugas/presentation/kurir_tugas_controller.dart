import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/kurir_tugas_repository.dart';
import '../domain/kurir_tugas.dart';

/// Controller daftar tugas pengiriman milik Kurir Android (US-26).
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

  bool _isLoading = false;
  bool _hasLoaded = false;
  String? _errorMessage;
  int _requestSequence = 0;

  TabTugasKurir get tab => _tab;
  List<KurirTugas> get tugasList => _tugasList;
  int get jumlahAktif => _jumlahAktif;
  bool get isLoading => _isLoading;
  bool get hasLoaded => _hasLoaded;
  String? get errorMessage => _errorMessage;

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
}
