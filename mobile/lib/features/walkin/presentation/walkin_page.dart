import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../domain/katalog_produk.dart';
import '../domain/walkin_transaksi.dart';
import 'walkin_controller.dart';

/// Halaman input transaksi walk-in & galon baru untuk Kasir Android (US-24).
///
/// Mengikuti gaya Aqua Professional (docs/DESIGN_SYSTEM.md) dan pola layar
/// `06-admin-transaksi-kasir.jpg` tanpa data pelanggan, kas laci, diskon, atau cetak struk.
class WalkInPage extends StatefulWidget {
  const WalkInPage({
    super.key,
    required this.controller,
  });

  final WalkInController controller;

  @override
  State<WalkInPage> createState() => _WalkInPageState();
}

class _WalkInPageState extends State<WalkInPage> {
  @override
  void initState() {
    super.initState();
    if (!widget.controller.katalogLoaded && !widget.controller.isLoadingKatalog) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadKatalog();
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final controller = widget.controller;

        return RefreshIndicator(
          color: AppColors.primary,
          onRefresh: controller.loadKatalog,
          child: ListView(
            padding: const EdgeInsets.all(16),
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              _HeaderCard(controller: controller),
              const SizedBox(height: 16),
              if (controller.transaksiTerakhir != null) ...[
                _KonfirmasiCard(
                  transaksi: controller.transaksiTerakhir!,
                  onDismiss: controller.tutupKonfirmasi,
                ),
                const SizedBox(height: 16),
              ],
              if (controller.isLoadingKatalog && controller.katalog.isEmpty)
                const _LoadingCard()
              else if (controller.katalogError != null &&
                  controller.katalog.isEmpty)
                _ErrorKatalogCard(
                  message: controller.katalogError!,
                  onRetry: controller.loadKatalog,
                )
              else if (controller.katalog.isEmpty)
                _EmptyKatalogCard(onRetry: controller.loadKatalog)
              else ...[
                if (controller.katalogError != null) ...[
                  _InlineErrorBanner(
                    key: const Key('walkin-katalog-error-banner'),
                    message: controller.katalogError!,
                    isWarning: false,
                  ),
                  const SizedBox(height: 12),
                ],
                const _SectionLabel(text: 'PILIH PRODUK & JUMLAH GALON'),
                const SizedBox(height: 8),
                for (final produk in controller.katalog) ...[
                  _ProdukCard(
                    produk: produk,
                    jumlah: controller.jumlahProduk(produk.produk),
                    enabled: !controller.isSubmitting,
                    onChanged: (delta) =>
                        controller.ubahJumlah(produk.produk, delta),
                  ),
                  const SizedBox(height: 10),
                ],
                const SizedBox(height: 6),
                _RingkasanCard(controller: controller),
                const SizedBox(height: 16),
                if (controller.submitError != null) ...[
                  _InlineErrorBanner(
                    key: Key(
                      controller.isAmbiguousNetworkError
                          ? 'walkin-network-warning-banner'
                          : 'walkin-submit-error-banner',
                    ),
                    message: controller.submitError!,
                    isWarning: controller.isAmbiguousNetworkError,
                  ),
                  const SizedBox(height: 12),
                ],
                _MetodePembayaranCard(
                  selected: controller.metodeBayar,
                  enabled: !controller.isSubmitting,
                  onSelect: controller.pilihMetode,
                ),
                const SizedBox(height: 16),
                FilledButton(
                  key: const Key('walkin-submit-button'),
                  onPressed: controller.isSubmitting
                      ? null
                      : () => controller.simpan(),
                  style: FilledButton.styleFrom(
                    minimumSize: const Size(double.infinity, 52),
                  ),
                  child: controller.isSubmitting
                      ? const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.2,
                                color: AppColors.white,
                              ),
                            ),
                            SizedBox(width: 10),
                            Text('Menyimpan…'),
                          ],
                        )
                      : Text(
                          controller.totalGalon > 0
                              ? 'Simpan Transaksi (${formatRupiah(controller.estimasiTotalHarga)})'
                              : 'Simpan Transaksi',
                        ),
                ),
                const SizedBox(height: 24),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _HeaderCard extends StatelessWidget {
  const _HeaderCard({required this.controller});

  final WalkInController controller;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppColors.primarySoft,
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.point_of_sale_outlined,
              color: AppColors.primary,
              size: 22,
            ),
          ),
          const SizedBox(width: 12),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'KASIR • KANAL WALK-IN',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AppColors.primary,
                  ),
                ),
                SizedBox(height: 2),
                Text(
                  'Transaksi Walk-in & Galon Baru',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Tanpa data pelanggan. Total harga dihitung otomatis oleh server.',
                  style: TextStyle(
                    fontSize: 13,
                    color: AppColors.muted,
                    height: 1.35,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SectionLabel extends StatelessWidget {
  const _SectionLabel({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: const TextStyle(
        fontSize: 11,
        fontWeight: FontWeight.w700,
        letterSpacing: 0.8,
        color: AppColors.muted,
      ),
    );
  }
}

class _ProdukCard extends StatelessWidget {
  const _ProdukCard({
    required this.produk,
    required this.jumlah,
    required this.enabled,
    required this.onChanged,
  });

  final KatalogProduk produk;
  final int jumlah;
  final bool enabled;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final isSelected = jumlah > 0;

    return Container(
      key: Key('produk-card-${produk.produk}'),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isSelected ? AppColors.brand : AppColors.line,
          width: isSelected ? 1.4 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      produk.nama,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: AppColors.ink,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${formatRupiah(produk.hargaWalkIn)} / galon',
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: produk.isIsiUlang
                      ? AppColors.primarySoft
                      : AppColors.surfaceLow,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  produk.isIsiUlang ? 'Isi Ulang' : 'Galon Baru',
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              _StepperButton(
                key: Key('kurang-${produk.produk}'),
                icon: Icons.remove,
                tooltip: 'Kurangi ${produk.nama}',
                onPressed: enabled && jumlah > 0 ? () => onChanged(-1) : null,
              ),
              SizedBox(
                width: 48,
                child: Text(
                  '$jumlah',
                  key: Key('jumlah-${produk.produk}'),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              _StepperButton(
                key: Key('tambah-${produk.produk}'),
                icon: Icons.add,
                tooltip: 'Tambah ${produk.nama}',
                onPressed: enabled ? () => onChanged(1) : null,
              ),
              const Spacer(),
              _QuickAddChip(
                key: Key('pintasan-1-${produk.produk}'),
                label: '+1',
                onTap: enabled ? () => onChanged(1) : null,
              ),
              const SizedBox(width: 6),
              _QuickAddChip(
                key: Key('pintasan-5-${produk.produk}'),
                label: '+5',
                onTap: enabled ? () => onChanged(5) : null,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StepperButton extends StatelessWidget {
  const _StepperButton({
    super.key,
    required this.icon,
    required this.tooltip,
    this.onPressed,
  });

  final IconData icon;
  final String tooltip;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 44,
      height: 44,
      child: OutlinedButton(
        onPressed: onPressed,
        style: OutlinedButton.styleFrom(
          padding: EdgeInsets.zero,
          foregroundColor: AppColors.deep,
          side: BorderSide(
            color: onPressed != null ? AppColors.outline : AppColors.line,
          ),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        ),
        child: Tooltip(
          message: tooltip,
          child: Icon(icon, size: 18),
        ),
      ),
    );
  }
}

class _QuickAddChip extends StatelessWidget {
  const _QuickAddChip({
    super.key,
    required this.label,
    this.onTap,
  });

  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.primarySoft,
      borderRadius: BorderRadius.circular(8),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: onTap,
        child: Container(
          constraints: const BoxConstraints(minWidth: 44, minHeight: 40),
          alignment: Alignment.center,
          padding: const EdgeInsets.symmetric(horizontal: 10),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: onTap != null ? AppColors.deep : AppColors.muted,
            ),
          ),
        ),
      ),
    );
  }
}

class _RingkasanCard extends StatelessWidget {
  const _RingkasanCard({required this.controller});

  final WalkInController controller;

  @override
  Widget build(BuildContext context) {
    final rincian = controller.rincianTerpilih;

    return Container(
      key: const Key('walkin-ringkasan-card'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surfaceLow,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Ringkasan Transaksi',
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              Text(
                '${controller.totalGalon} / ${WalkInController.maxTotalGalon} galon',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (rincian.isEmpty)
            const Text(
              'Belum ada produk dipilih. Tambahkan minimal 1 galon.',
              style: TextStyle(fontSize: 13, color: AppColors.muted),
            )
          else ...[
            for (final baris in rincian)
              Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${baris.produk.nama} × ${baris.jumlah}',
                        style: const TextStyle(
                          fontSize: 13,
                          color: AppColors.ink,
                        ),
                      ),
                    ),
                    Text(
                      formatRupiah(baris.subtotal),
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.ink,
                      ),
                    ),
                  ],
                ),
              ),
          ],
          const Divider(height: 18, color: AppColors.line),
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Total Estimasi',
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              Text(
                formatRupiah(controller.estimasiTotalHarga),
                key: const Key('walkin-estimasi-total'),
                style: const TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _MetodePembayaranCard extends StatelessWidget {
  const _MetodePembayaranCard({
    required this.selected,
    required this.enabled,
    required this.onSelect,
  });

  final MetodePembayaranWalkIn selected;
  final bool enabled;
  final ValueChanged<MetodePembayaranWalkIn> onSelect;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const _SectionLabel(text: 'METODE PEMBAYARAN'),
        const SizedBox(height: 8),
        Row(
          children: [
            Expanded(
              child: _MetodeButton(
                key: const Key('metode-tunai'),
                label: 'Tunai',
                icon: Icons.payments_outlined,
                selected: selected == MetodePembayaranWalkIn.tunai,
                enabled: enabled,
                onTap: () => onSelect(MetodePembayaranWalkIn.tunai),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _MetodeButton(
                key: const Key('metode-qr'),
                label: 'QR Statis',
                icon: Icons.qr_code_2_rounded,
                selected: selected == MetodePembayaranWalkIn.qr,
                enabled: enabled,
                onTap: () => onSelect(MetodePembayaranWalkIn.qr),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _MetodeButton extends StatelessWidget {
  const _MetodeButton({
    super.key,
    required this.label,
    required this.icon,
    required this.selected,
    required this.enabled,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final bool selected;
  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppColors.primary : AppColors.primarySoft,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: enabled ? onTap : null,
        child: Container(
          constraints: const BoxConstraints(minHeight: 52),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 20,
                color: selected ? AppColors.white : AppColors.deep,
              ),
              const SizedBox(width: 8),
              Text(
                label,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: selected ? AppColors.white : AppColors.deep,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _KonfirmasiCard extends StatelessWidget {
  const _KonfirmasiCard({
    required this.transaksi,
    required this.onDismiss,
  });

  final WalkInTransaksiResult transaksi;
  final VoidCallback onDismiss;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('walkin-konfirmasi-card'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.successSoft,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.success.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.check_circle_outline,
                color: AppColors.success,
                size: 22,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Transaksi #WI-${transaksi.id} Tersimpan',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppColors.success,
                  ),
                ),
              ),
              IconButton(
                key: const Key('walkin-tutup-konfirmasi'),
                tooltip: 'Tutup konfirmasi',
                icon: const Icon(Icons.close, size: 18, color: AppColors.success),
                onPressed: onDismiss,
              ),
            ],
          ),
          const SizedBox(height: 6),
          for (final item in transaksi.items)
            Text(
              '• ${item.nama} × ${item.jumlah} (${formatRupiah(item.subtotal)})',
              style: const TextStyle(fontSize: 13, color: AppColors.ink),
            ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${transaksi.metodeBayarLabel} • ${transaksi.statusLabel}',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppColors.deep,
                ),
              ),
              Text(
                formatRupiah(transaksi.totalHarga),
                key: const Key('walkin-konfirmasi-total'),
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: AppColors.success,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _LoadingCard extends StatelessWidget {
  const _LoadingCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('walkin-loading-card'),
      padding: const EdgeInsets.all(28),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: const Column(
        children: [
          CircularProgressIndicator(color: AppColors.primary),
          SizedBox(height: 12),
          Text(
            'Memuat katalog produk dari server…',
            style: TextStyle(fontSize: 13, color: AppColors.muted),
          ),
        ],
      ),
    );
  }
}

class _ErrorKatalogCard extends StatelessWidget {
  const _ErrorKatalogCard({
    required this.message,
    required this.onRetry,
  });

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('walkin-katalog-error-card'),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.dangerSoft,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.danger.withValues(alpha: 0.3)),
      ),
      child: Column(
        children: [
          const Icon(Icons.error_outline, color: AppColors.danger, size: 32),
          const SizedBox(height: 8),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppColors.danger,
            ),
          ),
          const SizedBox(height: 12),
          FilledButton.icon(
            key: const Key('walkin-retry-katalog'),
            onPressed: onRetry,
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Muat Ulang Katalog'),
          ),
        ],
      ),
    );
  }
}

class _EmptyKatalogCard extends StatelessWidget {
  const _EmptyKatalogCard({required this.onRetry});

  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('walkin-katalog-empty-card'),
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: [
          const Icon(Icons.inventory_2_outlined, color: AppColors.muted, size: 36),
          const SizedBox(height: 8),
          const Text(
            'Katalog produk belum tersedia.',
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.deep,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Tarik ke bawah atau tekan tombol di bawah untuk memuat ulang.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: AppColors.muted),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Muat Ulang'),
          ),
        ],
      ),
    );
  }
}

class _InlineErrorBanner extends StatelessWidget {
  const _InlineErrorBanner({
    super.key,
    required this.message,
    required this.isWarning,
  });

  final String message;
  final bool isWarning;

  @override
  Widget build(BuildContext context) {
    final bg = isWarning ? AppColors.warningSoft : AppColors.dangerSoft;
    final fg = isWarning ? AppColors.warning : AppColors.danger;
    final icon = isWarning ? Icons.wifi_off_rounded : Icons.error_outline;

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: fg.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: fg, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: fg,
                height: 1.35,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
