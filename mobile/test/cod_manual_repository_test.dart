import 'dart:convert';
import 'dart:io';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/features/cod_manual/data/cod_manual_repository.dart';
import 'package:auflow_mobile/features/cod_manual/domain/cod_pesanan.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Map<String, dynamic> _katalogCodPayload() {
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
  group('CodManualRepository', () {
    test('fetchKatalog memakai harga_cod dari server dengan bearer token', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      String? authHeader;

      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/katalog');
        authHeader = request.headers['Authorization'];
        return http.Response(jsonEncode(_katalogCodPayload()), 200);
      });

      final repo = CodManualRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final result = await repo.fetchKatalog();

      expect(authHeader, 'Bearer token-kasir');
      expect(result, hasLength(2));
      expect(result.first.produk, 'isi_ulang');
      expect(result.first.hargaCod, 7000);
      expect(result.last.produk, 'galon_keran_air');
      expect(result.last.hargaCod, 155000);
    });

    test('cariPelanggan menyandikan nomor HP pada query string dan mengembalikan data atau null', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      final capturedQueries = <String>[];

      final client = MockClient((request) async {
        expect(request.method, 'GET');
        expect(request.url.path, '/api/v1/pelanggan');
        capturedQueries.add(request.url.queryParameters['no_hp'] ?? '');

        if (request.url.queryParameters['no_hp'] == '+62 812-3456-7890') {
          return http.Response(
            jsonEncode({
              'data': {
                'nama': 'Ibu Siti',
                'alamat': 'Jl. Merpati No. 12',
              },
            }),
            200,
          );
        }

        return http.Response(jsonEncode({'data': null}), 200);
      });

      final repo = CodManualRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final found = await repo.cariPelanggan(' +62 812-3456-7890 ');
      expect(found, isNotNull);
      expect(found!.nama, 'Ibu Siti');
      expect(found.alamat, 'Jl. Merpati No. 12');

      final missing = await repo.cariPelanggan('089999999999');
      expect(missing, isNull);
      expect(capturedQueries, ['+62 812-3456-7890', '089999999999']);
    });

    test('simpanCod mengirim data pemesan, items, metode_bayar tanpa harga/cabang/status palsu', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      Map<String, dynamic>? sentBody;

      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/transaksi/cod');
        expect(request.headers['Authorization'], 'Bearer token-kasir');
        sentBody = jsonDecode(request.body) as Map<String, dynamic>;

        return http.Response(
          jsonEncode({
            'message': 'Pesanan COD Telepon/WA berhasil disimpan.',
            'data': {
              'id': 88,
              'cabang_id': 1,
              'pelanggan_id': 12,
              'nama_pemesan': 'Ibu Siti',
              'no_hp_pemesan': '081234567890',
              'alamat_antar': 'Jl. Merpati No. 12',
              'jenis_item': 'campuran',
              'jenis_item_label': 'Campuran',
              'jumlah_galon': 3,
              'total_harga': 169000,
              'metode_bayar': 'qr',
              'metode_bayar_label': 'QR statis',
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

      final repo = CodManualRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final result = await repo.simpanCod(
        namaPemesan: ' Ibu Siti ',
        noHpPemesan: ' 081234567890 ',
        alamatAntar: ' Jl. Merpati No. 12 ',
        items: const [
          {'produk': 'isi_ulang', 'jumlah': 2},
          {'produk': 'galon_keran_air', 'jumlah': 1},
        ],
        metodeBayar: MetodePembayaranCod.qr,
      );

      expect(sentBody, {
        'nama_pemesan': 'Ibu Siti',
        'no_hp_pemesan': '081234567890',
        'alamat_antar': 'Jl. Merpati No. 12',
        'items': [
          {'produk': 'isi_ulang', 'jumlah': 2},
          {'produk': 'galon_keran_air', 'jumlah': 1},
        ],
        'metode_bayar': 'qr',
      });
      expect(sentBody!.containsKey('cabang_id'), isFalse);
      expect(sentBody!.containsKey('total_harga'), isFalse);
      expect(sentBody!.containsKey('status'), isFalse);

      expect(result.id, 88);
      expect(result.pelangganId, 12);
      expect(result.status, 'diproses');
      expect(result.statusLabel, 'Diproses');
      expect(result.totalHarga, 169000);
      expect(result.items, hasLength(2));
    });

    test('validasi 422, error sesi 401/403, dan gangguan jaringan menghasilkan ApiException yang sesuai', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';

      final client422 = MockClient((request) async {
        return http.Response(
          jsonEncode({
            'message': 'Data yang dikirim tidak valid.',
            'errors': {
              'no_hp_pemesan': ['Format nomor HP tidak sah.'],
            },
          }),
          422,
        );
      });

      final repo422 = CodManualRepository(
        apiClient: ApiClient(httpClient: client422),
        tokenStorage: storage,
      );

      await expectLater(
        repo422.simpanCod(
          namaPemesan: 'Budi',
          noHpPemesan: 'abc',
          alamatAntar: 'Jl. Mawar No. 1',
          items: const [
            {'produk': 'isi_ulang', 'jumlah': 1},
          ],
          metodeBayar: MetodePembayaranCod.tunai,
        ),
        throwsA(
          isA<ApiException>()
              .having((e) => e.statusCode, 'statusCode', 422)
              .having((e) => e.fieldErrors['no_hp_pemesan'], 'fieldError', 'Format nomor HP tidak sah.'),
        ),
      );

      final client403 = MockClient((request) async {
        return http.Response(
          jsonEncode({'message': 'Akun dinonaktifkan.'}),
          403,
        );
      });

      final repo403 = CodManualRepository(
        apiClient: ApiClient(httpClient: client403),
        tokenStorage: storage,
      );

      await expectLater(
        repo403.cariPelanggan('081234567890'),
        throwsA(
          isA<ApiException>()
              .having((e) => e.isSessionInvalid, 'isSessionInvalid', isTrue),
        ),
      );

      final clientOffline = MockClient((request) async {
        throw const SocketException('Network unreachable');
      });

      final repoOffline = CodManualRepository(
        apiClient: ApiClient(httpClient: clientOffline),
        tokenStorage: storage,
      );

      await expectLater(
        repoOffline.simpanCod(
          namaPemesan: 'Budi',
          noHpPemesan: '081234567890',
          alamatAntar: 'Jl. Mawar No. 1',
          items: const [
            {'produk': 'isi_ulang', 'jumlah': 1},
          ],
          metodeBayar: MetodePembayaranCod.tunai,
        ),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', isNull),
        ),
      );
    });

    test('daftarPelanggan mengirim cari & halaman lalu membaca meta', () async {
      final storage = MemoryTokenStorage()..token = 'token-kasir';
      Uri? diminta;

      final client = MockClient((request) async {
        diminta = request.url;
        return http.Response(
          jsonEncode({
            'data': [
              {'id': 5, 'nama': 'Bu Siti', 'no_hp': '081234567890', 'alamat': 'Jl. Merpati No. 12'},
            ],
            'meta': {'halaman': 2, 'halaman_terakhir': 3, 'per_halaman': 10, 'total': 21},
          }),
          200,
        );
      });

      final repo = CodManualRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: storage,
      );

      final hasil = await repo.daftarPelanggan(cari: ' siti ', halaman: 2);

      expect(diminta?.path, '/api/v1/pelanggan/daftar');
      expect(diminta?.queryParameters, {'halaman': '2', 'cari': 'siti'});
      expect(hasil.items.single.noHp, '081234567890');
      expect(hasil.halaman, 2);
      expect(hasil.adaBerikutnya, isTrue);
      expect(hasil.total, 21);
      expect(formatNomorTampil('081234567890'), '0812 3456 7890');
    });

    test('daftarPelanggan menolak respons tanpa meta', () async {
      final client = MockClient(
        (_) async => http.Response(jsonEncode({'data': <Object>[]}), 200),
      );
      final repo = CodManualRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'token-kasir',
      );

      await expectLater(repo.daftarPelanggan(), throwsA(isA<ApiException>()));
    });
  });

  group('PhoneFormatValidator', () {
    test('menerima format +62, 08, 8 dan menolak huruf atau nomor terlalu pendek', () {
      expect(PhoneFormatValidator.isValid('081234567890'), isTrue);
      expect(PhoneFormatValidator.isValid('+62 812-3456-7890'), isTrue);
      expect(PhoneFormatValidator.isValid('81234567890'), isTrue);
      expect(PhoneFormatValidator.normalize('0812-3456-7890'), '6281234567890');

      expect(PhoneFormatValidator.isValid('08123'), isFalse);
      expect(PhoneFormatValidator.isValid('08123456789a'), isFalse);
      expect(PhoneFormatValidator.isValid(''), isFalse);
    });
  });
}
