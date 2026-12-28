import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../walkin/domain/katalog_produk.dart' show formatRupiah;
import '../domain/kasir_canvassing.dart';
import 'kasir_canvassing_controller.dart';

/// Halaman verifikasi pembayaran canvassing untuk Kasir Android (US-32).
///
/// Kartu satu kolom (DESIGN_SYSTEM.md): kurir, jumlah galon, setoran, metode bayar,
/// dan status (teks + badge), dengan tombol Terima dan Tolak untuk catatan yang menunggu.
class KasirCanvassingPage extends StatefulWidget {
  const KasirCanvassingPage({super.key, required this.controller});

  final KasirCanvassingController controller;

  @override
  State<KasirCanvassingPage> createState() => _KasirCanvassingPageState();
}

class _KasirCanvassingPageState extends State<KasirCanvassingPage> {
  @override
  void initState() {
    super.initState();
    if (!widget.controller.hasLoaded && !widget.controller.isLoading) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadCatatan();
        }
      });
    }
  }

  void _tampilkanPesan(String pesan, {bool isError = false}) {
    if (!mounted) {
      return;
    }
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(pesan),
          backgroundColor: isError ? AppColors.danger : AppColors.success,
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 3),
        ),
      );
  }

  Future<void> _bukaTerima(KasirCanvassingCatatan catatan) async {
    final catatanKasir = await showDialog<String>(
      context: context,
      builder: (_) => _TerimaDialog(catatan: catatan),
    );
    if (catatanKasir == null || !mounted) {
      return;
    }

    final hasil = await widget.controller.terima(
      catatan,
      catatanKasir: catatanKasir,
    );
    if (hasil.message != null) {
      _tampilkanPesan(hasil.message!, isError: !hasil.success);
    }
  }

  Future<void> _bukaTolak(KasirCanvassingCatatan catatan) async {
    final alasan = await showDialog<String>(
      context: context,
      builder: (_) => _TolakDialog(catatan: catatan),
    );
    if (alasan == null || !mounted) {
      return;
    }

    final hasil = await widget.controller.tolak(catatan, alasan: alasan);
    if (hasil.message != null) {
      _tampilkanPesan(hasil.message!, isError: !hasil.success);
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
          onRefresh: controller.loadCatatan,
          child: ListView(
            padding: const EdgeInsets.all(16),
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              _HeaderCard(
                jumlahMenunggu:
                    controller.jumlahTab(TabVerifikasiCanvassing.menunggu),
                menungguGalon: controller.menungguGalon,
                menungguSetoran: controller.menungguSetoran,
                onRefresh:
                    controller.isLoading ? null : controller.loadCatatan,
              ),
              const SizedBox(height: 12),
              _TabBar(controller: controller),
              const SizedBox(height: 16),
              if (controller.isLoading && controller.catatanList.isEmpty)
                const _InfoCard(
                  key: Key('kasir-canvassing-loading'),
                  icon: Icons.hourglass_empty,
                  title: 'Memuat catatan canvassing...',
                  showProgress: true,
                )
              else if (controller.errorMessage != null &&
                  controller.catatanList.isEmpty)
                _InfoCard(
                  key: const Key('kasir-canvassing-error'),
                  icon: Icons.error_outline,
                  title: 'Catatan belum bisa dimuat',
                  message: controller.errorMessage,
                  isError: true,
                  actionLabel: 'Coba lagi',
                  onAction: controller.loadCatatan,
                )
              else if (controller.catatanList.isEmpty)
                _InfoCard(
                  key: const Key('kasir-canvassing-empty'),
                  icon: Icons.inbox_outlined,
                  title: controller.tab == TabVerifikasiCanvassing.menunggu
                      ? 'Tidak ada setoran yang menunggu verifikasi'
                      : 'Belum ada catatan di tab ini',
                  message: controller.tab == TabVerifikasiCanvassing.menunggu
                      ? 'Catatan canvassing baru dari kurir akan muncul di sini.'
                      : null,
                )
              else ...[
                if (controller.errorMessage != null) ...[
                  _ErrorBanner(message: controller.errorMessage!),
                  const SizedBox(height: 12),
                ],
                for (final catatan in controller.catatanList) ...[
                  _CatatanCard(
                    catatan: catatan,
                    isUpdating: controller.isUpdating(catatan.id),
                    isAnyUpdating: controller.updatingId != null,
                    onTerima: () => _bukaTerima(catatan),
                    onTolak: () => _bukaTolak(catatan),
                  ),
                  const SizedBox(height: 12),
                ],
              ],
              const SizedBox(height: 16),
            ],
          ),
        );
      },
    );
  }
}

class _HeaderCard extends StatelessWidget {
  const _HeaderCard({
    required this.jumlahMenunggu,
    required this.menungguGalon,
    required this.menungguSetoran,
    required this.onRefresh,
  });

  final int jumlahMenunggu;
  final int menungguGalon;
  final int menungguSetoran;
  final VoidCallback? onRefresh;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'KASIR • VERIFIKASI PEMBAYARAN',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.8,
                        color: AppColors.primary,
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Setoran Canvassing Kurir',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                        color: AppColors.deep,
                      ),
                    ),
                    SizedBox(height: 4),
                    Text(
                      'Cocokkan uang tunai atau bukti QR dari kurir dengan catatan penjualannya.',
                      style: TextStyle(
                        fontSize: 13,
                        color: AppColors.muted,
                        height: 1.35,
                      ),
                    ),
                  ],
                ),
              ),
              IconButton(
                key: const Key('kasir-canvassing-refresh'),
                tooltip: 'Segarkan daftar',
                onPressed: onRefresh,
                icon: const Icon(Icons.refresh, color: AppColors.primary),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _Metric(label: 'Menunggu', nilai: '$jumlahMenunggu catatan'),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _Metric(label: 'Galon', nilai: '$menungguGalon galon'),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _Metric(
                  key: const Key('kasir-canvassing-setoran'),
                  label: 'Setoran',
                  nilai: formatRupiah(menungguSetoran),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({super.key, required this.label, required this.nilai});

  final String label;
  final String nilai;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: AppColors.surfaceLow,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 11, color: AppColors.muted),
          ),
          const SizedBox(height: 2),
          Text(
            nilai,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
        ],
      ),
    );
  }
}

class _TabBar extends StatelessWidget {
  const _TabBar({required this.controller});

  final KasirCanvassingController controller;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          for (final item in TabVerifikasiCanvassing.values) ...[
            ChoiceChip(
              key: Key('kasir-canvassing-tab-${item.apiValue}'),
              label: Text('${item.label} (${controller.jumlahTab(item)})'),
              selected: controller.tab == item,
              showCheckmark: false,
              labelStyle: TextStyle(
                fontWeight: FontWeight.w700,
                color: controller.tab == item ? AppColors.white : AppColors.ink,
              ),
              selectedColor: AppColors.primaryStrong,
              backgroundColor: AppColors.white,
              side: const BorderSide(color: AppColors.line),
              materialTapTargetSize: MaterialTapTargetSize.padded,
              onSelected: (_) => controller.pilihTab(item),
            ),
            const SizedBox(width: 8),
          ],
        ],
      ),
    );
  }
}

class _CatatanCard extends StatelessWidget {
  const _CatatanCard({
    required this.catatan,
    required this.isUpdating,
    required this.isAnyUpdating,
    required this.onTerima,
    required this.onTolak,
  });

  final KasirCanvassingCatatan catatan;
  final bool isUpdating;
  final bool isAnyUpdating;
  final VoidCallback onTerima;
  final VoidCallback onTolak;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: Key('kasir-canvassing-card-${catatan.id}'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  catatan.waktuRingkas.isNotEmpty
                      ? '#CV-${catatan.id} · ${catatan.waktuRingkas}'
                      : '#CV-${catatan.id}',
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: catatan.status.badgeBackground,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  catatan.displayStatusLabel,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: catatan.status.badgeForeground,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'Kurir: ${catatan.namaKurir}',
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            '${catatan.jumlahGalon} galon · ${formatRupiah(catatan.totalHarga)} · ${catatan.displayMetodeLabel}',
            style: const TextStyle(fontSize: 14, color: AppColors.ink),
          ),
          if (catatan.namaVerifikator != null) ...[
            const SizedBox(height: 6),
            Text(
              'Diverifikasi oleh ${catatan.namaVerifikator}',
              style: const TextStyle(fontSize: 12, color: AppColors.muted),
            ),
          ],
          if (catatan.catatanVerifikasi != null) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.surfaceLow,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Keterangan: ${catatan.catatanVerifikasi}',
                style: const TextStyle(fontSize: 13, color: AppColors.ink),
              ),
            ),
          ],
          if (catatan.menungguVerifikasi) ...[
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    key: Key('kasir-canvassing-tolak-${catatan.id}'),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(48),
                      foregroundColor: AppColors.danger,
                      side: const BorderSide(color: AppColors.danger),
                    ),
                    onPressed: isAnyUpdating ? null : onTolak,
                    icon: const Icon(Icons.close),
                    label: const Text('Tolak'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: FilledButton.icon(
                    key: Key('kasir-canvassing-terima-${catatan.id}'),
                    style: FilledButton.styleFrom(
                      minimumSize: const Size.fromHeight(48),
                      backgroundColor: AppColors.success,
                    ),
                    onPressed: isAnyUpdating ? null : onTerima,
                    icon: isUpdating
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppColors.white,
                            ),
                          )
                        : const Icon(Icons.check),
                    label: Text(isUpdating ? 'Menyimpan...' : 'Terima'),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _TerimaDialog extends StatefulWidget {
  const _TerimaDialog({required this.catatan});

  final KasirCanvassingCatatan catatan;

  @override
  State<_TerimaDialog> createState() => _TerimaDialogState();
}

class _TerimaDialogState extends State<_TerimaDialog> {
  final _catatanController = TextEditingController();

  @override
  void dispose() {
    _catatanController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final catatan = widget.catatan;

    return AlertDialog(
      backgroundColor: AppColors.white,
      title: const Text(
        'Pembayaran sesuai?',
        style: TextStyle(color: AppColors.deep, fontWeight: FontWeight.w700),
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '#CV-${catatan.id} dari ${catatan.namaKurir}: ${catatan.jumlahGalon} galon, '
            '${formatRupiah(catatan.totalHarga)} (${catatan.displayMetodeLabel}).',
            style: const TextStyle(color: AppColors.ink),
          ),
          const SizedBox(height: 12),
          TextField(
            key: const Key('kasir-terima-catatan'),
            controller: _catatanController,
            maxLength: KasirCanvassingController.alasanMaksimal,
            maxLines: 2,
            decoration: const InputDecoration(
              labelText: 'Catatan (opsional)',
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(
          key: const Key('kasir-terima-konfirmasi'),
          style: FilledButton.styleFrom(backgroundColor: AppColors.success),
          onPressed: () => Navigator.of(context).pop(_catatanController.text),
          child: const Text('Ya, sesuai'),
        ),
      ],
    );
  }
}

class _TolakDialog extends StatefulWidget {
  const _TolakDialog({required this.catatan});

  final KasirCanvassingCatatan catatan;

  @override
  State<_TolakDialog> createState() => _TolakDialogState();
}

class _TolakDialogState extends State<_TolakDialog> {
  final _alasanController = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _alasanController.dispose();
    super.dispose();
  }

  void _kirim() {
    final kesalahan =
        KasirCanvassingController.validasiAlasan(_alasanController.text);
    if (kesalahan != null) {
      setState(() => _error = kesalahan);
      return;
    }
    Navigator.of(context).pop(_alasanController.text.trim());
  }

  @override
  Widget build(BuildContext context) {
    final catatan = widget.catatan;

    return AlertDialog(
      backgroundColor: AppColors.white,
      title: const Text(
        'Pembayaran tidak sesuai',
        style: TextStyle(color: AppColors.deep, fontWeight: FontWeight.w700),
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Catatan #CV-${catatan.id} akan dikembalikan ke ${catatan.namaKurir} untuk diperbaiki.',
            style: const TextStyle(color: AppColors.ink),
          ),
          const SizedBox(height: 12),
          TextField(
            key: const Key('kasir-tolak-alasan'),
            controller: _alasanController,
            maxLength: KasirCanvassingController.alasanMaksimal,
            maxLines: 3,
            autofocus: true,
            onChanged: (_) {
              if (_error != null) {
                setState(() => _error = null);
              }
            },
            decoration: InputDecoration(
              labelText: 'Keterangan (wajib)',
              hintText: 'Contoh: nominal QR kurang Rp7.000',
              errorText: _error,
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(
          key: const Key('kasir-tolak-konfirmasi'),
          style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
          onPressed: _kirim,
          child: const Text('Tolak'),
        ),
      ],
    );
  }
}

class _InfoCard extends StatelessWidget {
  const _InfoCard({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.isError = false,
    this.showProgress = false,
    this.actionLabel,
    this.onAction,
  });

  final IconData icon;
  final String title;
  final String? message;
  final bool isError;
  final bool showProgress;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: isError ? AppColors.dangerSoft : AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: [
          if (showProgress)
            const CircularProgressIndicator(color: AppColors.primary)
          else
            Icon(
              icon,
              size: 32,
              color: isError ? AppColors.danger : AppColors.primary,
            ),
          const SizedBox(height: 12),
          Text(
            title,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: isError ? AppColors.danger : AppColors.deep,
            ),
          ),
          if (message != null) ...[
            const SizedBox(height: 6),
            Text(
              message!,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 13, color: AppColors.muted),
            ),
          ],
          if (actionLabel != null && onAction != null) ...[
            const SizedBox(height: 12),
            OutlinedButton(onPressed: onAction, child: Text(actionLabel!)),
          ],
        ],
      ),
    );
  }
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('kasir-canvassing-error-banner'),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.dangerSoft,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        message,
        style: const TextStyle(fontSize: 13, color: AppColors.danger),
      ),
    );
  }
}
