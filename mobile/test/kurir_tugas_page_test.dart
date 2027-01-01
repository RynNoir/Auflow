import 'dart:async';
import 'dart:convert';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/kurir_tugas/data/kurir_tugas_repository.dart';
import 'package:auflow_mobile/features/kurir_tugas/presentation/kurir_tugas_controller.dart';
import 'package:auflow_mobile/features/kurir_tugas/presentation/kurir_tugas_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Widget _buildPage({
  required MockClient client,
  Future<void> Function([String? notice])? onSessionExpired,
}) {
  final storage = MemoryTokenStorage()..token = 'token-kurir';
  final repo = KurirTugasRepository(
    apiClient: ApiClient(httpClient: client),
    tokenStorage: storage,
  );
  final controller = KurirTugasController(
    repository: repo,
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );

  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: KurirTugasPage(controller: controller),
    ),
  );
}

void main() {
  testWidgets('menampilkan kartu tugas dengan alamat, jumlah galon, metode bayar, status badge, dan pindah tab riwayat', (
    tester,
  ) async {
    final client = MockClient((request) async {
      final tab = request.url.queryParameters['tab'] ?? 'aktif';
      if (tab == 'riwayat') {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 88,
                'cabang_id': 1,
                'nama_pemesan': 'Pak Budi',
                'no_hp_pemesan': '081377788899',
                'alamat_antar': 'Jl. Adinegoro No. 5',
                'jenis_item': 'isi_ulang',
                'jenis_item_label': 'Air isi ulang',
                'jumlah_galon': 4,
                'total_harga': 28000,
                'metode_bayar': 'tunai',
                'metode_bayar_label': 'Tunai',
                'status': 'selesai',
                'status_label': 'Selesai',
                'tanggal': '2026-12-21',
                'items': [],
              },
            ],
            'meta': {'tab': 'riwayat', 'jumlah_aktif': 1},
          }),
          200,
        );
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 91,
              'cabang_id': 1,
              'nama_pemesan': 'Bu Siti <script>alert(1)</script>',
              'no_hp_pemesan': '081234567890',
              'alamat_antar': 'Jl. Merpati No. 12 Padang',
              'lokasi_antar': 'https://maps.app.goo.gl/AbCdEf123',
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 164000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'diantar',
              'status_label': 'Diantar',
              'tanggal': '2026-12-22',
              'items': [
                {
                  'produk': 'isi_ulang',
                  'nama': 'Air isi ulang',
                  'jumlah': 2,
                  'harga_satuan': 7000,
                  'subtotal': 14000,
                },
                {
                  'produk': 'galon_tanpa_keran_air',
                  'nama': 'Galon baru tanpa keran + air',
                  'jumlah': 1,
                  'harga_satuan': 150000,
                  'subtotal': 150000,
                },
              ],
            },
          ],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 1},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('tugas-card-91')), findsOneWidget);
    expect(find.text('#COD-91'), findsOneWidget);
    expect(find.text('Bu Siti <script>alert(1)</script>'), findsOneWidget);
    expect(find.text('Jl. Merpati No. 12 Padang'), findsOneWidget);
    expect(find.text('3 galon'), findsOneWidget);
    expect(find.text('QRIS'), findsOneWidget);
    expect(find.text('Rp164.000'), findsOneWidget);
    expect(find.text('Diantar'), findsOneWidget);
    expect(find.text('Air isi ulang × 2'), findsOneWidget);
    expect(find.text('Galon baru tanpa keran + air × 1'), findsOneWidget);
    expect(find.byKey(const Key('buka-peta-91')), findsOneWidget);

    await tester.tap(find.byKey(const Key('kurir-tab-riwayat')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('tugas-card-88')), findsOneWidget);
    expect(find.byKey(const Key('buka-peta-88')), findsNothing);
    expect(find.text('Pak Budi'), findsOneWidget);
    expect(find.text('Selesai'), findsOneWidget);
    expect(find.text('Tunai'), findsOneWidget);
  });

  testWidgets('menampilkan empty state bila belum ada tugas dan error state bila gagal memuat', (
    tester,
  ) async {
    var shouldFail = true;
    final client = MockClient((request) async {
      if (shouldFail) {
        return http.Response(jsonEncode({'message': 'Server sibuk.'}), 500);
      }
      return http.Response(
        jsonEncode({
          'data': [],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 0},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('kurir-error-card')), findsOneWidget);
    expect(find.text('Server sibuk.'), findsOneWidget);

    shouldFail = false;
    await tester.tap(find.byKey(const Key('kurir-retry-button')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('kurir-empty-card')), findsOneWidget);
    expect(find.text('Belum ada tugas pengiriman'), findsOneWidget);
  });

  testWidgets('respons 403 memicu onSessionExpired', (tester) async {
    String? expiredNotice;
    final client = MockClient(
      (request) async => http.Response(
        jsonEncode({'message': 'Hanya kurir aktif yang berhak.'}),
        403,
      ),
    );

    await tester.pumpWidget(
      _buildPage(
        client: client,
        onSessionExpired: ([notice]) async {
          expiredNotice = notice;
        },
      ),
    );
    await tester.pumpAndSettle();

    expect(expiredNotice, 'Hanya kurir aktif yang berhak.');
  });

  testWidgets('tombol status tampil sesuai urutan aktif dan tidak tampil di tab riwayat', (
    tester,
  ) async {
    final client = MockClient((request) async {
      final tab = request.url.queryParameters['tab'] ?? 'aktif';
      if (tab == 'riwayat') {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 88,
                'cabang_id': 1,
                'nama_pemesan': 'Pak Budi',
                'no_hp_pemesan': '0813',
                'alamat_antar': 'Jl. A',
                'jenis_item': 'isi_ulang',
                'jenis_item_label': 'Air isi ulang',
                'jumlah_galon': 2,
                'total_harga': 14000,
                'metode_bayar': 'tunai',
                'metode_bayar_label': 'Tunai',
                'status': 'selesai',
                'status_label': 'Selesai',
                'tanggal': '2026-12-21',
                'items': [],
              },
            ],
            'meta': {'tab': 'riwayat', 'jumlah_aktif': 3, 'qr_url': null},
          }),
          200,
        );
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 1,
              'cabang_id': 1,
              'nama_pemesan': 'Pelanggan 1',
              'no_hp_pemesan': '',
              'alamat_antar': 'Alamat 1',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'diproses',
              'status_label': 'Diproses',
              'tanggal': '2026-12-22',
              'items': [],
            },
            {
              'id': 2,
              'cabang_id': 1,
              'nama_pemesan': 'Pelanggan 2',
              'no_hp_pemesan': '',
              'alamat_antar': 'Alamat 2',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'dijemput',
              'status_label': 'Dijemput',
              'tanggal': '2026-12-22',
              'items': [],
            },
            {
              'id': 3,
              'cabang_id': 1,
              'nama_pemesan': 'Pelanggan 3',
              'no_hp_pemesan': '',
              'alamat_antar': 'Alamat 3',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'diantar',
              'status_label': 'Diantar',
              'tanggal': '2026-12-22',
              'items': [],
            },
          ],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 3, 'qr_url': null},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    expect(find.text('Tandai Dijemput'), findsOneWidget);
    expect(find.text('Tandai Diantar'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Tandai Selesai'), 300);
    expect(find.text('Tandai Selesai'), findsOneWidget);

    await tester.scrollUntilVisible(
      find.byKey(const Key('kurir-tab-riwayat')),
      -300,
    );
    await tester.tap(find.byKey(const Key('kurir-tab-riwayat')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('maju-tugas-88')), findsNothing);
    expect(find.byKey(const Key('selesai-tugas-88')), findsNothing);
  });

  testWidgets('dialog selesai QR tanpa qrUrl tampil pesan netral dan tetap bisa diselesaikan setelah centang', (
    tester,
  ) async {
    var postCalls = 0;
    Map<String, dynamic>? lastBody;

    final client = MockClient((request) async {
      if (request.method == 'POST') {
        postCalls++;
        lastBody = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'message': 'Pesanan #COD-55 selesai.',
            'data': {
              'id': 55,
              'cabang_id': 1,
              'nama_pemesan': 'Bu Rina',
              'no_hp_pemesan': '',
              'alamat_antar': 'Jl. Pemuda',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 2,
              'total_harga': 14000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'selesai',
              'status_label': 'Selesai',
              'tanggal': '2026-12-22',
              'items': [],
            },
          }),
          200,
        );
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 55,
              'cabang_id': 1,
              'nama_pemesan': 'Bu Rina',
              'no_hp_pemesan': '',
              'alamat_antar': 'Jl. Pemuda',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 2,
              'total_harga': 14000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'diantar',
              'status_label': 'Diantar',
              'tanggal': '2026-12-22',
              'items': [],
            },
          ],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 1, 'qr_url': null},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('selesai-tugas-55')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('dialog-konfirmasi-selesai')), findsOneWidget);
    expect(find.byKey(const Key('dialog-qr-belum-ada')), findsOneWidget);
    expect(find.byKey(const Key('dialog-qr-image')), findsNothing);

    final tombolSelesai = tester.widget<FilledButton>(
      find.byKey(const Key('konfirmasi-selesaikan-button')),
    );
    expect(tombolSelesai.onPressed, isNull);

    await tester.tap(find.byKey(const Key('checkbox-konfirmasi-bayar')));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('konfirmasi-selesaikan-button')));
    await tester.pumpAndSettle();

    expect(postCalls, 1);
    expect(lastBody, {'status': 'selesai', 'pembayaran_dikonfirmasi': true});
    expect(find.byKey(const Key('tugas-card-55')), findsNothing);
    expect(find.text('Pesanan #COD-55 selesai.'), findsOneWidget);
  });

  testWidgets('dialog selesai QR dengan qrUrl menampilkan widget gambar QR', (
    tester,
  ) async {
    final client = MockClient((request) async {
      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 66,
              'cabang_id': 1,
              'nama_pemesan': 'Pak Andi',
              'no_hp_pemesan': '',
              'alamat_antar': 'Jl. Kartini',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QRIS',
              'status': 'diantar',
              'status_label': 'Diantar',
              'tanggal': '2026-12-22',
              'items': [],
            },
          ],
          'meta': {
            'tab': 'aktif',
            'jumlah_aktif': 1,
            'qr_url': 'http://127.0.0.1:8000/storage/qr-codes/cabang-1.png',
          },
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('selesai-tugas-66')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('dialog-qr-image')), findsOneWidget);
    expect(find.byKey(const Key('dialog-qr-belum-ada')), findsNothing);
  });

  testWidgets('klik ganda saat memproses hanya mengirim 1 request POST', (
    tester,
  ) async {
    var postCalls = 0;
    final completer = Completer<http.Response>();

    final client = MockClient((request) async {
      if (request.method == 'POST') {
        postCalls++;
        return completer.future;
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 77,
              'cabang_id': 1,
              'nama_pemesan': 'Bu Ani',
              'no_hp_pemesan': '',
              'alamat_antar': 'Jl. Khatib',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 2,
              'total_harga': 14000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'diproses',
              'status_label': 'Diproses',
              'tanggal': '2026-12-22',
              'items': [],
            },
          ],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 1, 'qr_url': null},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('maju-tugas-77')));
    await tester.pump();
    // Ketuk kedua kali saat request pertama masih berjalan
    await tester.tap(find.byKey(const Key('maju-tugas-77')));
    await tester.pump();

    expect(postCalls, 1);

    completer.complete(
      http.Response(
        jsonEncode({
          'message': 'Pesanan #COD-77 kini berstatus Dijemput.',
          'data': {
            'id': 77,
            'cabang_id': 1,
            'nama_pemesan': 'Bu Ani',
            'no_hp_pemesan': '',
            'alamat_antar': 'Jl. Khatib',
            'jenis_item': 'isi_ulang',
            'jenis_item_label': 'Air isi ulang',
            'jumlah_galon': 2,
            'total_harga': 14000,
            'metode_bayar': 'tunai',
            'metode_bayar_label': 'Tunai',
            'status': 'dijemput',
            'status_label': 'Dijemput',
            'tanggal': '2026-12-22',
            'items': [],
          },
        }),
        200,
      ),
    );
    await tester.pumpAndSettle();

    expect(postCalls, 1);
    expect(find.text('Dijemput'), findsOneWidget);
    expect(find.text('Tandai Diantar'), findsOneWidget);
  });

  testWidgets('gagal jaringan saat ubah status tidak kirim ulang otomatis dan menampilkan banner error', (
    tester,
  ) async {
    var postCalls = 0;

    final client = MockClient((request) async {
      if (request.method == 'POST') {
        postCalls++;
        throw http.ClientException('Koneksi putus');
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 99,
              'cabang_id': 1,
              'nama_pemesan': 'Pak Dodi',
              'no_hp_pemesan': '',
              'alamat_antar': 'Jl. Imam Bonjol',
              'jenis_item': 'isi_ulang',
              'jenis_item_label': 'Air isi ulang',
              'jumlah_galon': 1,
              'total_harga': 7000,
              'metode_bayar': 'tunai',
              'metode_bayar_label': 'Tunai',
              'status': 'diproses',
              'status_label': 'Diproses',
              'tanggal': '2026-12-22',
              'items': [],
            },
          ],
          'meta': {'tab': 'aktif', 'jumlah_aktif': 1, 'qr_url': null},
        }),
        200,
      );
    });

    await tester.pumpWidget(_buildPage(client: client));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('maju-tugas-99')));
    await tester.pumpAndSettle();

    expect(postCalls, 1);
    expect(find.byKey(const Key('kurir-error-banner')), findsOneWidget);
    expect(find.text('Diproses'), findsOneWidget);
  });
}
