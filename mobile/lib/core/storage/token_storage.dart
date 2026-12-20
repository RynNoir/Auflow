import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Kontrak penyimpanan token Sanctum yang aman.
abstract class TokenStorage {
  Future<void> saveToken(String token);

  Future<String?> readToken();

  Future<void> deleteToken();
}

/// Implementasi penyimpanan token menggunakan FlutterSecureStorage (Android Keystore).
class SecureTokenStorage implements TokenStorage {
  SecureTokenStorage({FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'auflow_sanctum_token';

  final FlutterSecureStorage _storage;

  @override
  Future<void> saveToken(String token) {
    return _storage.write(key: _tokenKey, value: token);
  }

  @override
  Future<String?> readToken() {
    return _storage.read(key: _tokenKey);
  }

  @override
  Future<void> deleteToken() {
    return _storage.delete(key: _tokenKey);
  }
}
