import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/cod_manual/data/cod_manual_repository.dart';
import 'package:auflow_mobile/features/cod_manual/presentation/cod_manual_controller.dart';
import 'package:auflow_mobile/features/cod_manual/presentation/cod_manual_page.dart';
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
}) {
  final tokenStorage = storage ?? (MemoryTokenStorage()..token = 'token-kasir');
  final repo = CodManualRepository(
    apiClient: ApiClient(httpClient: client),
    tokenStorage: tokenStorage,
  );
  final controller = CodManualController(
    repository: repo,
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );

  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: CodManualPage(controller: controller),
    ),
  );
}

Future<void> _tapVisible(WidgetTester tester, Finder finder) async {
  FocusManager.instance.primaryFocus?.unfocus();
  await tester.pumpAndSettle();
  await tester.ensureVisible(finder);
  await tester.pumpAndSettle();
  await tester.tap(finder);
  await tester.pumpAndSettle();
}

Future<void> _pilihPelangganBaru(WidgetTester tester) async {
  await _tapVisible(tester, find.byKey(const Key('cod-mode-baru')));
}

void main() {
  testWidgets('cari pelanggan via tombol Cari mengisi nama & alamat kosong, memilih multi produk, simpan, dan tampilkan total & status Diproses', (
    tester,
  ) async {
    Map<String, dynamic>? submittedPayload;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        return http.Response(
          jsonEncode({
            'data': {
              'nama': 'Ibu Siti <script>alert(1)</script>',
              'alamat': 'Jl. Dadok No. 10',
            },
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/transaksi/cod') {
        submittedPayload = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'message': 'Pesanan COD Telepon/WA berhasil disimpan.',
            'data': {
              'id': 31,
              'cabang_id': 1,
              'pelanggan_id': 7,
              'nama_pemesan': 'Ibu Siti <script>alert(1)</script>',
              'no_hp_pemesan': '081234567890',
              'alamat_antar': 'Jl. Dadok No. 10',
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 160000, // Sengaja dibedakan dari estimasi 159.000 untuk memastikan nilai backend yang tampil
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'diproses',
              'status_label': 'Diproses',
              'tanggal': '2026-12-23',
              'items': [
                {
                  'produk': 'isi_ulang',
                  'nama': 'Air isi ulang',
                  'jumlah': 2,
                  'harga_satuan': 7000,
                  'subtotal': 14000,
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
    await _pilihPelangganBaru(tester);

    expect(find.text('Rp7.000 / galon'), findsOneWidget);
    expect(find.text('Rp145.000 / galon'), findsOneWidget);

    await tester.enterText(
      find.byKey(const Key('cod-no-hp-field')),
      '081234567890',
    );
    await _tapVisible(tester, find.byKey(const Key('cod-cari-pelanggan-button')));

    expect(find.byKey(const Key('cod-pelanggan-ditemukan')), findsOneWidget);
    final namaField = tester.widget<TextField>(find.byKey(const Key('cod-nama-field')));
    final alamatField = tester.widget<TextField>(find.byKey(const Key('cod-alamat-field')));
    expect(namaField.controller!.text, 'Ibu Siti <script>alert(1)</script>');
    expect(alamatField.controller!.text, 'Jl. Dadok No. 10');

    await _tapVisible(tester, find.byKey(const Key('cod-tambah-isi_ulang')));
    await _tapVisible(tester, find.byKey(const Key('cod-tambah-galon_tanpa_keran')));

    expect(
      tester.widget<Text>(find.byKey(const Key('cod-estimasi-total'))).data,
      'Rp159.000',
    );

    await _tapVisible(tester, find.byKey(const Key('cod-metode-qr')));
    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));

    expect(submittedPayload, {
      'nama_pemesan': 'Ibu Siti <script>alert(1)</script>',
      'no_hp_pemesan': '081234567890',
      'alamat_antar': 'Jl. Dadok No. 10',
      'items': [
        {'produk': 'isi_ulang', 'jumlah': 2},
        {'produk': 'galon_tanpa_keran', 'jumlah': 1},
      ],
      'metode_bayar': 'qr',
    });

    expect(find.byKey(const Key('cod-konfirmasi-card')), findsOneWidget);
    expect(find.text('Pesanan #COD-31 Dibuat'), findsOneWidget);
    expect(
      tester.widget<Text>(find.byKey(const Key('cod-konfirmasi-status'))).data,
      'Diproses',
    );
    expect(
      tester.widget<Text>(find.byKey(const Key('cod-konfirmasi-total'))).data,
      'Rp160.000',
    );
    expect(find.text('Ibu Siti <script>alert(1)</script> • 081234567890'), findsOneWidget);

    // Form kembali di-reset setelah pesanan berhasil disimpan
    expect(namaField.controller!.text, isEmpty);
    expect(alamatField.controller!.text, isEmpty);
  });

  testWidgets('otomatis mencari pelanggan saat fokus keluar dari kolom nomor HP', (
    tester,
  ) async {
    var lookupCalls = 0;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        lookupCalls += 1;
        return http.Response(
          jsonEncode({
            'data': {
              'nama': 'Pak Budi',
              'alamat': 'Jl. Siteba No. 5',
            },
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();
    await _pilihPelangganBaru(tester);

    await tester.tap(find.byKey(const Key('cod-no-hp-field')));
    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '081298765432');
    await tester.pump();

    // Pindahkan fokus ke kolom nama pemesan
    await tester.tap(find.byKey(const Key('cod-nama-field')));
    await tester.pumpAndSettle();

    expect(lookupCalls, 1);
    final namaField = tester.widget<TextField>(find.byKey(const Key('cod-nama-field')));
    final alamatField = tester.widget<TextField>(find.byKey(const Key('cod-alamat-field')));
    expect(namaField.controller!.text, 'Pak Budi');
    expect(alamatField.controller!.text, 'Jl. Siteba No. 5');
  });

  testWidgets('nomor tidak ditemukan mempertahankan isian nama & alamat, dan pelanggan ditemukan tidak menimpa tanpa konfirmasi', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        final noHp = request.url.queryParameters['no_hp'];
        if (noHp == '089999999999') {
          return http.Response(jsonEncode({'data': null}), 200);
        }
        return http.Response(
          jsonEncode({
            'data': {
              'nama': 'Nama Tersimpan',
              'alamat': 'Alamat Tersimpan No. 99',
            },
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();
    await _pilihPelangganBaru(tester);

    await tester.enterText(find.byKey(const Key('cod-nama-field')), 'Ketikan Kasir');
    await tester.enterText(find.byKey(const Key('cod-alamat-field')), 'Jl. Ketikan Sendiri No. 1');

    // 1. Nomor tidak ditemukan -> nama & alamat yang sudah diketik tetap dipertahankan
    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '089999999999');
    await _tapVisible(tester, find.byKey(const Key('cod-cari-pelanggan-button')));

    expect(find.byKey(const Key('cod-pelanggan-baru')), findsOneWidget);
    final namaField = tester.widget<TextField>(find.byKey(const Key('cod-nama-field')));
    final alamatField = tester.widget<TextField>(find.byKey(const Key('cod-alamat-field')));
    expect(namaField.controller!.text, 'Ketikan Kasir');
    expect(alamatField.controller!.text, 'Jl. Ketikan Sendiri No. 1');

    // 2. Nomor ditemukan saat nama/alamat sudah terisi -> tampil banner konfirmasi, belum menimpa
    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '081234567890');
    await _tapVisible(tester, find.byKey(const Key('cod-cari-pelanggan-button')));

    expect(find.byKey(const Key('cod-konfirmasi-timpa-banner')), findsOneWidget);
    expect(namaField.controller!.text, 'Ketikan Kasir');
    expect(alamatField.controller!.text, 'Jl. Ketikan Sendiri No. 1');

    // Pilih Pertahankan Isian -> tetap tidak tertimpa
    await _tapVisible(tester, find.byKey(const Key('cod-pertahankan-isian-button')));
    expect(find.byKey(const Key('cod-konfirmasi-timpa-banner')), findsNothing);
    expect(namaField.controller!.text, 'Ketikan Kasir');
    expect(alamatField.controller!.text, 'Jl. Ketikan Sendiri No. 1');

    // Cari ulang lalu pilih Terapkan Data -> barulah diterapkan
    await _tapVisible(tester, find.byKey(const Key('cod-cari-pelanggan-button')));
    expect(find.byKey(const Key('cod-konfirmasi-timpa-banner')), findsOneWidget);
    await _tapVisible(tester, find.byKey(const Key('cod-terapkan-data-button')));

    expect(namaField.controller!.text, 'Nama Tersimpan');
    expect(alamatField.controller!.text, 'Alamat Tersimpan No. 99');
  });

  testWidgets('validasi client-side menolak input kosong/tidak sah dan anti double-submit mengunci tombol', (
    tester,
  ) async {
    var postCalls = 0;
    final completer = Completer<http.Response>();

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        return http.Response(jsonEncode({'data': null}), 200);
      }
      if (request.url.path == '/api/v1/transaksi/cod') {
        postCalls += 1;
        return completer.future;
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();
    await _pilihPelangganBaru(tester);

    // Submit kosong -> validasi client-side menahan sebelum menyentuh API
    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));
    expect(postCalls, 0);
    expect(find.text('Nomor telepon / WhatsApp pemesan wajib diisi.'), findsOneWidget);
    expect(find.text('Nama pemesan wajib diisi.'), findsOneWidget);
    expect(find.text('Alamat pengantaran wajib diisi.'), findsOneWidget);

    // Isi valid lalu kirim -> tombol terkunci & cegah double-submit
    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '081234567890');
    await tester.enterText(find.byKey(const Key('cod-nama-field')), 'Ibu Ani');
    await tester.enterText(find.byKey(const Key('cod-alamat-field')), 'Jl. Andalas No. 20');
    FocusManager.instance.primaryFocus?.unfocus();
    await tester.pumpAndSettle();

    final submitFinder = find.byKey(const Key('cod-submit-button'));
    await tester.ensureVisible(submitFinder);
    await tester.pumpAndSettle();
    await tester.tap(submitFinder);
    await tester.pump();
    await tester.tap(submitFinder);
    await tester.pump();

    expect(postCalls, 1);
    expect(find.text('Menyimpan…'), findsOneWidget);

    completer.complete(
      http.Response(
        jsonEncode({
          'data': {
            'id': 9,
            'cabang_id': 1,
            'pelanggan_id': 3,
            'nama_pemesan': 'Ibu Ani',
            'no_hp_pemesan': '081234567890',
            'alamat_antar': 'Jl. Andalas No. 20',
            'jenis_item': 'isi_ulang',
            'jenis_item_label': 'Isi ulang',
            'jumlah_galon': 1,
            'total_harga': 7000,
            'metode_bayar': 'tunai',
            'metode_bayar_label': 'Tunai',
            'status': 'diproses',
            'status_label': 'Diproses',
            'tanggal': '2026-12-23',
            'items': const [],
          },
        }),
        201,
      ),
    );
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('cod-konfirmasi-card')), findsOneWidget);
  });

  testWidgets('kegagalan jaringan tidak retry otomatis dan mempertahankan isian form', (
    tester,
  ) async {
    var postCalls = 0;

    final clientOffline = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        return http.Response(jsonEncode({'data': null}), 200);
      }
      if (request.url.path == '/api/v1/transaksi/cod') {
        postCalls += 1;
        throw const SocketException('Connection lost');
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: clientOffline));
    await tester.pumpAndSettle();
    await _pilihPelangganBaru(tester);

    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '081234567890');
    await tester.enterText(find.byKey(const Key('cod-nama-field')), 'Pak Rudi');
    await tester.enterText(find.byKey(const Key('cod-alamat-field')), 'Jl. Kamboja No. 3');
    await _tapVisible(tester, find.byKey(const Key('cod-tambah-isi_ulang')));
    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));

    expect(postCalls, 1);
    expect(find.byKey(const Key('cod-network-warning-banner')), findsOneWidget);
    expect(
      tester.widget<TextField>(find.byKey(const Key('cod-nama-field'))).controller!.text,
      'Pak Rudi',
    );
    expect(
      tester.widget<Text>(find.byKey(const Key('cod-jumlah-isi_ulang'))).data,
      '2',
    );
  });

  testWidgets('mode daftar wajib memilih pelanggan, memuat halaman berikutnya, lalu mengirim nomor pelanggan terpilih', (
    tester,
  ) async {
    final halamanDiminta = <String?>[];
    Map<String, dynamic>? submittedPayload;

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan/daftar') {
        final halaman = request.url.queryParameters['halaman'];
        halamanDiminta.add(halaman);
        final baris = halaman == '2'
            ? {'id': 8, 'nama': 'Pak Budi', 'no_hp': '081311112222', 'alamat': 'Komp. Dadok Indah Blok C'}
            : {'id': 5, 'nama': 'Bu Siti', 'no_hp': '081234567890', 'alamat': 'Jl. Merpati No. 12'};
        return http.Response(
          jsonEncode({
            'data': [baris],
            'meta': {'halaman': int.parse(halaman ?? '1'), 'halaman_terakhir': 2, 'per_halaman': 10, 'total': 2},
          }),
          200,
        );
      }
      if (request.url.path == '/api/v1/transaksi/cod') {
        submittedPayload = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(jsonEncode({'message': 'Validasi gagal.'}), 500);
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('cod-no-hp-field')), findsNothing);
    expect(find.byKey(const Key('cod-nama-field')), findsNothing);

    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));
    expect(submittedPayload, isNull);
    expect(find.text(CodManualController.pesanPilihPelanggan), findsOneWidget);

    await _tapVisible(tester, find.byKey(const Key('cod-buka-daftar-pelanggan')));
    expect(find.text('Bu Siti'), findsOneWidget);
    expect(find.text('0812 3456 7890 · Jl. Merpati No. 12'), findsOneWidget);

    await tester.tap(find.byKey(const Key('cod-muat-lebih-banyak')));
    await tester.pumpAndSettle();
    expect(halamanDiminta, ['1', '2']);
    expect(find.byKey(const Key('cod-muat-lebih-banyak')), findsNothing);

    await tester.tap(find.byKey(const Key('cod-pelanggan-item-8')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('cod-daftar-pelanggan')), findsNothing);
    expect(find.byKey(const Key('cod-pelanggan-terpilih')), findsOneWidget);
    expect(
      tester.widget<TextField>(find.byKey(const Key('cod-alamat-field'))).controller!.text,
      'Komp. Dadok Indah Blok C',
    );

    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));
    expect(submittedPayload?['no_hp_pemesan'], '081311112222');
    expect(submittedPayload?['nama_pemesan'], 'Pak Budi');
  });

  testWidgets('pencarian daftar dikirim setelah berhenti mengetik, dan hasil kosong bisa langsung ke Pelanggan Baru', (
    tester,
  ) async {
    final kataKunci = <String?>[];

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan/daftar') {
        kataKunci.add(request.url.queryParameters['cari']);
        return http.Response(
          jsonEncode({
            'data': <Object>[],
            'meta': {'halaman': 1, 'halaman_terakhir': 1, 'per_halaman': 10, 'total': 0},
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await _tapVisible(tester, find.byKey(const Key('cod-buka-daftar-pelanggan')));
    expect(find.text('Belum ada pelanggan tersimpan.'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('cod-cari-pelanggan-field')), 'bu');
    await tester.pump(const Duration(milliseconds: 100));
    await tester.enterText(find.byKey(const Key('cod-cari-pelanggan-field')), 'budi');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(kataKunci, [null, 'budi']);
    expect(find.text('Tidak ada pelanggan yang cocok dengan pencarian.'), findsOneWidget);

    await tester.tap(find.text('Tambah Pelanggan Baru'));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('cod-no-hp-field')), findsOneWidget);
    expect(find.byKey(const Key('cod-nama-field')), findsOneWidget);
  });

  testWidgets('respons 403 memicu handleSessionExpired', (tester) async {
    String? expiredNotice;

    final client403 = MockClient((request) async {
      return http.Response(
        jsonEncode({'message': 'Akun dinonaktifkan.'}),
        403,
      );
    });

    await tester.pumpWidget(
      _buildPage(
        client: client403,
        onSessionExpired: ([notice]) async {
          expiredNotice = notice;
        },
      ),
    );
    await tester.pumpAndSettle();

    expect(expiredNotice, 'Akun dinonaktifkan.');
  });

  testWidgets('tautan lokasi opsional dikirim ke server dan pesan tautan tidak sah ditampilkan', (
    tester,
  ) async {
    final payloads = <Map<String, dynamic>>[];

    final client = MockClient((request) async {
      if (request.url.path == '/api/v1/katalog') {
        return http.Response(_katalogJson, 200);
      }
      if (request.url.path == '/api/v1/pelanggan') {
        return http.Response(jsonEncode({'data': null}), 200);
      }
      if (request.url.path == '/api/v1/transaksi/cod') {
        final payload = jsonDecode(request.body) as Map<String, dynamic>;
        payloads.add(payload);
        if (payload['lokasi_antar'] == 'https://contoh-jahat.com/x') {
          return http.Response(
            jsonEncode({
              'message': 'Tautan lokasi harus berupa tautan Google Maps.',
              'errors': {
                'lokasi_antar': ['Tautan lokasi harus berupa tautan Google Maps (contoh: https://maps.app.goo.gl/...).'],
              },
            }),
            422,
          );
        }
        return http.Response(
          jsonEncode({
            'message': 'Pesanan COD Telepon/WA berhasil disimpan.',
            'data': {
              'id': 40,
              'nama_pemesan': 'Bu Siti',
              'no_hp_pemesan': '081234567890',
              'alamat_antar': 'Jl. Merpati No. 12',
              'lokasi_antar': 'https://maps.app.goo.gl/AbCdEf123',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'diproses',
              'status_label': 'Diproses',
              'tanggal': '2027-01-01',
              'items': [],
            },
          }),
          201,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();
    await _pilihPelangganBaru(tester);

    await tester.enterText(find.byKey(const Key('cod-no-hp-field')), '081234567890');
    await tester.enterText(find.byKey(const Key('cod-nama-field')), 'Bu Siti');
    await tester.enterText(find.byKey(const Key('cod-alamat-field')), 'Jl. Merpati No. 12');
    await tester.enterText(find.byKey(const Key('cod-lokasi-field')), 'https://contoh-jahat.com/x');
    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));

    expect(payloads.last['lokasi_antar'], 'https://contoh-jahat.com/x');
    expect(
      find.text('Tautan lokasi harus berupa tautan Google Maps (contoh: https://maps.app.goo.gl/...).'),
      findsOneWidget,
    );

    await tester.enterText(find.byKey(const Key('cod-lokasi-field')), 'https://maps.app.goo.gl/AbCdEf123');
    final lokasiField = tester.widget<TextField>(find.byKey(const Key('cod-lokasi-field')));
    await _tapVisible(tester, find.byKey(const Key('cod-submit-button')));

    expect(payloads.last['lokasi_antar'], 'https://maps.app.goo.gl/AbCdEf123');
    expect(find.byKey(const Key('cod-konfirmasi-card')), findsOneWidget);
    // Form kembali kosong setelah tersimpan
    expect(lokasiField.controller!.text, isEmpty);
  });
}
