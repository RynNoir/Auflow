import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/walkin/data/walkin_repository.dart';
import 'package:auflow_mobile/features/walkin/presentation/walkin_controller.dart';
import 'package:auflow_mobile/features/walkin/presentation/walkin_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

final _katalogJson = jsonEncode({
  'data': [
    {
      'produk': 'isi_ulang',
      'nama': 'Air isi ulang',
      'jenis_item': 'isi_ulang',
      'harga_walk_in': 6000,
      'harga_cod': 7000,
    },
    {
      'produk': 'galon_tanpa_keran',
      'nama': 'Galon baru tanpa keran, tanpa air',
      'jenis_item': 'galon_baru',
      'harga_walk_in': 145000,
      'harga_cod': 145000,
    },
  ],
});

Widget _buildPage({
  required MockClient client,
  MemoryTokenStorage? storage,
  Future<void> Function([String? notice])? onSessionExpired,
  Duration timeout = const Duration(seconds: 15),
}) {
  final tokenStorage = storage ?? (MemoryTokenStorage()..token = 'token-kasir');
  final repo = WalkInRepository(
    apiClient: ApiClient(httpClient: client, timeout: timeout),
    tokenStorage: tokenStorage,
  );
  final controller = WalkInController(
    repository: repo,
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );

  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: WalkInPage(controller: controller),
    ),
  );
}

void main() {
  testWidgets('memuat katalog, memilih multi produk tanpa data pelanggan, simpan, dan tampilkan total backend', (
    tester,
  ) async {
    Map<String, dynamic>? submittedPayload;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/transaksi/walk-in') {
        submittedPayload = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'message': 'Transaksi walk-in berhasil disimpan.',
            'data': {
              'id': 15,
              'cabang_id': 1,
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 160000, // Sengaja berbeda dari estimasi untuk membuktikan nilai backend yang dipakai
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QR statis',
              'status': 'selesai',
              'status_label': 'Selesai',
              'tanggal': '2026-12-21',
              'items': [
                {
                  'produk': 'isi_ulang',
                  'nama': 'Air isi ulang',
                  'jumlah': 2,
                  'harga_satuan': 6000,
                  'subtotal': 12000,
                },
                {
                  'produk': 'galon_tanpa_keran',
                  'nama': 'Galon baru tanpa keran, tanpa air',
                  'jumlah': 1,
                  'harga_satuan': 145000,
                  'subtotal': 145000,
                },
              ],
            },
          }),
          201,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    // Tanpa data pelanggan
    expect(find.text('Nama Pemesan'), findsNothing);
    expect(find.text('Nomor HP'), findsNothing);
    expect(find.text('Alamat Antar'), findsNothing);

    // Default: 1 isi ulang (Rp6.000)
    expect(find.byKey(const Key('jumlah-isi_ulang')), findsOneWidget);
    expect(
      tester.widget<Text>(find.byKey(const Key('jumlah-isi_ulang'))).data,
      '1',
    );
    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-estimasi-total')))
          .data,
      'Rp6.000',
    );

    // Tambah +1 isi ulang dan +1 galon baru
    await tester.tap(find.byKey(const Key('tambah-isi_ulang')));
    await tester.tap(find.byKey(const Key('tambah-galon_tanpa_keran')));
    await tester.pumpAndSettle();

    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-estimasi-total')))
          .data,
      'Rp157.000',
    );

    // Pilih QR Statis lalu simpan
    final scrollable = find.byType(Scrollable).first;
    await tester.scrollUntilVisible(
      find.byKey(const Key('metode-qr')),
      200,
      scrollable: scrollable,
    );
    await tester.tap(find.byKey(const Key('metode-qr')));
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-submit-button')),
      200,
      scrollable: scrollable,
    );
    await tester.tap(find.byKey(const Key('walkin-submit-button')));
    await tester.pumpAndSettle();

    expect(submittedPayload, {
      'items': [
        {'produk': 'isi_ulang', 'jumlah': 2},
        {'produk': 'galon_tanpa_keran', 'jumlah': 1},
      ],
      'metode_bayar': 'qr',
    });

    // Scroll kembali ke atas untuk melihat kartu konfirmasi
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-konfirmasi-card')),
      -200,
      scrollable: scrollable,
    );

    // Konfirmasi memakai total resmi dari backend (Rp160.000)
    expect(find.byKey(const Key('walkin-konfirmasi-card')), findsOneWidget);
    expect(find.text('Transaksi #WI-15 Tersimpan'), findsOneWidget);
    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-konfirmasi-total')))
          .data,
      'Rp160.000',
    );

    // Keranjang kembali ke default (1 isi ulang, 0 galon baru)
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-estimasi-total')),
      200,
      scrollable: scrollable,
    );
    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-estimasi-total')))
          .data,
      'Rp6.000',
    );
  });

  testWidgets('batas maksimal 500 galon diterapkan pada keranjang sesuai backend', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    // Gunakan pintasan +5 sebanyak 101 kali pada isi_ulang -> tertahan di 500
    for (var i = 0; i < 101; i++) {
      await tester.tap(find.byKey(const Key('pintasan-5-isi_ulang')));
    }
    await tester.pumpAndSettle();

    expect(
      tester.widget<Text>(find.byKey(const Key('jumlah-isi_ulang'))).data,
      '500',
    );
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-submit-error-banner')),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    expect(
      find.text('Jumlah galon maksimal 500 per transaksi.'),
      findsOneWidget,
    );
  });

  testWidgets('timeout atau jaringan putus tidak retry otomatis, mempertahankan keranjang, dan menampilkan peringatan cek transaksi', (
    tester,
  ) async {
    var submitAttempts = 0;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/transaksi/walk-in') {
        submitAttempts++;
        throw const SocketException('Connection reset');
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('pintasan-5-isi_ulang')));
    await tester.pumpAndSettle();

    // 1 default + 5 = 6 galon (Rp36.000)
    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-estimasi-total')))
          .data,
      'Rp36.000',
    );

    final scrollable = find.byType(Scrollable).first;
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-submit-button')),
      200,
      scrollable: scrollable,
    );
    await tester.tap(find.byKey(const Key('walkin-submit-button')));
    await tester.pumpAndSettle();

    // Tidak boleh kirim ulang otomatis
    expect(submitAttempts, 1);

    // Peringatan tampil & meminta cek daftar transaksi di web
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-network-warning-banner')),
      -200,
      scrollable: scrollable,
    );
    expect(
      find.byKey(const Key('walkin-network-warning-banner')),
      findsOneWidget,
    );
    expect(
      find.textContaining('tidak dikirim ulang otomatis'),
      findsOneWidget,
    );
    expect(
      find.textContaining('cek daftar transaksi di web'),
      findsOneWidget,
    );

    // Keranjang tetap dipertahankan (6 galon, Rp36.000)
    expect(
      tester
          .widget<Text>(find.byKey(const Key('walkin-estimasi-total')))
          .data,
      'Rp36.000',
    );
    await tester.scrollUntilVisible(
      find.byKey(const Key('jumlah-isi_ulang')),
      -200,
      scrollable: scrollable,
    );
    expect(
      tester.widget<Text>(find.byKey(const Key('jumlah-isi_ulang'))).data,
      '6',
    );
  });

  testWidgets('gagal memuat katalog menampilkan error dan tombol muat ulang bekerja', (
    tester,
  ) async {
    var katalogCalls = 0;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        katalogCalls++;
        if (katalogCalls == 1) {
          return http.Response(jsonEncode({'message': 'Server sibuk.'}), 500);
        }
        return http.Response(_katalogJson, 200);
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('walkin-katalog-error-card')), findsOneWidget);
    expect(find.text('Server sibuk.'), findsOneWidget);

    await tester.tap(find.byKey(const Key('walkin-retry-katalog')));
    await tester.pumpAndSettle();

    expect(katalogCalls, 2);
    expect(find.byKey(const Key('produk-card-isi_ulang')), findsOneWidget);
  });

  testWidgets('respons 401 saat submit memicu handleSessionExpired', (
    tester,
  ) async {
    String? expiredNotice;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/transaksi/walk-in') {
        return http.Response(
          jsonEncode({'message': 'Sesi Anda telah berakhir.'}),
          401,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(
      _buildPage(
        client: client,
        onSessionExpired: ([notice]) async {
          expiredNotice = notice;
        },
      ),
    );
    await tester.pumpAndSettle();

    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-submit-button')),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.tap(find.byKey(const Key('walkin-submit-button')));
    await tester.pumpAndSettle();

    expect(expiredNotice, 'Sesi Anda telah berakhir.');
  });

  testWidgets('tombol simpan dinonaktifkan saat submit berjalan untuk mencegah double-submit', (
    tester,
  ) async {
    final completer = Completer<http.Response>();
    var submitCount = 0;

    final client = MockClient((request) {
      if (request.url.path == '/api/v1/katalog') {
        return Future.value(http.Response(_katalogJson, 200));
      }
      if (request.url.path == '/api/v1/transaksi/walk-in') {
        submitCount++;
        return completer.future;
      }
      return Future.value(http.Response('{}', 404));
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    final scrollable = find.byType(Scrollable).first;
    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-submit-button')),
      200,
      scrollable: scrollable,
    );
    await tester.tap(find.byKey(const Key('walkin-submit-button')));
    await tester.pump();
    await tester.tap(find.byKey(const Key('walkin-submit-button')));
    await tester.pump();

    expect(submitCount, 1);
    expect(find.text('Menyimpan…'), findsOneWidget);

    completer.complete(
      http.Response(
        jsonEncode({
          'data': {
            'id': 77,
            'cabang_id': 1,
            'jenis_item': 'isi_ulang',
            'jenis_item_label': 'Air isi ulang',
            'jumlah_galon': 1,
            'total_harga': 6000,
            'metode_bayar': 'tunai',
            'metode_bayar_label': 'Tunai',
            'status': 'selesai',
            'status_label': 'Selesai',
            'tanggal': '2026-12-21',
            'items': [],
          },
        }),
        201,
      ),
    );
    await tester.pumpAndSettle();

    await tester.scrollUntilVisible(
      find.byKey(const Key('walkin-konfirmasi-card')),
      -200,
      scrollable: scrollable,
    );
    expect(find.text('Transaksi #WI-77 Tersimpan'), findsOneWidget);
  });
}
