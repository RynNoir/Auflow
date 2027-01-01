import '../../../core/utils/waktu_formatter.dart';
import '../../kurir_tugas/domain/kurir_tugas.dart';

/// Tab daftar pesanan COD Kasir: aktif (diproses, dijemput, diantar) atau riwayat (selesai, dibatalkan).
enum TabPesananKasir {
  aktif('aktif', 'Aktif'),
  riwayat('riwayat', 'Riwayat');

  const TabPesananKasir(this.apiValue, this.label);

  final String apiValue;
  final String label;
}

/// Satu pesanan COD cabang dari `GET /api/v1/kasir/pesanan`.
class KasirPesanan {
  const KasirPesanan({
    required this.id,
    required this.namaPemesan,
    required this.alamatAntar,
    required this.jumlahGalon,
    required this.totalHarga,
    required this.metodeBayarLabel,
    required this.status,
    required this.statusLabel,
    required this.tanggal,
    required this.dipesanOnline,
    required this.bisaTugaskanKurir,
    this.items = const [],
    this.createdAt,
    this.kurirId,
    this.namaKurir,
    this.lokasiAntar,
  });

  final int id;
  final String namaPemesan;
  final String alamatAntar;
  final int jumlahGalon;
  final int totalHarga;
  final String metodeBayarLabel;
  final StatusTugasCod status;
  final String statusLabel;
  final String tanggal;
  final String? createdAt;
  final List<KurirTugasItem> items;
  final bool dipesanOnline;
  final bool bisaTugaskanKurir;
  final int? kurirId;
  final String? namaKurir;

  /// Tautan Google Maps opsional dari pelanggan atau kasir.
  final String? lokasiAntar;

  bool get sudahAdaKurir => kurirId != null;

  String get displayStatusLabel =>
      statusLabel.trim().isNotEmpty ? statusLabel : status.label;

  String get waktuRingkas => formatTanggalJam(tanggal, createdAt);

  factory KasirPesanan.fromJson(Map<String, dynamic> json) {
    final rawKurir = json['kurir'];
    final kurir = rawKurir is Map<String, dynamic> ? rawKurir : null;

    return KasirPesanan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      namaPemesan: ((json['nama_pemesan'] as String?) ?? '').trim(),
      alamatAntar: ((json['alamat_antar'] as String?) ?? '').trim(),
      lokasiAntar: teksLokasiAtauNull(json['lokasi_antar']),
      jumlahGalon: (json['jumlah_galon'] as num?)?.toInt() ?? 0,
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      metodeBayarLabel: (json['metode_bayar_label'] as String?) ?? '',
      status: StatusTugasCod.fromApi(json['status'] as String?),
      statusLabel: (json['status_label'] as String?) ?? '',
      tanggal: (json['tanggal'] as String?) ?? '',
      createdAt: json['created_at'] as String?,
      items: KurirTugasItem.parseList(json['items']),
      dipesanOnline: json['dipesan_online'] == true,
      bisaTugaskanKurir: json['bisa_tugaskan_kurir'] == true,
      kurirId: (kurir?['id'] as num?)?.toInt(),
      namaKurir: kurir?['nama'] as String?,
    );
  }
}

/// Kurir aktif di cabang Kasir dari `GET /api/v1/kasir/kurir`.
class KurirPilihan {
  const KurirPilihan({
    required this.id,
    required this.nama,
    required this.jumlahTugasAktif,
  });

  final int id;
  final String nama;
  final int jumlahTugasAktif;

  factory KurirPilihan.fromJson(Map<String, dynamic> json) {
    return KurirPilihan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: (json['nama'] as String?) ?? '-',
      jumlahTugasAktif: (json['jumlah_tugas_aktif'] as num?)?.toInt() ?? 0,
    );
  }
}

class KasirPesananDaftarResult {
  const KasirPesananDaftarResult({
    required this.pesananList,
    required this.jumlahAktif,
    required this.jumlahBelumAdaKurir,
  });

  final List<KasirPesanan> pesananList;
  final int jumlahAktif;
  final int jumlahBelumAdaKurir;
}
