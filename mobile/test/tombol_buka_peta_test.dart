import 'package:auflow_mobile/core/widgets/tombol_buka_peta.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _bungkus(Widget child) {
  return MaterialApp(home: Scaffold(body: Center(child: child)));
}

void main() {
  testWidgets('membuka tautan https lokasi antar', (tester) async {
    Uri? dibuka;

    await tester.pumpWidget(
      _bungkus(
        TombolBukaPeta(
          url: 'https://maps.app.goo.gl/AbCdEf123',
          pembuka: (uri) async {
            dibuka = uri;
            return true;
          },
        ),
      ),
    );

    await tester.tap(find.text('Buka di Google Maps'));
    await tester.pumpAndSettle();

    expect(dibuka, Uri.parse('https://maps.app.goo.gl/AbCdEf123'));
    expect(find.text('Tautan lokasi tidak dapat dibuka.'), findsNothing);
  });

  testWidgets('tidak membuka tautan non-https dan memberi tahu bila gagal', (
    tester,
  ) async {
    var dipanggil = false;

    await tester.pumpWidget(
      _bungkus(
        TombolBukaPeta(
          url: 'javascript:alert(1)',
          pembuka: (uri) async {
            dipanggil = true;
            return true;
          },
        ),
      ),
    );

    await tester.tap(find.text('Buka di Google Maps'));
    await tester.pumpAndSettle();

    expect(dipanggil, isFalse);
    expect(find.text('Tautan lokasi tidak dapat dibuka.'), findsOneWidget);
  });
}
