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
            'qr_url': 'http://127.0.0.1:8000/storage/qr-codes/cabang-1.png',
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
    expect(result.qrUrl, 'http://127.0.0.1:8000/storage/qr-codes/cabang-1.png');
    expect(result.tugasList, hasLength(1));
    expect(result.tugasList.first.id, 42);
    expect(result.tugasList.first.alamatAntar, 'Jl. Merpati No. 12');
    expect(result.tugasList.first.jumlahGalon, 3);
    expect(result.tugasList.first.totalHarga, 164000);
    expect(result.tugasList.first.displayMetodeLabel, 'QR statis');
    expect(result.tugasList.first.status, StatusTugasCod.diantar);
    expect(result.tugasList.first.items, hasLength(2));
  });

  test('fetchTugas menerima meta.qr_url bernilai null bila cabang belum unggah QR', () async {
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';
    final client = MockClient(
      (request) async => http.Response(
        jsonEncode({
          'data': [],
          'meta': {
            'tab': 'aktif',
            'jumlah_aktif': 0,
            'qr_url': null,
          },
        }),
        200,
      ),
    );

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    final result = await repo.fetchTugas();

    expect(result.qrUrl, isNull);
  });

  test('updateStatus mengirim payload yang benar dan mem-parse tugas terbaru', () async {
    String? sentMethod;
    String? sentPath;
    Map<String, dynamic>? sentBody;
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';

    final client = MockClient((request) async {
      sentMethod = request.method;
      sentPath = request.url.path;
      sentBody = jsonDecode(request.body) as Map<String, dynamic>;
      return http.Response(
        jsonEncode({
          'message': 'Pesanan #COD-42 selesai.',
          'data': {
            'id': 42,
            'cabang_id': 1,
            'nama_pemesan': 'Bu Siti',
            'no_hp_pemesan': '081234567890',
            'alamat_antar': 'Jl. Merpati No. 12',
            'jenis_item': 'isi_ulang',
            'jenis_item_label': 'Air isi ulang',
            'jumlah_galon': 2,
            'total_harga': 14000,
            'metode_bayar': 'tunai',
            'metode_bayar_label': 'Tunai',
            'status': 'selesai',
            'status_label': 'Selesai',
            'tanggal': '2026-12-22',
            'items': [],
          },
        }),
        200,
      );
    });

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    final result = await repo.updateStatus(
      transaksiId: 42,
      statusBaru: StatusTugasCod.selesai,
      pembayaranDikonfirmasi: true,
    );

    expect(sentMethod, 'POST');
    expect(sentPath, '/api/v1/kurir/tugas/42/status');
    expect(sentBody, {'status': 'selesai', 'pembayaran_dikonfirmasi': true});
    expect(result.status, StatusTugasCod.selesai);
  });

  test('updateStatus tanpa pembayaranDikonfirmasi tidak mengirim field tersebut', () async {
    Map<String, dynamic>? sentBody;
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';

    final client = MockClient((request) async {
      sentBody = jsonDecode(request.body) as Map<String, dynamic>;
      return http.Response(
        jsonEncode({
          'message': 'Pesanan #COD-42 kini berstatus Dijemput.',
          'data': {
            'id': 42,
            'cabang_id': 1,
            'nama_pemesan': 'Bu Siti',
            'no_hp_pemesan': '081234567890',
            'alamat_antar': 'Jl. Merpati No. 12',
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
      );
    });

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    await repo.updateStatus(
      transaksiId: 42,
      statusBaru: StatusTugasCod.dijemput,
    );

    expect(sentBody, {'status': 'dijemput'});
  });

  test('updateStatus melempar ApiException dengan statusCode null saat jaringan putus', () async {
    final storage = MemoryTokenStorage()..token = 'token-kurir-123';
    final client = MockClient((request) async => throw http.ClientException('offline'));

    final repo = KurirTugasRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: storage,
    );

    await expectLater(
      () => repo.updateStatus(
        transaksiId: 42,
        statusBaru: StatusTugasCod.dijemput,
      ),
      throwsA(
        isA<ApiException>().having((e) => e.statusCode, 'statusCode', isNull),
      ),
    );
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
