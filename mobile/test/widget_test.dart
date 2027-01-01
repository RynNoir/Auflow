import 'dart:async';
import 'dart:convert';

import 'package:auflow_mobile/app.dart';
import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/features/auth/data/auth_repository.dart';
import 'package:auflow_mobile/features/auth/presentation/auth_controller.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Widget _buildApp({
  required MockClient client,
  MemoryTokenStorage? storage,
  bool autoRestoreSession = true,
}) {
  final tokenStorage = storage ?? MemoryTokenStorage();
  final repository = AuthRepository(
    apiClient: ApiClient(httpClient: client),
    tokenStorage: tokenStorage,
  );
  final controller = AuthController(repository: repository);

  return AuflowApp(
    authController: controller,
    autoRestoreSession: autoRestoreSession,
  );
}

void main() {
  testWidgets('validasi client-side menahan input kosong dan format email salah', (
    tester,
  ) async {
    var apiCalled = false;
    final client = MockClient((request) async {
      apiCalled = true;
      return http.Response('{}', 200);
    });

    await tester.pumpWidget(_buildApp(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pumpAndSettle();

    expect(find.text('Email staf wajib diisi.'), findsOneWidget);
    expect(find.text('Kata sandi wajib diisi.'), findsOneWidget);
    expect(apiCalled, isFalse);

    await tester.enterText(find.byKey(const Key('login-email-field')), 'bukan-email');
    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pumpAndSettle();

    expect(find.text('Format email tidak valid.'), findsOneWidget);
    expect(apiCalled, isFalse);

    // Tombol tampilkan/sembunyikan kata sandi dapat diubah-ubah
    expect(find.byIcon(Icons.visibility_outlined), findsOneWidget);
    await tester.tap(find.byKey(const Key('toggle-password-visibility')));
    await tester.pump();
    expect(find.byIcon(Icons.visibility_off_outlined), findsOneWidget);
  });

  testWidgets('kasir login berhasil menyimpan token dan menampilkan menu khusus kasir', (
    tester,
  ) async {
    final storage = MemoryTokenStorage();
    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/auth/login') {
        return http.Response(
          jsonEncode({
            'token': 'token-kasir-xyz',
            'user': {
              'id': 3,
              'name': 'Kasir Velisa',
              'email': 'kasir@auflow.test',
              'role': 'kasir',
              'role_label': 'Kasir',
              'cabang_id': 1,
              'is_active': true,
              'cabang': {
                'id': 1,
                'nama': 'Cabang Dadok Tunggul Hitam',
                'alamat': 'Padang',
                'is_active': true,
              },
            },
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'produk': 'isi_ulang',
                'nama': 'Air isi ulang',
                'jenis_item': 'isi_ulang',
                'harga_walk_in': 6000,
                'harga_cod': 7000,
              },
            ],
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildApp(client: client, storage: storage));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('login-email-field')),
      'kasir@auflow.test',
    );
    await tester.enterText(
      find.byKey(const Key('login-password-field')),
      'password',
    );
    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pumpAndSettle();

    expect(await storage.readToken(), 'token-kasir-xyz');
    expect(find.byKey(const Key('nav-kasir')), findsOneWidget);
    expect(find.byKey(const Key('nav-kurir')), findsNothing);
    expect(find.text('Kasir Velisa'), findsOneWidget);
    expect(find.text('Cabang Dadok Tunggul Hitam'), findsOneWidget);
    expect(find.text('Walk-in'), findsOneWidget);
    expect(find.text('Telp/WA'), findsOneWidget);
    expect(find.text('Canvassing'), findsOneWidget);
    expect(find.text('Pesanan COD'), findsOneWidget);
    expect(find.text('Tugas Antar'), findsNothing);

    await tester.tap(find.text('Telp/WA'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('kasir-tab-cod')), findsOneWidget);
    expect(find.text('Input Pesanan COD Telepon/WA'), findsOneWidget);
  });

  testWidgets('kurir login berhasil menampilkan menu khusus kurir tanpa menu kasir', (
    tester,
  ) async {
    final storage = MemoryTokenStorage();
    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/auth/login') {
        return http.Response(
          jsonEncode({
            'token': 'token-kurir-xyz',
            'user': {
              'id': 4,
              'name': 'Kurir Budi <script>alert(1)</script>',
              'email': 'kurir@auflow.test',
              'role': 'kurir',
              'role_label': 'Kurir',
              'cabang_id': 2,
              'is_active': true,
              'cabang': {
                'id': 2,
                'nama': 'Cabang Siteba',
                'alamat': 'Padang',
                'is_active': true,
              },
            },
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/kurir/tugas') {
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {'tab': 'aktif', 'jumlah_aktif': 0},
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/kurir/canvassing') {
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {'jumlah_ditolak': 0, 'harga_satuan': 7000, 'qr_url': null},
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildApp(client: client, storage: storage));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('login-email-field')),
      'kurir@auflow.test',
    );
    await tester.enterText(
      find.byKey(const Key('login-password-field')),
      'password',
    );
    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pumpAndSettle();

    expect(await storage.readToken(), 'token-kurir-xyz');
    expect(find.byKey(const Key('nav-kurir')), findsOneWidget);
    expect(find.byKey(const Key('nav-kasir')), findsNothing);
    expect(find.text('Kurir Budi <script>alert(1)</script>'), findsOneWidget);
    expect(find.text('Cabang Siteba'), findsOneWidget);
    expect(find.text('Tugas Antar'), findsOneWidget);
    expect(find.text('QRIS'), findsOneWidget);
    expect(find.text('Canvassing'), findsOneWidget);
    expect(find.text('Walk-in'), findsNothing);
    expect(find.text('Telp/WA'), findsNothing);
    expect(
      tester.getCenter(find.text('Tugas Antar')).dx,
      lessThan(tester.getCenter(find.text('QRIS')).dx),
    );
    expect(
      tester.getCenter(find.text('QRIS')).dx,
      lessThan(tester.getCenter(find.text('Canvassing')).dx),
    );

    await tester.tap(find.text('QRIS'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('kurir-tab-qris')), findsOneWidget);
    expect(find.byKey(const Key('qris-kosong')), findsOneWidget);

    await tester.tap(find.text('Canvassing'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('kurir-tab-canvassing')), findsOneWidget);
  });

  testWidgets('role selain kasir/kurir dan akun nonaktif ditolak dengan pesan error aman', (
    tester,
  ) async {
    final storage = MemoryTokenStorage();
    final client = MockClient((request) async {
      return http.Response(
        jsonEncode({
          'message': 'Hanya akun Kasir dan Kurir yang dapat masuk ke aplikasi Android.',
        }),
        403,
      );
    });

    await tester.pumpWidget(_buildApp(client: client, storage: storage));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('login-email-field')),
      'admin.cabang@auflow.test',
    );
    await tester.enterText(
      find.byKey(const Key('login-password-field')),
      'password',
    );
    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pumpAndSettle();

    expect(await storage.readToken(), isNull);
    expect(find.byKey(const Key('login-error-banner')), findsOneWidget);
    expect(
      find.text('Hanya akun Kasir dan Kurir yang dapat masuk ke aplikasi Android.'),
      findsOneWidget,
    );
  });

  testWidgets('sesi tersimpan dipulihkan otomatis dan logout mencabut token', (
    tester,
  ) async {
    final storage = MemoryTokenStorage()..token = 'saved-token';
    var logoutCalled = false;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/auth/me') {
        return http.Response(
          jsonEncode({
            'user': {
              'id': 3,
              'name': 'Kasir Terpulihkan',
              'email': 'kasir@auflow.test',
              'role': 'kasir',
              'role_label': 'Kasir',
              'cabang_id': 1,
              'is_active': true,
              'cabang': {
                'id': 1,
                'nama': 'Cabang Dadok Tunggul Hitam',
                'alamat': 'Padang',
                'is_active': true,
              },
            },
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/auth/logout') {
        logoutCalled = true;
        return http.Response(jsonEncode({'message': 'Logout berhasil.'}), 200);
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildApp(client: client, storage: storage));
    await tester.pumpAndSettle();

    expect(find.text('Kasir Terpulihkan'), findsOneWidget);

    await tester.tap(find.byKey(const Key('logout-button')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('confirm-logout-button')));
    await tester.pumpAndSettle();

    expect(logoutCalled, isTrue);
    expect(await storage.readToken(), isNull);
    expect(find.byKey(const Key('login-submit-button')), findsOneWidget);
    expect(find.text('Anda telah keluar dari aplikasi.'), findsOneWidget);
  });

  testWidgets('tombol submit dinonaktifkan saat request berjalan untuk mencegah double-submit', (
    tester,
  ) async {
    final completer = Completer<http.Response>();
    var loginRequests = 0;

    final client = MockClient((request) {
      loginRequests++;
      return completer.future;
    });

    await tester.pumpWidget(
      _buildApp(client: client, autoRestoreSession: false),
    );
    // Pastikan status langsung unauthenticated pada uji double-submit
    final element = tester.element(find.byType(AuflowApp));
    final app = element.widget as AuflowApp;
    await app.authController.logout();
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('login-email-field')),
      'kasir@auflow.test',
    );
    await tester.enterText(
      find.byKey(const Key('login-password-field')),
      'password',
    );

    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pump();
    await tester.tap(find.byKey(const Key('login-submit-button')));
    await tester.pump();

    expect(loginRequests, 1);
    expect(find.text('Memproses…'), findsOneWidget);

    completer.complete(
      http.Response(
        jsonEncode({'message': 'Email atau kata sandi salah.'}),
        422,
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Email atau kata sandi salah.'), findsOneWidget);
  });
}
