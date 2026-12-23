import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/features/kurir_canvassing/data/kurir_canvassing_repository.dart';
import 'package:auflow_mobile/features/kurir_canvassing/domain/kurir_canvassing.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Map<String, dynamic> _catatanPayload({
  int id = 10,
  int jumlah = 3,
  int total = 21000,
  String metode = 'tunai',
  String status = 'menunggu_verifikasi',
  String? alasanTolak,
}) {
  return {
    'id': id,
    'cabang_id': 1,
    'jumlah_galon': jumlah,
    'total_harga': total,
    'metode_bayar': metode,
    'metode_bayar_label': metode == 'qr' ? 'QR statis' : 'Tunai',
    'status': status,
    'status_label': switch (status) {
      'tervalidasi' => 'Pembayaran sesuai',
      'ditolak' => 'Pembayaran tidak sesuai',
      _ => 'Menunggu verifikasi pembayaran',
    },
    'tanggal': '2026-12-23',
    'alasan_tolak': alasanTolak,
  };
}

void main() {
  group('KurirCanvassingRepository', () {
    test('fetchCatatan memuat daftar catatan, alasan tolak, tarif, dan qr_url', () async {
      final storage = MemoryTokenStorage()..token = 'kurir-token';
      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/kurir/canvassing');
        expect(request.headers['Authorization'], 'Bearer kurir-token');

        return http.Response(
          jsonEncode({
            'data': [
              _catatanPayload(
                id: 12,
                status: 'ditolak',
                alasanTolak: 'Bukti QR buram',
              ),
              _catatanPayload(id: 11, status: 'menunggu_verifikasi'),
            ],
            'meta': {
              'jumlah_ditolak': 1,
              'harga_satuan': 7000,
              'qr_url': 'http://10.0.2.2:8000/storage/qr/cabang-1.png?v=123',
            },
          }),
          200,
        );
      });

      final repo = KurirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final result = await repo.fetchCatatan();
      expect(result.catatanList, hasLength(2));
      expect(result.jumlahDitolak, 1);
      expect(result.hargaSatuan, 7000);
      expect(result.qrUrl, contains('qr/cabang-1.png'));
      expect(result.catatanList.first.alasanTolak, 'Bukti QR buram');
      expect(result.catatanList.first.bisaDiperbaiki, isTrue);
    });

    test('fetchCatatan menyesuaikan host localhost qr_url ke host ApiClient', () async {
      final storage = MemoryTokenStorage()..token = 'kurir-token';
      final client = MockClient((request) async {
        return http.Response(
          jsonEncode({
            'data': const [],
            'meta': {
              'jumlah_ditolak': 0,
              'harga_satuan': 7000,
              'qr_url': 'http://localhost:8000/storage/qr/cabang-1.jpg?v=99',
            },
          }),
          200,
        );
      });

      final repo = KurirCanvassingRepository(
        apiClient: ApiClient(
          httpClient: client,
          baseUrl: 'http://10.0.2.2:8000',
        ),
        tokenStorage: storage,
      );

      final result = await repo.fetchCatatan();
      expect(
        result.qrUrl,
        'http://10.0.2.2:8000/storage/qr/cabang-1.jpg?v=99',
      );
    });

    test('simpanCatatan mengirim hanya jumlah_galon dan metode_bayar tanpa data pelanggan', () async {
      final storage = MemoryTokenStorage()..token = 'kurir-token';
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/transaksi/canvassing');

        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body.keys.toSet(), {'jumlah_galon', 'metode_bayar'});
        expect(body['jumlah_galon'], 4);
        expect(body['metode_bayar'], 'qr');

        return http.Response(
          jsonEncode({
            'message': 'OK',
            'data': _catatanPayload(id: 20, jumlah: 4, total: 28000, metode: 'qr'),
          }),
          201,
        );
      });

      final repo = KurirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final saved = await repo.simpanCatatan(
        jumlahGalon: 4,
        metodeBayar: MetodePembayaranCanvassing.qr,
      );

      expect(saved.id, 20);
      expect(saved.totalHarga, 28000);
      expect(saved.status, StatusCanvassing.menungguVerifikasi);
    });

    test('perbaikiCatatan mengirim ke endpoint perbaiki dan mengembalikan status menunggu', () async {
      final storage = MemoryTokenStorage()..token = 'kurir-token';
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/kurir/canvassing/12/perbaiki');

        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['jumlah_galon'], 6);
        expect(body['metode_bayar'], 'tunai');

        return http.Response(
          jsonEncode({
            'message': 'Diperbaiki',
            'data': _catatanPayload(id: 12, jumlah: 6, total: 42000),
          }),
          200,
        );
      });

      final repo = KurirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final updated = await repo.perbaikiCatatan(
        transaksiId: 12,
        jumlahGalon: 6,
        metodeBayar: MetodePembayaranCanvassing.tunai,
      );

      expect(updated.id, 12);
      expect(updated.jumlahGalon, 6);
      expect(updated.status, StatusCanvassing.menungguVerifikasi);
    });

    test('kegagalan jaringan menghasilkan ApiException tanpa statusCode', () async {
      final storage = MemoryTokenStorage()..token = 'kurir-token';
      final client = MockClient((request) async {
        throw const SocketException('Network down');
      });

      final repo = KurirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      await expectLater(
        () => repo.simpanCatatan(
          jumlahGalon: 2,
          metodeBayar: MetodePembayaranCanvassing.tunai,
        ),
        throwsA(isA<ApiException>().having((e) => e.statusCode, 'statusCode', isNull)),
      );
    });
  });
}
