import 'dart:async';
import 'dart:convert';

import 'package:auflow_mobile/core/network/api_client.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/kasir_canvassing/data/kasir_canvassing_repository.dart';
import 'package:auflow_mobile/features/kasir_canvassing/domain/kasir_canvassing.dart';
import 'package:auflow_mobile/features/kasir_canvassing/presentation/kasir_canvassing_controller.dart';
import 'package:auflow_mobile/features/kasir_canvassing/presentation/kasir_canvassing_page.dart';
import 'package:auflow_mobile/features/kurir_canvassing/domain/kurir_canvassing.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'auth_repository_test.dart';

Map<String, dynamic> _catatan({
  int id = 10,
  String status = 'menunggu_verifikasi',
  int jumlah = 3,
  int total = 21000,
  String? catatanVerifikasi,
}) {
  return {
    'id': id,
    'cabang_id': 1,
    'jumlah_galon': jumlah,
    'total_harga': total,
    'metode_bayar': 'qr',
    'metode_bayar_label': 'QR statis',
    'status': status,
    'status_label': switch (status) {
      'tervalidasi' => 'Pembayaran sesuai',
      'ditolak' => 'Pembayaran tidak sesuai',
      _ => 'Menunggu verifikasi pembayaran',
    },
    'tanggal': '2026-12-27',
    'created_at': '2026-12-27T15:10:00',
    'kurir': {'id': 5, 'nama': 'Budi Kurir'},
    'verifikator': status == 'menunggu_verifikasi' ? null : {'id': 2, 'nama': 'Kasir Ani'},
    'catatan_verifikasi': catatanVerifikasi,
  };
}

Map<String, dynamic> _daftar(List<Map<String, dynamic>> data, {int menunggu = 1}) {
  return {
    'data': data,
    'meta': {
      'tab': 'menunggu',
      'jumlah_per_tab': {'menunggu': menunggu, 'tervalidasi': 4, 'ditolak': 1, 'semua': menunggu + 5},
      'menunggu_galon': 3,
      'menunggu_setoran': 21000,
    },
  };
}

KasirCanvassingController _controller(
  MockClient client, {
  Future<void> Function([String? notice])? onSessionExpired,
}) {
  return KasirCanvassingController(
    repository: KasirCanvassingRepository(
      apiClient: ApiClient(httpClient: client),
      tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
    ),
    onSessionExpired: onSessionExpired ?? ([_]) async {},
  );
}

Widget _app(KasirCanvassingController controller) {
  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(body: KasirCanvassingPage(controller: controller)),
  );
}

void main() {
  group('KasirCanvassingRepository', () {
    test('fetchCatatan mengirim tab dan membaca kurir, jumlah per tab, dan ringkasan', () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/kasir/canvassing');
        expect(request.url.queryParameters['tab'], 'ditolak');
        expect(request.headers['Authorization'], 'Bearer kasir-token');
        return http.Response(
          jsonEncode(_daftar([_catatan(status: 'ditolak', catatanVerifikasi: 'Nominal kurang')])),
          200,
        );
      });

      final repo = KasirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
      );
      final hasil = await repo.fetchCatatan(TabVerifikasiCanvassing.ditolak);

      expect(hasil.catatanList.single.namaKurir, 'Budi Kurir');
      expect(hasil.catatanList.single.namaVerifikator, 'Kasir Ani');
      expect(hasil.catatanList.single.catatanVerifikasi, 'Nominal kurang');
      expect(hasil.jumlahPerTab[TabVerifikasiCanvassing.tervalidasi], 4);
      expect(hasil.menungguSetoran, 21000);
    });

    test('tolak hanya mengirim alasan yang sudah dirapikan', () async {
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/v1/kasir/canvassing/10/tolak');
        expect(jsonDecode(request.body), {'alasan': 'Nominal QR kurang'});
        return http.Response(jsonEncode({'data': _catatan(status: 'ditolak')}), 200);
      });

      final repo = KasirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
      );
      final hasil = await repo.tolak(transaksiId: 10, alasan: '  Nominal QR kurang  ');

      expect(hasil.status, StatusCanvassing.ditolak);
    });

    test('terima tanpa catatan mengirim body kosong', () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/v1/kasir/canvassing/10/terima');
        expect(jsonDecode(request.body), <String, dynamic>{});
        return http.Response(jsonEncode({'data': _catatan(status: 'tervalidasi')}), 200);
      });

      final repo = KasirCanvassingRepository(
        apiClient: ApiClient(httpClient: client),
        tokenStorage: MemoryTokenStorage()..token = 'kasir-token',
      );

      expect((await repo.terima(transaksiId: 10, catatan: '   ')).status, StatusCanvassing.tervalidasi);
    });
  });

  group('KasirCanvassingController', () {
    test('validasiAlasan sama dengan batas server', () {
      expect(KasirCanvassingController.validasiAlasan('   '), 'Keterangan wajib diisi.');
      expect(KasirCanvassingController.validasiAlasan('kur'), contains('minimal 5'));
      expect(KasirCanvassingController.validasiAlasan('x' * 501), contains('maksimal 500'));
      expect(KasirCanvassingController.validasiAlasan('Nominal kurang'), isNull);
    });

    test('tolak dengan alasan pendek tidak memanggil server', () async {
      var dipanggil = 0;
      final controller = _controller(MockClient((request) async {
        dipanggil++;
        return http.Response(jsonEncode(_daftar([_catatan()])), 200);
      }));
      await controller.loadCatatan();
      dipanggil = 0;

      final hasil = await controller.tolak(controller.catatanList.single, alasan: 'ab');

      expect(hasil.success, isFalse);
      expect(dipanggil, 0);
    });

    test('terima mengeluarkan catatan dari tab menunggu dan memperbarui hitungan', () async {
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          return http.Response(jsonEncode({'data': _catatan(status: 'tervalidasi')}), 200);
        }
        return http.Response(jsonEncode(_daftar([_catatan()])), 200);
      }));
      await controller.loadCatatan();

      final hasil = await controller.terima(controller.catatanList.single);

      expect(hasil.success, isTrue);
      expect(hasil.message, contains('#CV-10'));
      expect(controller.catatanList, isEmpty);
      expect(controller.jumlahTab(TabVerifikasiCanvassing.menunggu), 0);
      expect(controller.jumlahTab(TabVerifikasiCanvassing.tervalidasi), 5);
      expect(controller.menungguSetoran, 0);
    });

    test('sesi berakhir (401) memanggil onSessionExpired', () async {
      String? notice;
      final controller = _controller(
        MockClient((request) async => http.Response(jsonEncode({'message': 'Unauthenticated.'}), 401)),
        onSessionExpired: ([n]) async => notice = n,
      );

      await controller.loadCatatan();

      expect(notice, 'Unauthenticated.');
    });

    test('catatan yang sudah diverifikasi kasir lain menampilkan pesan server', () async {
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          return http.Response(
            jsonEncode({
              'message': 'Pembayaran canvassing ini sudah diverifikasi sebelumnya.',
              'errors': {'status': ['Pembayaran canvassing ini sudah diverifikasi sebelumnya.']},
            }),
            422,
          );
        }
        return http.Response(jsonEncode(_daftar([_catatan()])), 200);
      }));
      await controller.loadCatatan();

      final hasil = await controller.terima(controller.catatanList.single);

      expect(hasil.success, isFalse);
      expect(controller.errorMessage, contains('sudah diverifikasi'));
      expect(controller.catatanList, hasLength(1));
    });
  });

  group('KasirCanvassingPage', () {
    testWidgets('menampilkan kartu dan menolak dengan alasan wajib', (tester) async {
      Map<String, dynamic>? bodyTolak;
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          bodyTolak = jsonDecode(request.body) as Map<String, dynamic>;
          return http.Response(
            jsonEncode({'data': _catatan(status: 'ditolak', catatanVerifikasi: 'Nominal QR kurang')}),
            200,
          );
        }
        return http.Response(jsonEncode(_daftar([_catatan()])), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();

      expect(find.text('#CV-10 · 2026-12-27 · 15:10'), findsOneWidget);
      expect(find.text('Kurir: Budi Kurir'), findsOneWidget);
      expect(find.text('Menunggu verifikasi pembayaran'), findsOneWidget);
      expect(find.text('3 galon · Rp21.000 · QR statis'), findsOneWidget);

      await tester.tap(find.byKey(const Key('kasir-canvassing-tolak-10')));
      await tester.pumpAndSettle();

      // Alasan kosong ditolak di dialog dan tidak dikirim.
      await tester.tap(find.byKey(const Key('kasir-tolak-konfirmasi')));
      await tester.pumpAndSettle();
      expect(find.text('Keterangan wajib diisi.'), findsOneWidget);
      expect(bodyTolak, isNull);

      await tester.enterText(find.byKey(const Key('kasir-tolak-alasan')), 'Nominal QR kurang');
      await tester.tap(find.byKey(const Key('kasir-tolak-konfirmasi')));
      await tester.pumpAndSettle();

      expect(bodyTolak, {'alasan': 'Nominal QR kurang'});
      expect(find.byKey(const Key('kasir-canvassing-card-10')), findsNothing);
      expect(find.byKey(const Key('kasir-canvassing-empty')), findsOneWidget);
    });

    testWidgets('menampilkan state kosong dan error', (tester) async {
      var gagal = true;
      final controller = _controller(MockClient((request) async {
        if (gagal) {
          return http.Response(jsonEncode({'message': 'Server sedang sibuk.'}), 500);
        }
        return http.Response(jsonEncode(_daftar([], menunggu: 0)), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('kasir-canvassing-error')), findsOneWidget);
      expect(find.text('Server sedang sibuk.'), findsOneWidget);

      gagal = false;
      await tester.tap(find.text('Coba lagi'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('kasir-canvassing-empty')), findsOneWidget);
    });

    testWidgets('tombol terima dinonaktifkan selama penyimpanan berjalan', (tester) async {
      final selesai = Completer<http.Response>();
      var jumlahPost = 0;
      final controller = _controller(MockClient((request) async {
        if (request.method == 'POST') {
          jumlahPost++;
          return selesai.future;
        }
        return http.Response(jsonEncode(_daftar([_catatan()])), 200);
      }));

      await tester.pumpWidget(_app(controller));
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('kasir-canvassing-terima-10')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('kasir-terima-konfirmasi')));
      await tester.pump();
      await tester.pump();

      expect(find.text('Menyimpan...'), findsOneWidget);
      final tombol = tester.widget<FilledButton>(
        find.ancestor(of: find.text('Menyimpan...'), matching: find.byWidgetPredicate((w) => w is FilledButton)),
      );
      expect(tombol.onPressed, isNull);
      expect(jumlahPost, 1);

      selesai.complete(http.Response(jsonEncode({'data': _catatan(status: 'tervalidasi')}), 200));
      await tester.pumpAndSettle();
      expect(find.textContaining('dicatat sesuai'), findsOneWidget);
    });
  });
}
