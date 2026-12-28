import 'dart:convert';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/kasir_pesanan/data/kasir_pesanan_repository.dart';
import 'package:auflow_mobile/features/kasir_pesanan/domain/kasir_pesanan.dart';
import 'package:auflow_mobile/features/kasir_pesanan/presentation/kasir_pesanan_controller.dart';
import 'package:auflow_mobile/features/kasir_pesanan/presentation/kasir_pesanan_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Map<String, dynamic> _pesanan({
  int id = 20,
  String status = 'diproses',
  Map<String, dynamic>? kurir,
  List<Map<String, dynamic>>? items,
}) {
  return {
    'id': id,
    'cabang_id': 1,
    'kurir_id': kurir?['id'],
    'nama_pemesan': 'Bu Siti',
    'no_hp_pemesan': '081234567890',
    'alamat_antar': 'Jl. Merpati No. 12',
    'jumlah_galon': 2,
    'total_harga': 14000,
    'metode_bayar': 'tunai',
    'metode_bayar_label': 'Tunai',
    'status': status,
    'status_label': status[0].toUpperCase() + status.substring(1),
    'tanggal': '2026-12-27',
    'created_at': '2026-12-27T14:25:00',
    'items': items ??
        const [
          {
            'produk': 'isi_ulang',
            'nama': 'Air isi ulang',
            'jumlah': 2,
            'harga_satuan': 7000,
            'subtotal': 14000,
          },
        ],
    'kurir': kurir,
    'dipesan_online': false,
    'bisa_tugaskan_kurir': status == 'diproses',
  };
}

Map<String, dynamic> _daftar(List<Map<String, dynamic>> data, {int belumAdaKurir = 1}) {
  return {
    'data': data,
    'meta': {'tab': 'aktif', 'jumlah_aktif': data.length, 'jumlah_belum_ada_kurir': belumAdaKurir},
  };
}

const _daftarKurir = {
  'data': [
    {'id': 5, 'nama': 'Andi', 'jumlah_tugas_aktif': 0},
    {'id': 6, 'nama': 'Budi', 'jumlah_tugas_aktif': 2},
  ],
};

KasirPesananController _controller(
  MockClient client, {
  Future<void> Function([String? notice])? onSessionExpired,
}) {
  return KasirPesananController(
    repository: KasirPesananRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
    ),
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );
}

Widget _app(KasirPesananController controller) {
  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(body: KasirPesananPage(controller: controller)),
  );
}

void main() {
  group('KasirPesananRepository', () {
    test('fetchPesanan membaca kurir dan hak penugasan', () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/kasir/pesanan');
        expect(request.url.queryParameters['tab'], 'aktif');
        return http.Response(
          jsonEncode(_daftar([
            _pesanan(),
            _pesanan(id: 21, status: 'diantar', kurir: {'id': 6, 'nama': 'Budi'}),
          ])),
          200,
        );
      });

      final repo = KasirPesananRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
      );
      final hasil = await repo.fetchPesanan(TabPesananKasir.aktif);

      expect(hasil.pesananList.first.sudahAdaKurir, isFalse);
      expect(hasil.pesananList.first.bisaTugaskanKurir, isTrue);
      expect(hasil.pesananList.last.namaKurir, 'Budi');
      expect(hasil.pesananList.last.bisaTugaskanKurir, isFalse);
      expect(hasil.jumlahBelumAdaKurir, 1);
    });

    test('tugaskanKurir hanya mengirim kurir_id', () async {
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/kasir/pesanan/20/kurir');
        expect(jsonDecode(request.body), {'kurir_id': 5});
        return http.Response(jsonEncode({'data': _pesanan(kurir: {'id': 5, 'nama': 'Andi'})}), 200);
      });

      final repo = KasirPesananRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
      );

      expect((await repo.tugaskanKurir(pesananId: 20, kurirId: 5)).namaKurir, 'Andi');
    });
  });

  group('KasirPesananController', () {
    test('penugasan memperbarui kartu dan jumlah pesanan tanpa kurir', () async {
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          return http.Response(jsonEncode({'data': _pesanan(kurir: {'id': 5, 'nama': 'Andi'})}), 200);
        }
        return http.Response(jsonEncode(_daftar([_pesanan()])), 200);
      }));
      await controller.loadPesanan();

      final hasil = await controller.tugaskanKurir(
        pesanan: controller.pesananList.single,
        kurir: const KurirPilihan(id: 5, nama: 'Andi', jumlahTugasAktif: 0),
      );

      expect(hasil.success, isTrue);
      expect(hasil.message, 'Kurir Andi ditugaskan ke pesanan #COD-20.');
      expect(controller.pesananList.single.namaKurir, 'Andi');
      expect(controller.jumlahBelumAdaKurir, 0);
    });

    test('pesanan yang sudah dijemput menampilkan pesan server dan tidak berubah', () async {
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          return http.Response(
            jsonEncode({
              'message': 'Kurir hanya bisa ditugaskan selama pesanan masih Diproses.',
              'errors': {'status': ['Kurir hanya bisa ditugaskan selama pesanan masih Diproses.']},
            }),
            422,
          );
        }
        return http.Response(jsonEncode(_daftar([_pesanan()])), 200);
      }));
      await controller.loadPesanan();

      final hasil = await controller.tugaskanKurir(
        pesanan: controller.pesananList.single,
        kurir: const KurirPilihan(id: 5, nama: 'Andi', jumlahTugasAktif: 0),
      );

      expect(hasil.success, isFalse);
      expect(controller.errorMessage, contains('masih Diproses'));
      expect(controller.pesananList.single.sudahAdaKurir, isFalse);
    });

    test('sesi berakhir (403) memanggil onSessionExpired', () async {
      String? notice;
      final controller = _controller(
        MockClient((request) async => http.Response(jsonEncode({'message': 'Akses ditolak.'}), 403)),
        onSessionExpired: ([n]) async => notice = n,
      );

      await controller.loadPesanan();

      expect(notice, 'Akses ditolak.');
    });
  });

  group('KasirPesananPage', () {
    testWidgets('kasir memilih kurir dari lembar pilihan', (tester) async {
      Map<String, dynamic>? bodyPenugasan;
      final controller = _controller(MockClient((request) async {
        if (request.url.path == '/api/v1/kasir/kurir') {
          return http.Response(jsonEncode(_daftarKurir), 200);
        }
        if (request.method == 'POST') {
          bodyPenugasan = jsonDecode(request.body) as Map<String, dynamic>;
          return http.Response(jsonEncode({'data': _pesanan(kurir: {'id': 6, 'nama': 'Budi'})}), 200);
        }
        return http.Response(
          jsonEncode(_daftar([
            _pesanan(),
            _pesanan(id: 21, status: 'diantar', kurir: {'id': 6, 'nama': 'Budi'}),
          ])),
          200,
        );
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();

      expect(find.text('Belum ada kurir'), findsOneWidget);
      expect(find.text('2026-12-27 · 14:25'), findsNWidgets(2));
      expect(find.text('1 pesanan diproses belum punya kurir.'), findsOneWidget);
      // Pesanan yang sudah diantar tidak bisa diganti kurirnya.
      expect(find.byKey(const Key('kasir-pesanan-tugaskan-21')), findsNothing);

      await tester.tap(find.byKey(const Key('kasir-pesanan-tugaskan-20')));
      await tester.pumpAndSettle();

      expect(find.text('Bebas'), findsOneWidget);
      expect(find.text('2 tugas aktif'), findsOneWidget);

      await tester.tap(find.byKey(const Key('kasir-kurir-6')));
      await tester.pumpAndSettle();

      expect(bodyPenugasan, {'kurir_id': 6});
      expect(find.text('Kurir: Budi'), findsNWidgets(2));
      expect(find.text('Ganti kurir'), findsOneWidget);
      expect(find.text('Semua pesanan diproses sudah punya kurir.'), findsOneWidget);
    });

    testWidgets('lembar pilihan memberi tahu jika belum ada kurir aktif', (tester) async {
      final controller = _controller(MockClient((request) async {
        if (request.url.path == '/api/v1/kasir/kurir') {
          return http.Response(jsonEncode({'data': []}), 200);
        }
        return http.Response(jsonEncode(_daftar([_pesanan()])), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('kasir-pesanan-tugaskan-20')));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('kasir-kurir-kosong')), findsOneWidget);
    });

    testWidgets('menampilkan state kosong', (tester) async {
      final controller = _controller(MockClient((request) async {
        return http.Response(jsonEncode(_daftar([], belumAdaKurir: 0)), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('kasir-pesanan-empty')), findsOneWidget);
    });

    testWidgets('riwayat pesanan menampilkan detail item yang dibeli beserta subtotalnya', (tester) async {
      final controller = _controller(MockClient((request) async {
        final tab = request.url.queryParameters['tab'] ?? 'aktif';
        if (tab == 'riwayat') {
          return http.Response(
            jsonEncode(_daftar([
              {
                ..._pesanan(id: 35, status: 'selesai', kurir: {'id': 6, 'nama': 'Budi'}, items: [
                  {
                    'produk': 'isi_ulang',
                    'nama': 'Air isi ulang',
                    'jumlah': 1,
                    'harga_satuan': 7000,
                    'subtotal': 7000,
                  },
                  {
                    'produk': 'galon_tanpa_keran_air',
                    'nama': 'Galon baru tanpa keran + air',
                    'jumlah': 1,
                    'harga_satuan': 145000,
                    'subtotal': 145000,
                  },
                ]),
                'total_harga': 152000,
              },
            ], belumAdaKurir: 0)),
            200,
          );
        }
        return http.Response(jsonEncode(_daftar([], belumAdaKurir: 0)), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();

      await tester.tap(find.text('Riwayat'));
      await tester.pumpAndSettle();

      expect(find.text('Air isi ulang × 1'), findsOneWidget);
      expect(find.text('Rp7.000'), findsOneWidget);
      expect(find.text('Galon baru tanpa keran + air × 1'), findsOneWidget);
      expect(find.text('Rp145.000'), findsOneWidget);
    });
  });
}
