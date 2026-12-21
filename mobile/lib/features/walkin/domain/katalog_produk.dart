/// Metode pembayaran resmi Auflow (PRD §6).
enum MetodePembayaranWalkIn {
  tunai('tunai', 'Tunai'),
  qr('qr', 'QR statis');

  const MetodePembayaranWalkIn(this.apiValue, this.label);

  final String apiValue;
  final String label;
}

/// Item produk dari endpoint `GET /api/v1/katalog` untuk kanal walk-in.
class KatalogProduk {
  const KatalogProduk({
    required this.produk,
    required this.nama,
    required this.jenisItem,
    required this.hargaWalkIn,
  });

  final String produk;
  final String nama;
  final String jenisItem;
  final int hargaWalkIn;

  bool get isIsiUlang => jenisItem == 'isi_ulang';

  factory KatalogProduk.fromJson(Map<String, dynamic> json) {
    final kode = (json['produk'] as String?)?.trim() ?? '';
    final nama = (json['nama'] as String?)?.trim() ?? kode;
    final jenis = (json['jenis_item'] as String?)?.trim() ?? 'isi_ulang';
    final harga = (json['harga_walk_in'] as num?)?.toInt() ?? 0;

    return KatalogProduk(
      produk: kode,
      nama: nama,
      jenisItem: jenis,
      hargaWalkIn: harga,
    );
  }
}

/// Format angka integer menjadi Rupiah tanpa desimal (contoh: `Rp18.000`).
String formatRupiah(int amount) {
  final isNegative = amount < 0;
  final digits = amount.abs().toString();
  final buffer = StringBuffer();

  for (var i = 0; i < digits.length; i++) {
    final remaining = digits.length - i;
    buffer.write(digits[i]);
    if (remaining > 1 && remaining % 3 == 1) {
      buffer.write('.');
    }
  }

  return isNegative ? '-Rp$buffer' : 'Rp$buffer';
}
