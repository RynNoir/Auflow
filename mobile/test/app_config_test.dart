import 'package:auflow_mobile/core/config/app_config.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('mode debug tidak pernah menampilkan peringatan alamat server', () {
    expect(
      AppConfig.periksaAlamatServer(baseUrl: 'http://10.0.2.2:8000', rilis: false),
      isNull,
    );
  });

  test('APK rilis dengan alamat emulator atau http diberi peringatan', () {
    expect(
      AppConfig.periksaAlamatServer(baseUrl: 'http://10.0.2.2:8000', rilis: true),
      contains('belum diatur'),
    );
    expect(
      AppConfig.periksaAlamatServer(baseUrl: 'http://192.168.1.5:8000', rilis: true),
      contains('https'),
    );
  });

  test('APK rilis dengan alamat https dianggap aman', () {
    expect(
      AppConfig.periksaAlamatServer(baseUrl: 'https://auflow.example.com', rilis: true),
      isNull,
    );
  });
}
