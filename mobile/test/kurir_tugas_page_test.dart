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
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 164000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QR statis',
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
    expect(find.text('QR statis'), findsOneWidget);
    expect(find.text('Rp164.000'), findsOneWidget);
    expect(find.text('Diantar'), findsOneWidget);
    expect(find.text('Air isi ulang × 2'), findsOneWidget);
    expect(find.text('Galon baru tanpa keran + air × 1'), findsOneWidget);

    await tester.tap(find.byKey(const Key('kurir-tab-riwayat')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('tugas-card-88')), findsOneWidget);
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
}
