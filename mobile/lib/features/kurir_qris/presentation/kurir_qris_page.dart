import 'dart:typed_data';

import 'package:flutter/material.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';

/// Pengambil bytes gambar QRIS cabang (`GET /api/v1/cabang/qr`); `null` bila belum diunggah.
typedef PengambilQrCabang = Future<Uint8List?> Function();

enum _StatusQris { memuat, tampil, kosong, gagal }

/// Menu QRIS kurir: hanya menampilkan kode QR cabang agar mudah ditunjukkan
/// kepada pelanggan. QR di alur selesai tugas dan canvassing tetap ada.
class KurirQrisPage extends StatefulWidget {
  const KurirQrisPage({
    super.key,
    required this.namaCabang,
    required this.ambilQr,
    required this.onSessionExpired,
  });

  final String namaCabang;
  final PengambilQrCabang ambilQr;
  final Future<void> Function([String? notice]) onSessionExpired;

  @override
  State<KurirQrisPage> createState() => _KurirQrisPageState();
}

class _KurirQrisPageState extends State<KurirQrisPage> {
  _StatusQris _status = _StatusQris.memuat;
  Uint8List? _qrBytes;
  String? _pesanGagal;

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    setState(() {
      _status = _StatusQris.memuat;
      _pesanGagal = null;
    });

    try {
      final bytes = await widget.ambilQr();
      if (!mounted) {
        return;
      }
      setState(() {
        _qrBytes = bytes;
        _status = bytes == null ? _StatusQris.kosong : _StatusQris.tampil;
      });
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await widget.onSessionExpired(e.message);
        return;
      }
      if (!mounted) {
        return;
      }
      setState(() {
        if (e.statusCode == 404) {
          _status = _StatusQris.kosong;
        } else {
          _status = _StatusQris.gagal;
          _pesanGagal = e.statusCode == null
              ? 'Koneksi terputus. Periksa internet lalu coba lagi.'
              : e.message;
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: _muat,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const _HeaderQris(),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppColors.line),
              ),
              child: Column(
                children: [
                  Text(
                    widget.namaCabang,
                    key: const Key('qris-nama-cabang'),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.deep,
                    ),
                  ),
                  const SizedBox(height: 16),
                  _isiQris(),
                ],
              ),
            ),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              key: const Key('qris-muat-ulang'),
              onPressed: _status == _StatusQris.memuat ? null : _muat,
              icon: const Icon(Icons.refresh),
              label: const Text('Muat ulang'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _isiQris() {
    switch (_status) {
      case _StatusQris.memuat:
        return const Padding(
          key: Key('qris-memuat'),
          padding: EdgeInsets.symmetric(vertical: 48),
          child: CircularProgressIndicator(color: AppColors.primary),
        );
      case _StatusQris.tampil:
        return Column(
          children: [
            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 320),
              child: Image.memory(
                _qrBytes!,
                key: const Key('qris-gambar'),
                fit: BoxFit.contain,
                errorBuilder: (_, _, _) => const _PesanQris(
                  ikon: Icons.broken_image_outlined,
                  teks: 'Gambar QR cabang belum dapat dimuat. Coba muat ulang.',
                ),
              ),
            ),
            const SizedBox(height: 12),
            const Text(
              'Tunjukkan kode ini kepada pelanggan, lalu periksa bukti pembayaran di ponselnya.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 13, color: AppColors.muted, height: 1.4),
            ),
          ],
        );
      case _StatusQris.kosong:
        return const _PesanQris(
          key: Key('qris-kosong'),
          ikon: Icons.qr_code_2,
          teks: 'Gambar QR cabang belum tersedia. Hubungi Super Admin.',
        );
      case _StatusQris.gagal:
        return _PesanQris(
          key: const Key('qris-gagal'),
          ikon: Icons.wifi_off_outlined,
          teks: _pesanGagal ?? 'QR cabang gagal dimuat. Coba lagi.',
          warna: AppColors.danger,
        );
    }
  }
}

class _HeaderQris extends StatelessWidget {
  const _HeaderQris();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: const Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'KURIR • PEMBAYARAN QR',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.8,
              color: AppColors.primary,
            ),
          ),
          SizedBox(height: 4),
          Text(
            'QRIS Cabang',
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.w800,
              color: AppColors.deep,
            ),
          ),
        ],
      ),
    );
  }
}

class _PesanQris extends StatelessWidget {
  const _PesanQris({
    super.key,
    required this.ikon,
    required this.teks,
    this.warna = AppColors.muted,
  });

  final IconData ikon;
  final String teks;
  final Color warna;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 24),
      child: Column(
        children: [
          Icon(ikon, size: 48, color: warna),
          const SizedBox(height: 8),
          Text(
            teks,
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: warna, height: 1.4),
          ),
        ],
      ),
    );
  }
}
