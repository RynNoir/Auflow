import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../theme/app_colors.dart';

/// Pembuka tautan yang bisa diganti di tes widget.
typedef PembukaTautan = Future<bool> Function(Uri uri);

/// Tombol membuka tautan lokasi antar pesanan COD di aplikasi Google Maps.
///
/// Domain tautan sudah divalidasi backend saat pesanan disimpan; di sini hanya
/// tautan `https` yang dibuka.
class TombolBukaPeta extends StatelessWidget {
  const TombolBukaPeta({super.key, required this.url, this.pembuka});

  final String url;
  final PembukaTautan? pembuka;

  static Future<bool> _bukaDiAplikasiLain(Uri uri) =>
      launchUrl(uri, mode: LaunchMode.externalApplication);

  Future<void> _buka(BuildContext context) async {
    final messenger = ScaffoldMessenger.maybeOf(context);
    final uri = Uri.tryParse(url.trim());
    var berhasil = false;

    if (uri != null && uri.scheme == 'https') {
      try {
        berhasil = await (pembuka ?? _bukaDiAplikasiLain)(uri);
      } catch (_) {
        berhasil = false;
      }
    }

    if (!berhasil) {
      messenger?.showSnackBar(
        const SnackBar(content: Text('Tautan lokasi tidak dapat dibuka.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return OutlinedButton.icon(
      onPressed: () => _buka(context),
      style: OutlinedButton.styleFrom(
        foregroundColor: AppColors.primary,
        side: const BorderSide(color: AppColors.primary),
        minimumSize: const Size(0, 40),
        padding: const EdgeInsets.symmetric(horizontal: 12),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
      icon: const Icon(Icons.map_outlined, size: 18),
      label: const Text(
        'Buka di Google Maps',
        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
      ),
    );
  }
}
