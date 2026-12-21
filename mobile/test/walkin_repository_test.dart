import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/features/walkin/data/walkin_repository.dart';
import 'package:auflow_mobile/features/walkin/domain/katalog_produk.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Map<String, dynamic> _katalogPayload() {
  return {
    'data': [
      {
        'produk': 'isi_ulang',
        'nama': 'Air isi ulang',
        'jenis_item': 'isi_ulang',
        'harga_walk_in': 6000,
        'harga_cod': 7000,
      },
      {
        'produk': 'galon_keran_air',
        'nama': 'Galon baru dengan keran + air',
        'jenis_item': 'galon_baru',
        'harga_walk_in': 155000,
        'harga_cod': 155000,
      },
    ],
  };
}

void main() {
  group('WalkInRepository', () {
    test('fetchKatalog mengambil produk dan harga walk-in dari server', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      String? authHeader;

      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/katalog');
        authHeader = request.headers['Authorization'];
        return http.Response(jsonEncode(_katalogPayload()), 200);
      });

      final repo = WalkInRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final result = await repo.fetchKatalog();

      expect(authHeader, 'Bearer token-kasir');
      expect(result, hasLength(2));
      expect(result.first.produk, 'isi_ulang');
      expect(result.first.hargaWalkIn, 6000);
      expect(result.last.produk, 'galon_keran_air');
      expect(result.last.hargaWalkIn, 155000);
    });

    test('simpanWalkIn hanya mengirim items dan metode_bayar tanpa data pelanggan atau harga', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      Map<String, dynamic>? sentBody;

      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/transaksi/walk-in');
        expect(request.headers['Authorization'], 'Bearer token-kasir');
        sentBody = jsonDecode(request.body) as Map<String, dynamic>;

        return http.Response(
          jsonEncode({
            'message': 'Transaksi walk-in berhasil disimpan.',
            'data': {
              'id': 42,
              'cabang_id': 1,
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 167000,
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
                  'produk': 'galon_keran_air',
                  'nama': 'Galon baru dengan keran + air',
                  'jumlah': 1,
                  'harga_satuan': 155000,
                  'subtotal': 155000,
                },
              ],
            },
          }),
          201,
        );
      });

      final repo = WalkInRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final result = await repo.simpanWalkIn(
        items: const [
          {'produk': 'isi_ulang', 'jumlah': 2},
          {'produk': 'galon_keran_air', 'jumlah': 1},
        ],
        metodeBayar: MetodePembayaranWalkIn.qr,
      );

      expect(sentBody?.keys.toSet(), {'items', 'metode_bayar'});
      expect(sentBody?['metode_bayar'], 'qr');
      expect(result.id, 42);
      expect(result.totalHarga, 167000);
      expect(result.status, 'selesai');
      expect(result.items, hasLength(2));
    });

    test('simpanWalkIn meneruskan ApiException tanpa statusCode saat timeout atau jaringan putus', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';

      final socketRepo = WalkInRepository(
        apiClient: ApiClient(
          httpClient: MockClient((_) async {
            throw const SocketException('Network unreachable');
          }),
        ),
        tokenStorage: storage,
      );

      await expectLater(
        socketRepo.simpanWalkIn(
          items: const [{'produk': 'isi_ulang', 'jumlah': 1}],
          metodeBayar: MetodePembayaranWalkIn.tunai,
        ),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', isNull),
        ),
      );

      final timeoutRepo = WalkInRepository(
        apiClient: ApiClient(
          timeout: const Duration(milliseconds: 50),
          httpClient: MockClient((_) async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
            return http.Response('{}', 200);
          }),
        ),
        tokenStorage: storage,
      );

      await expectLater(
        timeoutRepo.simpanWalkIn(
          items: const [{'produk': 'isi_ulang', 'jumlah': 1}],
          metodeBayar: MetodePembayaranWalkIn.tunai,
        ),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', isNull),
        ),
      );
    });

    test('tanpa token di storage melempar ApiException 401', () async {
      final repo = WalkInRepository(
        apiClient: ApiClient(
          httpClient: MockClient((_) async => http.Response('{}', 200)),
        ),
        tokenStorage: MemoryTokenStorage(),
      );

      await expectLater(
        repo.fetchKatalog(),
        throwsA(isA<ApiException>().having((e) => e.statusCode, 'statusCode', 401)),
      );
    });
  });

  group('formatRupiah', () {
    test('memformat angka ribuan dengan titik', () {
      expect(formatRupiah(0), 'Rp0');
      expect(formatRupiah(6000), 'Rp6.000');
      expect(formatRupiah(155000), 'Rp155.000');
      expect(formatRupiah(1250000), 'Rp1.250.000');
    });
  });
}
