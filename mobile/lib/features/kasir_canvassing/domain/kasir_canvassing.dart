import '../../../core/utils/waktu_formatter.dart';
import '../../kurir_canvassing/domain/kurir_canvassing.dart';

/// Tab daftar verifikasi canvassing Kasir, sejajar dengan halaman web `kasir.canvassing`.
enum TabVerifikasiCanvassing {
  menunggu('menunggu', 'Menunggu'),
  tervalidasi('tervalidasi', 'Sesuai'),
  ditolak('ditolak', 'Tidak sesuai'),
  semua('semua', 'Semua');

  const TabVerifikasiCanvassing(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static TabVerifikasiCanvassing fromApi(String? value) {
    return TabVerifikasiCanvassing.values.firstWhere(
      (tab) => tab.apiValue == value,
      orElse: () => TabVerifikasiCanvassing.menunggu,
    );
  }
}

/// Satu catatan canvassing di cabang Kasir dari `GET /api/v1/kasir/canvassing`.
class KasirCanvassingCatatan {
  const KasirCanvassingCatatan({
    required this.id,
    required this.jumlahGalon,
    required this.totalHarga,
    required this.metodeBayar,
    required this.metodeBayarLabel,
    required this.status,
    required this.statusLabel,
    required this.tanggal,
    required this.namaKurir,
    this.createdAt,
    this.namaVerifikator,
    this.catatanVerifikasi,
  });

  final int id;
  final int jumlahGalon;
  final int totalHarga;
  final MetodePembayaranCanvassing metodeBayar;
  final String metodeBayarLabel;
  final StatusCanvassing status;
  final String statusLabel;
  final String tanggal;
  final String? createdAt;
  final String namaKurir;
  final String? namaVerifikator;
  final String? catatanVerifikasi;

  bool get menungguVerifikasi => status == StatusCanvassing.menungguVerifikasi;

  String get displayStatusLabel =>
      statusLabel.trim().isNotEmpty ? statusLabel : status.label;

  String get displayMetodeLabel => metodeBayarLabel.trim().isNotEmpty
      ? metodeBayarLabel
      : metodeBayar.label;

  String get waktuRingkas => formatTanggalJam(tanggal, createdAt);

  factory KasirCanvassingCatatan.fromJson(Map<String, dynamic> json) {
    return KasirCanvassingCatatan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      jumlahGalon: (json['jumlah_galon'] as num?)?.toInt() ?? 0,
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      metodeBayar: MetodePembayaranCanvassing.fromApi(
        json['metode_bayar'] as String?,
      ),
      metodeBayarLabel: (json['metode_bayar_label'] as String?) ?? '',
      status: StatusCanvassing.fromApi(json['status'] as String?),
      statusLabel: (json['status_label'] as String?) ?? '',
      tanggal: (json['tanggal'] as String?) ?? '',
      createdAt: _teks(json['created_at']),
      namaKurir: _namaDari(json['kurir']) ?? '-',
      namaVerifikator: _namaDari(json['verifikator']),
      catatanVerifikasi: _teks(json['catatan_verifikasi']),
    );
  }

  static String? _namaDari(Object? raw) {
    return raw is Map<String, dynamic> ? _teks(raw['nama']) : null;
  }

  static String? _teks(Object? raw) {
    return raw is String && raw.trim().isNotEmpty ? raw.trim() : null;
  }
}

/// Respons daftar verifikasi canvassing beserta jumlah per tab dan ringkasan setoran menunggu.
class KasirCanvassingDaftarResult {
  const KasirCanvassingDaftarResult({
    required this.catatanList,
    required this.jumlahPerTab,
    required this.menungguGalon,
    required this.menungguSetoran,
  });

  final List<KasirCanvassingCatatan> catatanList;
  final Map<TabVerifikasiCanvassing, int> jumlahPerTab;
  final int menungguGalon;
  final int menungguSetoran;
}
