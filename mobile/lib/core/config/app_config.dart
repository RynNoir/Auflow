class AppConfig {
  const AppConfig._();

  static const String _rawBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000',
  );

  /// URL dasar backend Laravel (tanpa trailing slash).
  /// Untuk Android Emulator gunakan default `http://10.0.2.2:8000`,
  /// atau timpa lewat `--dart-define=API_BASE_URL=http://192.168.x.x:8000`.
  static String get apiBaseUrl {
    var base = _rawBaseUrl.trim();
    while (base.endsWith('/')) {
      base = base.substring(0, base.length - 1);
    }
    return base.isEmpty ? 'http://10.0.2.2:8000' : base;
  }
}
