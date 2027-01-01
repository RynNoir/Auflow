import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/waktu_formatter.dart';

/// Tab pemisah daftar tugas pengantaran kurir (sejajar dengan halaman web `kurir.tugas`).
enum TabTugasKurir {
  aktif('aktif', 'Tugas Aktif'),
  riwayat('riwayat', 'Riwayat');

  const TabTugasKurir(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static TabTugasKurir fromApi(String? value) {
    return value == 'riwayat' ? TabTugasKurir.riwayat : TabTugasKurir.aktif;
  }
}

/// Status pesanan COD (PRD §6, DESIGN_SYSTEM.md "Nada badge status").
enum StatusTugasCod {
  diproses('diproses', 'Diproses'),
  dijemput('dijemput', 'Dijemput'),
  diantar('diantar', 'Diantar'),
  selesai('selesai', 'Selesai'),
  dibatalkan('dibatalkan', 'Dibatalkan'),
  lainnya('', 'Tidak dikenal');

  const StatusTugasCod(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static StatusTugasCod fromApi(String? value) {
    return switch (value) {
      'diproses' => StatusTugasCod.diproses,
      'dijemput' => StatusTugasCod.dijemput,
      'diantar' => StatusTugasCod.diantar,
      'selesai' => StatusTugasCod.selesai,
      'dibatalkan' => StatusTugasCod.dibatalkan,
      _ => StatusTugasCod.lainnya,
    };
  }

  /// Langkah status COD berikutnya yang sah, sejajar dengan `StatusTransaksi::statusBerikutnyaCod()`.
  StatusTugasCod? get statusBerikutnya => switch (this) {
        StatusTugasCod.diproses => StatusTugasCod.dijemput,
        StatusTugasCod.dijemput => StatusTugasCod.diantar,
        StatusTugasCod.diantar => StatusTugasCod.selesai,
        _ => null,
      };

  Color get badgeBackground => switch (this) {
        StatusTugasCod.diproses || StatusTugasCod.dijemput => AppColors.infoSoft,
        StatusTugasCod.diantar => AppColors.primarySoft,
        StatusTugasCod.selesai => AppColors.successSoft,
        StatusTugasCod.dibatalkan => AppColors.dangerSoft,
        StatusTugasCod.lainnya => AppColors.surfaceLow,
      };

  Color get badgeForeground => switch (this) {
        StatusTugasCod.diproses || StatusTugasCod.dijemput => AppColors.info,
        StatusTugasCod.diantar => AppColors.primary,
        StatusTugasCod.selesai => AppColors.success,
        StatusTugasCod.dibatalkan => AppColors.danger,
        StatusTugasCod.lainnya => AppColors.muted,
      };
}

/// Satu baris rincian produk dalam pesanan COD (`DETAIL_TRANSAKSI`).
class KurirTugasItem {
  const KurirTugasItem({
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

  factory KurirTugasItem.fromJson(Map<String, dynamic> json) {
    return KurirTugasItem(
      produk: (json['produk'] as String?) ?? '',
      nama: (json['nama'] as String?) ?? '',
      jumlah: (json['jumlah'] as num?)?.toInt() ?? 0,
      hargaSatuan: (json['harga_satuan'] as num?)?.toInt() ?? 0,
      subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
    );
  }

  /// Parse list JSON `items` dari endpoint transaksi COD menjadi list [KurirTugasItem].
  static List<KurirTugasItem> parseList(Object? rawItems) {
    final parsed = <KurirTugasItem>[];
    if (rawItems is List) {
      for (final entry in rawItems) {
        if (entry is Map<String, dynamic>) {
          parsed.add(KurirTugasItem.fromJson(entry));
        }
      }
    }
    return parsed;
  }
}

/// Satu tugas pengantaran COD milik kurir dari `GET /api/v1/kurir/tugas`.
class KurirTugas {
  const KurirTugas({
    required this.id,
    required this.cabangId,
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
    required this.createdAt,
    required this.items,
    this.lokasiAntar,
  });

  final int id;
  final int cabangId;
  final String namaPemesan;
  final String noHpPemesan;
  final String alamatAntar;
  final String jenisItem;
  final String jenisItemLabel;
  final int jumlahGalon;
  final int totalHarga;
  final String metodeBayar;
  final String metodeBayarLabel;
  final StatusTugasCod status;
  final String statusLabel;
  final String tanggal;
  final String? createdAt;
  final List<KurirTugasItem> items;

  /// Tautan Google Maps opsional dari pelanggan atau kasir.
  final String? lokasiAntar;

  String get displayStatusLabel =>
      statusLabel.trim().isNotEmpty ? statusLabel : status.label;

  String get displayMetodeLabel {
    if (metodeBayarLabel.trim().isNotEmpty) {
      return metodeBayarLabel;
    }
    return metodeBayar == 'qr' ? 'QRIS' : 'Tunai';
  }

  /// Ekstrak jam `HH:mm` dari ISO-8601 `created_at` bila tersedia.
  String? get jamSingkat => ekstrakJamSingkat(createdAt);

  /// Gabungan tanggal dan jam singkat (`yyyy-MM-dd · HH:mm`).
  String get waktuRingkas => formatTanggalJam(tanggal, createdAt);

  factory KurirTugas.fromJson(Map<String, dynamic> json) {
    final parsedItems = KurirTugasItem.parseList(json['items']);
    final statusCode = json['status'] as String?;

    return KurirTugas(
      id: (json['id'] as num?)?.toInt() ?? 0,
      cabangId: (json['cabang_id'] as num?)?.toInt() ?? 0,
      namaPemesan: (json['nama_pemesan'] as String?) ?? '-',
      noHpPemesan: (json['no_hp_pemesan'] as String?) ?? '',
      alamatAntar: (json['alamat_antar'] as String?) ?? '-',
      lokasiAntar: teksLokasiAtauNull(json['lokasi_antar']),
      jenisItem: (json['jenis_item'] as String?) ?? '',
      jenisItemLabel: (json['jenis_item_label'] as String?) ?? '',
      jumlahGalon: (json['jumlah_galon'] as num?)?.toInt() ?? 0,
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      metodeBayar: (json['metode_bayar'] as String?) ?? 'tunai',
      metodeBayarLabel: (json['metode_bayar_label'] as String?) ?? '',
      status: StatusTugasCod.fromApi(statusCode),
      statusLabel: (json['status_label'] as String?) ?? '',
      tanggal: (json['tanggal'] as String?) ?? '',
      createdAt: json['created_at'] as String?,
      items: parsedItems,
    );
  }
}

/// Respons daftar tugas kurir beserta metadata jumlah tugas aktif dan URL QR cabang.
class KurirTugasDaftarResult {
  const KurirTugasDaftarResult({
    required this.tab,
    required this.jumlahAktif,
    required this.tugasList,
    this.qrUrl,
  });

  final TabTugasKurir tab;
  final int jumlahAktif;
  final List<KurirTugas> tugasList;
  final String? qrUrl;
}

/// Tautan lokasi dari API; kosong atau bukan teks dianggap tidak ada.
String? teksLokasiAtauNull(Object? nilai) {
  if (nilai is! String) {
    return null;
  }
  final teks = nilai.trim();
  return teks.isEmpty ? null : teks;
}
