/// Metode pembayaran COD manual (PRD §6).
enum MetodePembayaranCod {
  tunai('tunai', 'Tunai'),
  qr('qr', 'QR statis');

  const MetodePembayaranCod(this.apiValue, this.label);

  final String apiValue;
  final String label;
}

/// Status pencarian data pelanggan berdasarkan nomor HP (US-33 / US-25).
enum StatusLookupPelanggan {
  idle,
  ditemukan,
  baru,
}

/// Item produk dari endpoint `GET /api/v1/katalog` untuk kanal COD.
class KatalogProdukCod {
  const KatalogProdukCod({
    required this.produk,
    required this.nama,
    required this.jenisItem,
    required this.hargaCod,
  });

  final String produk;
  final String nama;
  final String jenisItem;
  final int hargaCod;

  bool get isIsiUlang => jenisItem == 'isi_ulang';

  factory KatalogProdukCod.fromJson(Map<String, dynamic> json) {
    final kode = (json['produk'] as String?)?.trim() ?? '';
    final nama = (json['nama'] as String?)?.trim() ?? kode;
    final jenis = (json['jenis_item'] as String?)?.trim() ?? 'isi_ulang';
    final harga = (json['harga_cod'] as num?)?.toInt() ?? 0;

    return KatalogProdukCod(
      produk: kode,
      nama: nama,
      jenisItem: jenis,
      hargaCod: harga,
    );
  }
}

/// Data pelanggan tersimpan yang dikembalikan oleh `GET /api/v1/pelanggan`.
class PelangganLookup {
  const PelangganLookup({
    required this.nama,
    required this.alamat,
  });

  final String nama;
  final String alamat;

  factory PelangganLookup.fromJson(Map<String, dynamic> json) {
    return PelangganLookup(
      nama: (json['nama'] as String?)?.trim() ?? '',
      alamat: (json['alamat'] as String?)?.trim() ?? '',
    );
  }
}

/// Cara kasir mengisi data pelanggan di form COD manual.
enum ModeInputPelanggan {
  /// Pilih dari daftar pelanggan tersimpan (semua cabang).
  daftar,

  /// Ketik data pelanggan baru; nomor yang ternyata sudah ada tetap terisi otomatis.
  baru,
}

/// Satu baris daftar pelanggan dari `GET /api/v1/pelanggan/daftar`.
class PelangganDaftarItem {
  const PelangganDaftarItem({
    required this.id,
    required this.nama,
    required this.noHp,
    required this.alamat,
  });

  final int id;
  final String nama;

  /// Nomor dalam bentuk yang biasa diketik (`0812...`), siap dikirim ke `POST /api/v1/transaksi/cod`.
  final String noHp;
  final String alamat;

  factory PelangganDaftarItem.fromJson(Map<String, dynamic> json) {
    return PelangganDaftarItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: (json['nama'] as String?)?.trim() ?? '',
      noHp: (json['no_hp'] as String?)?.trim() ?? '',
      alamat: (json['alamat'] as String?)?.trim() ?? '',
    );
  }
}

/// Satu halaman daftar pelanggan beserta info halaman dari `meta`.
class HalamanPelanggan {
  const HalamanPelanggan({
    required this.items,
    required this.halaman,
    required this.halamanTerakhir,
    required this.total,
  });

  final List<PelangganDaftarItem> items;
  final int halaman;
  final int halamanTerakhir;
  final int total;

  bool get adaBerikutnya => halaman < halamanTerakhir;
}

/// Nomor `081234567890` ditampilkan sebagai `0812 3456 7890` agar mudah dibaca.
String formatNomorTampil(String noHp) {
  final buffer = StringBuffer();
  for (var i = 0; i < noHp.length; i++) {
    if (i > 0 && i % 4 == 0) {
      buffer.write(' ');
    }
    buffer.write(noHp[i]);
  }
  return buffer.toString();
}

/// Satu baris rincian produk pada pesanan COD yang tersimpan.
class CodItemResult {
  const CodItemResult({
    required this.produk,
    required this.nama,
    required this.jumlah,
    required this.hargaSatuan,
    required this.subtotal,
  });

  final String produk;
  final String nama;
  final int jumlah;
  final int hargaSatuan;
  final int subtotal;

  factory CodItemResult.fromJson(Map<String, dynamic> json) {
    return CodItemResult(
      produk: (json['produk'] as String?) ?? '',
      nama: (json['nama'] as String?) ?? '',
      jumlah: (json['jumlah'] as num?)?.toInt() ?? 0,
      hargaSatuan: (json['harga_satuan'] as num?)?.toInt() ?? 0,
      subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Hasil pesanan COD manual yang tersimpan di server (`POST /api/v1/transaksi/cod`).
class CodPesananResult {
  const CodPesananResult({
    required this.id,
    required this.cabangId,
    required this.pelangganId,
    required this.namaPemesan,
    required this.noHpPemesan,
    required this.alamatAntar,
    required this.jenisItem,
    required this.jenisItemLabel,
    required this.jumlahGalon,
    required this.totalHarga,
    required this.metodeBayar,
    required this.metodeBayarLabel,
    required this.status,
    required this.statusLabel,
    required this.tanggal,
    required this.items,
  });

  final int id;
  final int cabangId;
  final int? pelangganId;
  final String namaPemesan;
  final String noHpPemesan;
  final String alamatAntar;
  final String jenisItem;
  final String jenisItemLabel;
  final int jumlahGalon;
  final int totalHarga;
  final String metodeBayar;
  final String metodeBayarLabel;
  final String status;
  final String statusLabel;
  final String tanggal;
  final List<CodItemResult> items;

  factory CodPesananResult.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final parsedItems = <CodItemResult>[];
    if (rawItems is List) {
      for (final entry in rawItems) {
        if (entry is Map<String, dynamic>) {
          parsedItems.add(CodItemResult.fromJson(entry));
        }
      }
    }

    return CodPesananResult(
      id: (json['id'] as num?)?.toInt() ?? 0,
      cabangId: (json['cabang_id'] as num?)?.toInt() ?? 0,
      pelangganId: (json['pelanggan_id'] as num?)?.toInt(),
      namaPemesan: (json['nama_pemesan'] as String?) ?? '',
      noHpPemesan: (json['no_hp_pemesan'] as String?) ?? '',
      alamatAntar: (json['alamat_antar'] as String?) ?? '',
      jenisItem: (json['jenis_item'] as String?) ?? '',
      jenisItemLabel: (json['jenis_item_label'] as String?) ?? '',
      jumlahGalon: (json['jumlah_galon'] as num?)?.toInt() ?? 0,
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      metodeBayar: (json['metode_bayar'] as String?) ?? '',
      metodeBayarLabel: (json['metode_bayar_label'] as String?) ?? '',
      status: (json['status'] as String?) ?? '',
      statusLabel: (json['status_label'] as String?) ?? '',
      tanggal: (json['tanggal'] as String?) ?? '',
      items: parsedItems,
    );
  }
}

/// Aturan validasi format nomor HP Indonesia sesuai `CustomerPhoneService` di backend.
class PhoneFormatValidator {
  const PhoneFormatValidator._();

  static final RegExp _inputPattern = RegExp(r'^[0-9+\s\-().]+$');
  static final RegExp _nonDigit = RegExp(r'[^\d]');
  static final RegExp _normalizedPattern = RegExp(r'^62[0-9]{8,13}$');

  static const String invalidFormatMessage =
      'Format nomor HP tidak sah. Gunakan nomor seluler, misalnya 081234567890.';

  static String normalize(String input) {
    final digits = input.replaceAll(_nonDigit, '');
    if (digits.startsWith('0')) {
      return '62${digits.substring(1)}';
    }
    if (digits.startsWith('62')) {
      return digits;
    }
    if (digits.startsWith('8')) {
      return '62$digits';
    }
    return digits;
  }

  static bool isValid(String input) {
    final trimmed = input.trim();
    if (trimmed.isEmpty || trimmed.length > 30) {
      return false;
    }
    if (!_inputPattern.hasMatch(trimmed)) {
      return false;
    }
    return _normalizedPattern.hasMatch(normalize(trimmed));
  }
}
