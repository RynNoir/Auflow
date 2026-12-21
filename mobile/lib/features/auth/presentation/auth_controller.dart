import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/auth_repository.dart';
import '../domain/staff_user.dart';

enum AuthStatus {
  initializing,
  unauthenticated,
  submitting,
  authenticated,
}

class AuthController extends ChangeNotifier {
  AuthController({required AuthRepository repository})
      : _repository = repository;

  final AuthRepository _repository;

  AuthRepository get repository => _repository;

  AuthStatus _status = AuthStatus.initializing;
  StaffUser? _user;
  String? _errorMessage;
  String? _sessionNotice;
  Map<String, String> _fieldErrors = const {};
  bool _isLoggingOut = false;

  AuthStatus get status => _status;
  StaffUser? get user => _user;
  String? get errorMessage => _errorMessage;
  String? get sessionNotice => _sessionNotice;
  Map<String, String> get fieldErrors => _fieldErrors;
  bool get isSubmitting => _status == AuthStatus.submitting;
  bool get isLoggingOut => _isLoggingOut;

  /// Cek sesi tersimpan saat aplikasi dibuka.
  Future<void> restoreSession() async {
    _status = AuthStatus.initializing;
    _errorMessage = null;
    _fieldErrors = const {};
    notifyListeners();

    try {
      final staff = await _repository.restoreSession();
      if (staff != null) {
        _user = staff;
        _status = AuthStatus.authenticated;
      } else {
        _user = null;
        _status = AuthStatus.unauthenticated;
      }
    } on ApiException catch (e) {
      _user = null;
      _status = AuthStatus.unauthenticated;
      _errorMessage = e.message;
    }
    notifyListeners();
  }

  /// Proses login dengan email dan kata sandi staf.
  Future<bool> login({
    required String email,
    required String password,
  }) async {
    if (_status == AuthStatus.submitting) {
      return false;
    }

    _status = AuthStatus.submitting;
    _errorMessage = null;
    _sessionNotice = null;
    _fieldErrors = const {};
    notifyListeners();

    try {
      final staff = await _repository.login(email: email, password: password);
      _user = staff;
      _status = AuthStatus.authenticated;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _user = null;
      _status = AuthStatus.unauthenticated;
      _errorMessage = e.message;
      _fieldErrors = e.fieldErrors;
      notifyListeners();
      return false;
    }
  }

  /// Keluar dari sesi saat ini dan hapus token tersimpan.
  Future<void> logout() async {
    if (_isLoggingOut) {
      return;
    }
    _isLoggingOut = true;
    notifyListeners();

    try {
      await _repository.logout();
      _user = null;
      _errorMessage = null;
      _fieldErrors = const {};
      _sessionNotice = 'Anda telah keluar dari aplikasi.';
      _status = AuthStatus.unauthenticated;
    } finally {
      _isLoggingOut = false;
      notifyListeners();
    }
  }

  /// Tangani error 401/403 dari endpoint lain agar pengguna otomatis kembali ke login.
  Future<void> handleSessionExpired([String? notice]) async {
    await _repository.logout();
    _user = null;
    _fieldErrors = const {};
    _errorMessage = null;
    _sessionNotice = notice ?? 'Sesi berakhir atau akun dinonaktifkan. Silakan masuk kembali.';
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }

  void clearErrors() {
    if (_errorMessage != null || _fieldErrors.isNotEmpty) {
      _errorMessage = null;
      _fieldErrors = const {};
      notifyListeners();
    }
  }
}
