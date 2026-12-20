import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/core/storage/token_storage.dart';
import 'package:auflow_mobile/features/auth/data/auth_repository.dart';
import 'package:auflow_mobile/features/auth/domain/staff_role.dart';
import 'package:auflow_mobile/features/auth/domain/staff_user.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

class MemoryTokenStorage implements TokenStorage {
  String? token;
  int deleteCalls = 0;

  @override
  Future<void> saveToken(String token) async {
    this.token = token;
  }

  @override
  Future<String?> readToken() async => token;

  @override
  Future<void> deleteToken() async {
    deleteCalls++;
    token = null;
  }
}

Map<String, dynamic> _userPayload({
  String role = 'kasir',
  String roleLabel = 'Kasir',
  bool isActive = true,
  int? cabangId = 1,
}) {
  return {
    'id': 3,
    'name': 'Kasir Auflow',
    'email': 'kasir@auflow.test',
    'role': role,
    'role_label': roleLabel,
    'cabang_id': cabangId,
    'is_active': isActive,
    'cabang': cabangId != null
        ? {
            'id': cabangId,
            'nama': 'Cabang Dadok Tunggul Hitam',
            'alamat': 'Jl. Utama Dadok Tunggul Hitam',
            'is_active': true,
          }
        : null,
  };
}

void main() {
  group('StaffUser.tryFromJson', () {
    test('menerima kasir dan kurir aktif dengan cabang_id', () {
      final kasir = StaffUser.tryFromJson(_userPayload(role: 'kasir'));
      final kurir = StaffUser.tryFromJson(
        _userPayload(role: 'kurir', roleLabel: 'Kurir'),
      );

      expect(kasir?.role, StaffRole.kasir);
      expect(kurir?.role, StaffRole.kurir);
    });

    test('menolak super_admin, admin_cabang, akun nonaktif, dan tanpa cabang', () {
      expect(
        StaffUser.tryFromJson(
          _userPayload(role: 'super_admin', roleLabel: 'Super Admin', cabangId: null),
        ),
        isNull,
      );
      expect(
        StaffUser.tryFromJson(
          _userPayload(role: 'admin_cabang', roleLabel: 'Admin Cabang'),
        ),
        isNull,
      );
      expect(
        StaffUser.tryFromJson(_userPayload(isActive: false)),
        isNull,
      );
      expect(
        StaffUser.tryFromJson(_userPayload(cabangId: null)),
        isNull,
      );
    });
  });

  group('AuthRepository', () {
    test('login kasir menyimpan token Sanctum ke TokenStorage', () async {
      final storage = MemoryTokenStorage();
      final client = MockClient((request) async {
        expect(request.url.toString(), 'http://10.0.2.2:8000/api/v1/auth/login');
        expect(request.headers['Accept'], 'application/json');
        expect(request.headers['Connection'], 'close');

        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['email'], 'kasir@auflow.test');
        expect(body['password'], 'password');

        return http.Response(
          jsonEncode({
            'message': 'Login berhasil.',
            'token': 'sanctum-token-123',
            'token_type': 'Bearer',
            'user': _userPayload(role: 'kasir'),
          }),
          200,
        );
      });

      final repo = AuthRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final user = await repo.login(
        email: ' kasir@auflow.test ',
        password: 'password',
      );

      expect(user.role, StaffRole.kasir);
      expect(user.namaCabang, 'Cabang Dadok Tunggul Hitam');
      expect(await storage.readToken(), 'sanctum-token-123');
    });

    test('menolak login jika payload user memiliki role yang tidak sah tanpa menyimpan token', () async {
      final storage = MemoryTokenStorage();
      final client = MockClient((request) async {
        return http.Response(
          jsonEncode({
            'token': 'token-harus-ditolak',
            'user': _userPayload(role: 'admin_cabang', roleLabel: 'Admin Cabang'),
          }),
          200,
        );
      });

      final repo = AuthRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      await expectLater(
        () => repo.login(email: 'admin@auflow.test', password: 'password'),
        throwsA(isA<ApiException>().having((e) => e.statusCode, 'statusCode', 403)),
      );
      expect(await storage.readToken(), isNull);
    });

    test('restoreSession menghapus token bila server mengembalikan 401 atau 403', () async {
      for (final statusCode in [401, 403]) {
        final storage = MemoryTokenStorage()..token = 'token-lama';
        final client = MockClient((request) async {
          expect(request.headers['Authorization'], 'Bearer token-lama');
          return http.Response(
            jsonEncode({'message': 'Token dicabut.'}),
            statusCode,
          );
        });

        final repo = AuthRepository(
          apiClient: ApiClient(httpClient: client),
          tokenStorage: storage,
        );

        final user = await repo.restoreSession();
        expect(user, isNull);
        expect(await storage.readToken(), isNull);
        expect(storage.deleteCalls, 1);
      }
    });

    test('logout tetap menghapus token lokal meski endpoint logout gagal', () async {
      final storage = MemoryTokenStorage()..token = 'token-aktif';
      final client = MockClient((request) async {
        return http.Response('{"message":"Server error"}', 500);
      });

      final repo = AuthRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      await repo.logout();
      expect(await storage.readToken(), isNull);
      expect(storage.deleteCalls, 1);
    });

    test('rate limit 429 dan kegagalan koneksi menghasilkan ApiException aman tanpa menyimpan token', () async {
      final storage = MemoryTokenStorage();
      final client429 = MockClient((request) async {
        return http.Response(
          jsonEncode({'message': 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 45 detik.'}),
          429,
        );
      });

      final repo429 = AuthRepository(
        apiClient: ApiClient(httpClient: client429),
        tokenStorage: storage,
      );

      await expectLater(
        () => repo429.login(email: 'kasir@auflow.test', password: 'salah'),
        throwsA(
          isA<ApiException>()
              .having((e) => e.statusCode, 'statusCode', 429)
              .having((e) => e.message, 'message', contains('45 detik')),
        ),
      );
      expect(await storage.readToken(), isNull);

      final clientOffline = MockClient((request) async {
        throw const SocketException('Connection refused');
      });
      final repoOffline = AuthRepository(
        apiClient: ApiClient(httpClient: clientOffline),
        tokenStorage: storage,
      );

      await expectLater(
        () => repoOffline.login(email: 'kasir@auflow.test', password: 'password'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.message,
            'message',
            contains('Tidak dapat terhubung ke server Auflow'),
          ),
        ),
      );
    });
  });
}
