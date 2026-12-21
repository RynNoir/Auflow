/// Satu baris rincian item yang dikembalikan backend setelah transaksi disimpan.
class WalkInItemResult {
  const WalkInItemResult({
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

  factory WalkInItemResult.fromJson(Map<String, dynamic> json) {
    return WalkInItemResult(
      produk: (json['produk'] as String?) ?? '',
      nama: (json['nama'] as String?) ?? '',
      jumlah: (json['jumlah'] as num?)?.toInt() ?? 0,
      hargaSatuan: (json['harga_satuan'] as num?)?.toInt() ?? 0,
      subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Hasil transaksi walk-in yang disimpan oleh server (`POST /api/v1/transaksi/walk-in`).
class WalkInTransaksiResult {
  const WalkInTransaksiResult({
    required this.id,
    required this.cabangId,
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
  final String jenisItem;
  final String jenisItemLabel;
  final int jumlahGalon;
  final int totalHarga;
  final String metodeBayar;
  final String metodeBayarLabel;
  final String status;
  final String statusLabel;
  final String tanggal;
  final List<WalkInItemResult> items;

  factory WalkInTransaksiResult.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final parsedItems = <WalkInItemResult>[];
    if (rawItems is List) {
      for (final entry in rawItems) {
        if (entry is Map<String, dynamic>) {
          parsedItems.add(WalkInItemResult.fromJson(entry));
        }
      }
    }

    return WalkInTransaksiResult(
      id: (json['id'] as num?)?.toInt() ?? 0,
      cabangId: (json['cabang_id'] as num?)?.toInt() ?? 0,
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
