import 'dart:convert';
import 'dart:typed_data';

import 'package:auflow_mobile/core/network/api_exception.dart';
import 'package:auflow_mobile/core/theme/app_theme.dart';
import 'package:auflow_mobile/features/kurir_qris/presentation/kurir_qris_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

/// PNG transparan 1x1 piksel untuk menguji tampilan gambar QR.
final Uint8List _pngKecil = base64Decode(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
);

Widget _buildPage({
  required PengambilQrCabang ambilQr,
  Future<void> Function([String? notice])? onSessionExpired,
}) {
  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: KurirQrisPage(
        namaCabang: 'Cabang Siteba',
        ambilQr: ambilQr,
        onSessionExpired: onSessionExpired ?? ([_]) async {},
      ),
    ),
  );
}

void main() {
  testWidgets('menampilkan gambar QRIS dan nama cabang kurir', (tester) async {
    await tester.pumpWidget(_buildPage(ambilQr: () async => _pngKecil));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('qris-gambar')), findsOneWidget);
    expect(find.text('Cabang Siteba'), findsOneWidget);
    expect(find.byKey(const Key('qris-kosong')), findsNothing);
  });

  testWidgets('menampilkan empty state bila QR cabang belum diunggah (404 atau null)', (
    tester,
  ) async {
    await tester.pumpWidget(
      _buildPage(
        ambilQr: () async => throw const ApiException(
          message: 'QRIS cabang belum diunggah.',
          statusCode: 404,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('qris-kosong')), findsOneWidget);
    expect(find.byKey(const Key('qris-gambar')), findsNothing);

    await tester.pumpWidget(const SizedBox());
    await tester.pumpWidget(_buildPage(ambilQr: () async => null));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('qris-kosong')), findsOneWidget);
  });

  testWidgets('menampilkan pesan gagal lalu berhasil setelah muat ulang', (tester) async {
    var panggilan = 0;
    Future<Uint8List?> ambilQr() async {
      panggilan++;
      if (panggilan == 1) {
        throw const ApiException(message: 'Tidak dapat terhubung.');
      }
      return _pngKecil;
    }

    await tester.pumpWidget(_buildPage(ambilQr: ambilQr));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('qris-gagal')), findsOneWidget);
    expect(find.textContaining('Koneksi terputus'), findsOneWidget);

    await tester.tap(find.byKey(const Key('qris-muat-ulang')));
    await tester.pumpAndSettle();

    expect(panggilan, 2);
    expect(find.byKey(const Key('qris-gambar')), findsOneWidget);
  });

  testWidgets('sesi tidak valid memanggil onSessionExpired', (tester) async {
    String? pesanSesi;
    await tester.pumpWidget(
      _buildPage(
        ambilQr: () async => throw const ApiException(
          message: 'Sesi berakhir.',
          statusCode: 401,
        ),
        onSessionExpired: ([notice]) async {
          pesanSesi = notice;
        },
      ),
    );
    await tester.pumpAndSettle();

    expect(pesanSesi, 'Sesi berakhir.');
  });
}
