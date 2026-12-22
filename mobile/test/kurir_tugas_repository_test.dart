import 'dart:convert';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/features/kurir_tugas/data/kurir_tugas_repository.dart';
import 'package:auflow_mobile/features/kurir_tugas/domain/kurir_tugas.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

void main() {
  test('fetchTugas mengirim bearer token, parameter tab, dan mem-parse data tugas & items', () async {
    String? sentAuthHeader;
    String? sentPath;
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';

    final client = MockClient((request) async {
      sentAuthHeader = request.headers['Authorization'];
      sentPath = '${request.url.path}?${request.url.query}';
      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 42,
              'cabang_id': 1,
              'nama_pemesan': 'Bu Siti',
              'no_hp_pemesan': '081234567890',
              'alamat_antar': 'Jl. Merpati No. 12',
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 164000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QR statis',
              'status': 'diantar',
              'status_label': 'Diantar',
              'tanggal': '2026-12-22',
              'created_at': '2026-12-22T03:15:00+00:00',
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
          'meta': {
            'tab': 'aktif',
            'jumlah_aktif': 1,
          },
        }),
        200,
      );
    });

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    final result = await repo.fetchTugas(tab: TabTugasKurir.aktif);

    expect(sentAuthHeader, 'Bearer token-kurir-123');
    expect(sentPath, '/api/v1/kurir/tugas?tab=aktif');
    expect(result.tab, TabTugasKurir.aktif);
    expect(result.jumlahAktif, 1);
    expect(result.tugasList, hasLength(1));
    expect(result.tugasList.first.id, 42);
    expect(result.tugasList.first.alamatAntar, 'Jl. Merpati No. 12');
    expect(result.tugasList.first.jumlahGalon, 3);
    expect(result.tugasList.first.totalHarga, 164000);
    expect(result.tugasList.first.displayMetodeLabel, 'QR statis');
    expect(result.tugasList.first.status, StatusTugasCod.diantar);
    expect(result.tugasList.first.items, hasLength(2));
  });

  test('fetchTugas tanpa token langsung melempar ApiException 401', () async {
    final storage = MemoryTokenStorage();
    final client = MockClient((request) async => http.Response('{}', 200));

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    await expectLater(
      () => repo.fetchTugas(),
      throwsA(
        isA<ApiException>().having((e) => e.statusCode, 'statusCode', 401),
      ),
    );
  });

  test('fetchTugas melempar ApiException ketika payload data bukan list', () async {
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';
    final client = MockClient(
      (request) async => http.Response(jsonEncode({'data': {}}), 200),
    );

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    await expectLater(
      () => repo.fetchTugas(),
      throwsA(isA<ApiException>()),
    );
  });
}
