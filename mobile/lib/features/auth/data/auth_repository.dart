import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/staff_user.dart';

class AuthRepository {
  AuthRepository({
    required ApiClient apiClient,
    required TokenStorage tokenStorage,
  })  : _apiClient = apiClient,
        _tokenStorage = tokenStorage;

  final ApiClient _apiClient;
  final TokenStorage _tokenStorage;

  ApiClient get apiClient => _apiClient;
  TokenStorage get tokenStorage => _tokenStorage;

  /// Autentikasi staf via `POST /api/v1/auth/login` dan simpan token Sanctum secara aman.
  Future<StaffUser> login({
    required String email,
    required String password,
    String deviceName = 'flutter-android',
  }) async {
    final payload = await _apiClient.post(
      '/api/v1/auth/login',
      body: {
        'email': email.trim(),
        'password': password,
        'device_name': deviceName,
      },
    );

    final token = payload['token'];
    final rawUser = payload['user'];

    if (token is! String || token.isEmpty || rawUser is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Respons server tidak valid saat memproses login.',
      );
    }

    final staff = StaffUser.tryFromJson(rawUser);
    if (staff == null) {
      await _tokenStorage.deleteToken();
      throw const ApiException(
        statusCode: 403,
        message: 'Hanya akun Kasir dan Kurir aktif yang memiliki cabang yang dapat masuk.',
      );
    }

    await _tokenStorage.saveToken(token);
    return staff;
  }

  /// Validasi token tersimpan ke server lewat `GET /api/v1/auth/me`.
  /// Menghapus token jika tidak valid, dicabut, atau peran tidak diizinkan.
  Future<StaffUser?> restoreSession() async {
    final token = await _tokenStorage.readToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final payload = await _apiClient.get(
        '/api/v1/auth/me',
        bearerToken: token,
      );

      final rawUser = payload['user'];
      if (rawUser is! Map<String, dynamic>) {
        await _tokenStorage.deleteToken();
        return null;
      }

      final staff = StaffUser.tryFromJson(rawUser);
      if (staff == null) {
        await _tokenStorage.deleteToken();
        throw const ApiException(
          statusCode: 403,
          message: 'Akun Anda tidak aktif atau tidak berhak mengakses aplikasi.',
        );
      }

      return staff;
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _tokenStorage.deleteToken();
        return null;
      }
      rethrow;
    }
  }

  /// Keluar dari aplikasi: cabut token di server (jika memungkinkan) dan hapus token lokal.
  Future<void> logout() async {
    final token = await _tokenStorage.readToken();
    try {
      if (token != null && token.isNotEmpty) {
        await _apiClient.post('/api/v1/auth/logout', bearerToken: token);
      }
    } on ApiException {
      // Tetap hapus token lokal agar sesi di perangkat benar-benar berakhir.
    } finally {
      await _tokenStorage.deleteToken();
    }
  }
}
