import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/utils/waktu_formatter.dart';

/// Metode pembayaran canvassing (PRD §6): tunai atau QR statis.
enum MetodePembayaranCanvassing {
  tunai('tunai', 'Tunai'),
  qr('qr', 'QR statis');

  const MetodePembayaranCanvassing(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static MetodePembayaranCanvassing fromApi(String? value) {
    return value == 'qr'
        ? MetodePembayaranCanvassing.qr
        : MetodePembayaranCanvassing.tunai;
  }
}

/// Status verifikasi pembayaran canvassing (PRD §6, DESIGN_SYSTEM.md).
enum StatusCanvassing {
  menungguVerifikasi('menunggu_verifikasi', 'Menunggu verifikasi pembayaran'),
  tervalidasi('tervalidasi', 'Pembayaran sesuai'),
  ditolak('ditolak', 'Pembayaran tidak sesuai'),
  lainnya('', 'Tidak dikenal');

  const StatusCanvassing(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static StatusCanvassing fromApi(String? value) {
    return switch (value) {
      'menunggu_verifikasi' => StatusCanvassing.menungguVerifikasi,
      'tervalidasi' => StatusCanvassing.tervalidasi,
      'ditolak' => StatusCanvassing.ditolak,
      _ => StatusCanvassing.lainnya,
    };
  }

  Color get badgeBackground => switch (this) {
        StatusCanvassing.tervalidasi => AppColors.successSoft,
        StatusCanvassing.ditolak => AppColors.dangerSoft,
        StatusCanvassing.menungguVerifikasi => AppColors.warningSoft,
        StatusCanvassing.lainnya => AppColors.surfaceLow,
      };

  Color get badgeForeground => switch (this) {
        StatusCanvassing.tervalidasi => AppColors.success,
        StatusCanvassing.ditolak => AppColors.danger,
        StatusCanvassing.menungguVerifikasi => AppColors.warning,
        StatusCanvassing.lainnya => AppColors.muted,
      };
}

/// Satu catatan penjualan canvassing milik kurir dari `GET /api/v1/kurir/canvassing`.
class KurirCanvassingCatatan {
  const KurirCanvassingCatatan({
    required this.id,
    required this.cabangId,
    required this.jumlahGalon,
    required this.totalHarga,
    required this.metodeBayar,
    required this.metodeBayarLabel,
    required this.status,
    required this.statusLabel,
    required this.tanggal,
    this.alasanTolak,
    this.createdAt,
  });

  final int id;
  final int cabangId;
  final int jumlahGalon;
  final int totalHarga;
  final MetodePembayaranCanvassing metodeBayar;
  final String metodeBayarLabel;
  final StatusCanvassing status;
  final String statusLabel;
  final String tanggal;
  final String? alasanTolak;
  final String? createdAt;

  bool get bisaDiperbaiki => status == StatusCanvassing.ditolak;

  String get displayStatusLabel =>
      statusLabel.trim().isNotEmpty ? statusLabel : status.label;

  String get displayMetodeLabel => metodeBayarLabel.trim().isNotEmpty
      ? metodeBayarLabel
      : metodeBayar.label;

  String get waktuRingkas => formatTanggalJam(tanggal, createdAt);

  factory KurirCanvassingCatatan.fromJson(Map<String, dynamic> json) {
    final rawAlasan = json['alasan_tolak'];
    final alasanTolak =
        rawAlasan is String && rawAlasan.trim().isNotEmpty ? rawAlasan.trim() : null;

    return KurirCanvassingCatatan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      cabangId: (json['cabang_id'] as num?)?.toInt() ?? 0,
      jumlahGalon: (json['jumlah_galon'] as num?)?.toInt() ?? 0,
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      metodeBayar: MetodePembayaranCanvassing.fromApi(
        json['metode_bayar'] as String?,
      ),
      metodeBayarLabel: (json['metode_bayar_label'] as String?) ?? '',
      status: StatusCanvassing.fromApi(json['status'] as String?),
      statusLabel: (json['status_label'] as String?) ?? '',
      tanggal: (json['tanggal'] as String?) ?? '',
      alasanTolak: alasanTolak,
      createdAt: json['created_at'] as String?,
    );
  }
}

/// Respons daftar catatan canvassing kurir beserta metadata QR cabang & tarif.
class KurirCanvassingDaftarResult {
  const KurirCanvassingDaftarResult({
    required this.catatanList,
    required this.jumlahDitolak,
    required this.hargaSatuan,
    this.qrUrl,
  });

  final List<KurirCanvassingCatatan> catatanList;
  final int jumlahDitolak;
  final int hargaSatuan;
  final String? qrUrl;
}
