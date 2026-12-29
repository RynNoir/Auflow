import 'package:flutter/material.dart';

import '../../features/kurir_tugas/domain/kurir_tugas.dart';
import '../../features/walkin/domain/katalog_produk.dart';
import '../theme/app_colors.dart';

/// Kotak rincian item produk (`DETAIL_TRANSAKSI`) untuk kartu pesanan COD.
class RincianItemBox extends StatelessWidget {
  const RincianItemBox({
    super.key,
    required this.items,
  });

  final List<KurirTugasItem> items;

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) {
      return const SizedBox.shrink();
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (var i = 0; i < items.length; i++) ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    '${items[i].nama} × ${items[i].jumlah}',
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppColors.ink,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  formatRupiah(items[i].subtotal),
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: AppColors.muted,
                  ),
                ),
              ],
            ),
            if (i < items.length - 1) const SizedBox(height: 4),
          ],
        ],
      ),
    );
  }
}
