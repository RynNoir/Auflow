import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/kurir_canvassing/data/kurir_canvassing_repository.dart';
import 'package:auflow_mobile/features/kurir_canvassing/presentation/kurir_canvassing_controller.dart';
import 'package:auflow_mobile/features/kurir_canvassing/presentation/kurir_canvassing_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Widget _buildPage({
  required MockClient client,
  Future<void> Function([String? notice])? onSessionExpired,
}) {
  final storage = MemoryTokenStorage()..token = 'kurir-token';
  final repo = KurirCanvassingRepository(
    apiClient: ApiClient(httpClient: client),
    tokenStorage: storage,
  );
  final controller = KurirCanvassingController(
    repository: repo,
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );

  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: KurirCanvassingPage(controller: controller),
    ),
  );
}

void main() {
  testWidgets('menyimpan catatan tunai dan menampilkan empty state awal tanpa data pelanggan', (
    tester,
  ) async {
    var postCalled = false;

    final client = MockClient((request) async {
      if (request.method == 'GET' && request.url.path == '/api/v1/kurir/canvassing') {
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {'jumlah_ditolak': 0, 'harga_satuan': 7000, 'qr_url': null},
          }),
          200,
        );
      }
      if (request.method == 'POST' && request.url.path == '/api/v1/transaksi/canvassing') {
        postCalled = true;
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['jumlah_galon'], 6);
        expect(body['metode_bayar'], 'tunai');

        return http.Response(
          jsonEncode({
            'message': 'Tersimpan',
            'data': {
              'id': 50,
              'cabang_id': 1,
              'jumlah_galon': 6,
              'total_harga': 42000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'menunggu_verifikasi',
              'status_label': 'Menunggu verifikasi pembayaran',
              'tanggal': '2026-12-23',
              'created_at': '2026-12-23T16:40:00',
              'alasan_tolak': null,
            },
          }),
          201,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('canvassing-empty-card')), findsOneWidget);
    expect(find.textContaining('Nama Pemesan'), findsNothing);
    expect(find.textContaining('Alamat Antar'), findsNothing);

    await tester.tap(find.byKey(const Key('canvassing-shortcut-5')));
    await tester.pump();
    expect(find.text('Rp42.000'), findsOneWidget);

    await tester.tap(find.byKey(const Key('canvassing-simpan-button')));
    await tester.pumpAndSettle();

    expect(postCalled, isTrue);
    expect(find.byKey(const Key('canvassing-card-50')), findsOneWidget);
    expect(find.text('#CV-50 · 2026-12-23 · 16:40 · Tunai'), findsOneWidget);
    expect(find.text('Menunggu verifikasi pembayaran'), findsOneWidget);
  });

  testWidgets('metode QR menampilkan pesan netral bila QR belum diunggah dan mewajibkan konfirmasi', (
    tester,
  ) async {
    var postCount = 0;

    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {'jumlah_ditolak': 0, 'harga_satuan': 7000, 'qr_url': null},
          }),
          200,
        );
      }
      if (request.method == 'POST') {
        postCount++;
        return http.Response(
          jsonEncode({
            'data': {
              'id': 51,
              'cabang_id': 1,
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QR statis',
              'status': 'menunggu_verifikasi',
              'status_label': 'Menunggu verifikasi pembayaran',
              'tanggal': '2026-12-23',
            },
          }),
          201,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('canvassing-metode-qr')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('canvassing-qr-empty')), findsOneWidget);

    await tester.drag(find.byType(ListView), const Offset(0, -300));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('canvassing-simpan-button')));
    await tester.pumpAndSettle();
    expect(postCount, 0);
    expect(find.text('Konfirmasi bukti pembayaran QR terlebih dahulu.'), findsOneWidget);

    await tester.tap(find.byKey(const Key('canvassing-konfirmasi-qr')));
    await tester.pump();
    await tester.tap(find.byKey(const Key('canvassing-simpan-button')));
    await tester.pumpAndSettle();

    expect(postCount, 1);
    expect(find.byKey(const Key('canvassing-card-51')), findsOneWidget);
  });

  testWidgets('catatan ditolak menampilkan alasan ter-escape dan bisa diperbaiki kembali ke menunggu verifikasi', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 77,
                'cabang_id': 1,
                'jumlah_galon': 5,
                'total_harga': 35000,
                'metode_bayar': 'tunai',
                'metode_bayar_label': 'Tunai',
                'status': 'ditolak',
                'status_label': 'Pembayaran tidak sesuai',
                'tanggal': '2026-12-22',
                'alasan_tolak': 'Kurang Rp7.000 <script>alert(1)</script>',
              },
            ],
            'meta': {'jumlah_ditolak': 1, 'harga_satuan': 7000, 'qr_url': null},
          }),
          200,
        );
      }
      if (request.method == 'POST' && request.url.path == '/api/v1/kurir/canvassing/77/perbaiki') {
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['jumlah_galon'], 4);
        expect(body['metode_bayar'], 'tunai');

        return http.Response(
          jsonEncode({
            'message': 'Diperbaiki',
            'data': {
              'id': 77,
              'cabang_id': 1,
              'jumlah_galon': 4,
              'total_harga': 28000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'menunggu_verifikasi',
              'status_label': 'Menunggu verifikasi pembayaran',
              'tanggal': '2026-12-22',
              'alasan_tolak': null,
            },
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('canvassing-badge-ditolak')), findsOneWidget);
    await tester.drag(find.byType(ListView), const Offset(0, -500));
    await tester.pumpAndSettle();
    expect(
      find.text('Pembayaran tidak sesuai: Kurang Rp7.000 <script>alert(1)</script>'),
      findsOneWidget,
    );

    await tester.ensureVisible(find.byKey(const Key('perbaiki-canvassing-77')));
    await tester.tap(find.byKey(const Key('perbaiki-canvassing-77')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('dialog-perbaiki-canvassing')), findsOneWidget);
    await tester.enterText(find.byKey(const Key('dialog-perbaiki-jumlah')), '4');
    await tester.pump();
    await tester.tap(find.byKey(const Key('dialog-perbaiki-submit')));
    await tester.pumpAndSettle();

    expect(find.text('Menunggu verifikasi pembayaran'), findsOneWidget);
    expect(find.byKey(const Key('perbaiki-canvassing-77')), findsNothing);
  });

  testWidgets('anti double-submit dan error jaringan tidak melakukan auto-retry', (
    tester,
  ) async {
    final completer = Completer<http.Response>();
    var postCount = 0;

    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {'jumlah_ditolak': 0, 'harga_satuan': 7000, 'qr_url': null},
          }),
          200,
        );
      }
      postCount++;
      return completer.future;
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('canvassing-simpan-button')));
    await tester.pump();
    await tester.tap(find.byKey(const Key('canvassing-simpan-button')));
    await tester.pump();

    expect(postCount, 1);
    expect(find.text('Menyimpan…'), findsOneWidget);

    completer.completeError(const SocketException('offline'));
    await tester.pumpAndSettle();

    expect(postCount, 1);
    expect(find.textContaining('Jangan langsung kirim ulang'), findsOneWidget);
  });

  testWidgets('respons 401 saat memuat daftar memanggil onSessionExpired', (
    tester,
  ) async {
    var expiredCalled = false;

    final client = MockClient((request) async {
      return http.Response(jsonEncode({'message': 'Token dicabut.'}), 401);
    });

    await tester.pumpWidget(
      _buildPage(
        client: client,
        onSessionExpired: ([_]) async {
          expiredCalled = true;
        },
      ),
    );
    await tester.pumpAndSettle();

    expect(expiredCalled, isTrue);
  });
}
