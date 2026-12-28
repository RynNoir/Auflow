import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/theme/app_colors.dart';
import '../../walkin/domain/katalog_produk.dart';
import '../domain/kurir_canvassing.dart';
import 'kurir_canvassing_controller.dart';

/// Halaman catat & perbaiki penjualan canvassing untuk Kurir Android (US-28).
///
/// Tanpa data pelanggan (PRD §6, §7.F). Menampilkan QR cabang bila metode QR
/// dipilih, serta daftar catatan milik kurir dengan alasan penolakan & tombol
/// perbaikan bagi catatan berstatus `ditolak` (Pembayaran tidak sesuai).
class KurirCanvassingPage extends StatefulWidget {
  const KurirCanvassingPage({
    super.key,
    required this.controller,
  });

  final KurirCanvassingController controller;

  @override
  State<KurirCanvassingPage> createState() => _KurirCanvassingPageState();
}

class _KurirCanvassingPageState extends State<KurirCanvassingPage> {
  final TextEditingController _jumlahController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _jumlahController.text = '${widget.controller.jumlahGalon}';
    widget.controller.addListener(_syncJumlahText);

    if (!widget.controller.hasLoaded && !widget.controller.isLoading) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadCatatan();
        }
      });
    }
  }

  @override
  void didUpdateWidget(covariant KurirCanvassingPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      oldWidget.controller.removeListener(_syncJumlahText);
      widget.controller.addListener(_syncJumlahText);
      _jumlahController.text = '${widget.controller.jumlahGalon}';
    }
  }

  @override
  void dispose() {
    widget.controller.removeListener(_syncJumlahText);
    _jumlahController.dispose();
    super.dispose();
  }

  void _syncJumlahText() {
    final desired = '${widget.controller.jumlahGalon}';
    if (_jumlahController.text != desired) {
      _jumlahController.value = TextEditingValue(
        text: desired,
        selection: TextSelection.collapsed(offset: desired.length),
      );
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

  Future<void> _simpanCatatan() async {
    FocusScope.of(context).unfocus();
    final hasil = await widget.controller.simpanCatatan();
    if (hasil.success && hasil.message != null) {
      _tampilkanPesan(hasil.message!);
    }
  }

  Future<void> _bukaDialogPerbaiki(KurirCanvassingCatatan catatan) async {
    final hasilDialog = await showDialog<_PerbaikanInput>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => _PerbaikiCanvassingDialog(
        catatan: catatan,
        hargaSatuan: widget.controller.hargaSatuan,
        qrUrl: widget.controller.qrUrl,
        qrBytes: widget.controller.qrBytes,
      ),
    );

    if (hasilDialog == null || !mounted) {
      return;
    }

    final hasil = await widget.controller.perbaikiCatatan(
      catatan: catatan,
      jumlahGalon: hasilDialog.jumlahGalon,
      metodeBayar: hasilDialog.metodeBayar,
    );

    if (hasil.success && hasil.message != null) {
      _tampilkanPesan(hasil.message!);
    } else if (!hasil.success && hasil.message != null) {
      _tampilkanPesan(hasil.message!, isError: true);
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
                jumlahDitolak: controller.jumlahDitolak,
                onRefresh: controller.isLoading ? null : controller.loadCatatan,
              ),
              const SizedBox(height: 16),
              _FormCatatCard(
                controller: controller,
                jumlahController: _jumlahController,
                onSubmit: _simpanCatatan,
              ),
              const SizedBox(height: 16),
              _DaftarCatatanSection(
                controller: controller,
                onPerbaiki: _bukaDialogPerbaiki,
              ),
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
    required this.jumlahDitolak,
    required this.onRefresh,
  });

  final int jumlahDitolak;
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
              Icons.inventory_2_outlined,
              color: AppColors.primary,
              size: 22,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'KURIR • PENJUALAN KELILING',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 2),
                const Text(
                  'Canvassing',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Catat satu kali per penjualan tanpa data pelanggan. Dihitung setelah kasir memverifikasi pembayaran.',
                  style: TextStyle(
                    fontSize: 13,
                    color: AppColors.muted,
                    height: 1.35,
                  ),
                ),
                if (jumlahDitolak > 0) ...[
                  const SizedBox(height: 8),
                  Container(
                    key: const Key('canvassing-badge-ditolak'),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.dangerSoft,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '$jumlahDitolak catatan perlu diperbaiki',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppColors.danger,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          IconButton(
            key: const Key('canvassing-refresh-button'),
            tooltip: 'Segarkan catatan canvassing',
            onPressed: onRefresh,
            icon: const Icon(Icons.refresh, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

class _FormCatatCard extends StatelessWidget {
  const _FormCatatCard({
    required this.controller,
    required this.jumlahController,
    required this.onSubmit,
  });

  final KurirCanvassingController controller;
  final TextEditingController jumlahController;
  final VoidCallback onSubmit;

  @override
  Widget build(BuildContext context) {
    final isQr = controller.metodeBayar == MetodePembayaranCanvassing.qr;
    final isSubmitting = controller.isSubmitting;

    return Container(
      key: const Key('form-canvassing-card'),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text(
            'Catat Penjualan Baru',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: AppColors.deep,
            ),
          ),
          const SizedBox(height: 14),
          const Text(
            'Jumlah galon isi ulang',
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              _StepperButton(
                key: const Key('canvassing-minus-button'),
                icon: Icons.remove,
                onTap: isSubmitting || controller.jumlahGalon <= 1
                    ? null
                    : () => controller.tambahJumlah(-1),
              ),
              const SizedBox(width: 8),
              SizedBox(
                width: 84,
                child: TextField(
                  key: const Key('canvassing-jumlah-field'),
                  controller: jumlahController,
                  enabled: !isSubmitting,
                  textAlign: TextAlign.center,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  onChanged: (value) {
                    final parsed = int.tryParse(value);
                    if (parsed != null && parsed >= 1) {
                      controller.setJumlahGalon(parsed);
                    }
                  },
                ),
              ),
              const SizedBox(width: 8),
              _StepperButton(
                key: const Key('canvassing-plus-button'),
                icon: Icons.add,
                onTap: isSubmitting ||
                        controller.jumlahGalon >=
                            KurirCanvassingController.jumlahMaksimal
                    ? null
                    : () => controller.tambahJumlah(1),
              ),
              const Spacer(),
              _ShortcutChip(
                key: const Key('canvassing-shortcut-1'),
                label: '+1',
                onTap: isSubmitting ? null : () => controller.tambahJumlah(1),
              ),
              const SizedBox(width: 6),
              _ShortcutChip(
                key: const Key('canvassing-shortcut-5'),
                label: '+5',
                onTap: isSubmitting ? null : () => controller.tambahJumlah(5),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const Text(
            'Metode pembayaran',
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              for (final metode in MetodePembayaranCanvassing.values) ...[
                Expanded(
                  child: _MetodeButton(
                    key: Key('canvassing-metode-${metode.apiValue}'),
                    label: metode.label,
                    icon: metode == MetodePembayaranCanvassing.qr
                        ? Icons.qr_code_2_rounded
                        : Icons.payments_outlined,
                    selected: controller.metodeBayar == metode,
                    onTap: isSubmitting
                        ? null
                        : () => controller.pilihMetode(metode),
                  ),
                ),
                if (metode == MetodePembayaranCanvassing.tunai)
                  const SizedBox(width: 8),
              ],
            ],
          ),
          if (isQr) ...[
            const SizedBox(height: 14),
            _QrCabangBox(
              qrUrl: controller.qrUrl,
              qrBytes: controller.qrBytes,
            ),
            const SizedBox(height: 8),
            CheckboxListTile(
              key: const Key('canvassing-konfirmasi-qr'),
              value: controller.qrDikonfirmasi,
              contentPadding: EdgeInsets.zero,
              controlAffinity: ListTileControlAffinity.leading,
              activeColor: AppColors.primary,
              onChanged: isSubmitting
                  ? null
                  : (nilai) => controller.setQrDikonfirmasi(nilai ?? false),
              title: const Text(
                'Saya sudah melihat bukti pembayaran QR',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppColors.ink,
                ),
              ),
            ),
          ],
          if (controller.formError != null) ...[
            const SizedBox(height: 10),
            Container(
              key: const Key('canvassing-form-error'),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: controller.isNetworkUncertain
                    ? AppColors.warningSoft
                    : AppColors.dangerSoft,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: (controller.isNetworkUncertain
                          ? AppColors.warning
                          : AppColors.danger)
                      .withValues(alpha: 0.3),
                ),
              ),
              child: Text(
                controller.formError!,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: controller.isNetworkUncertain
                      ? AppColors.warning
                      : AppColors.danger,
                  height: 1.35,
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.surfaceLow,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Perkiraan Total',
                      style: TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                    Text(
                      '${controller.jumlahGalon} × ${formatRupiah(controller.hargaSatuan)}',
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                ),
                Text(
                  formatRupiah(controller.perkiraanTotal),
                  key: const Key('canvassing-perkiraan-total'),
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                    color: AppColors.primary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          FilledButton(
            key: const Key('canvassing-simpan-button'),
            onPressed: isSubmitting ? null : onSubmit,
            child: isSubmitting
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
                : const Text('Simpan Catatan'),
          ),
        ],
      ),
    );
  }
}

class _DaftarCatatanSection extends StatelessWidget {
  const _DaftarCatatanSection({
    required this.controller,
    required this.onPerbaiki,
  });

  final KurirCanvassingController controller;
  final ValueChanged<KurirCanvassingCatatan> onPerbaiki;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Text(
          'Catatan Saya',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: AppColors.deep,
          ),
        ),
        const SizedBox(height: 10),
        if (controller.isLoading && controller.catatanList.isEmpty)
          const _LoadingCard()
        else if (controller.errorMessage != null &&
            controller.catatanList.isEmpty)
          _ErrorCard(
            message: controller.errorMessage!,
            onRetry: controller.loadCatatan,
          )
        else if (controller.catatanList.isEmpty)
          const _EmptyCard()
        else ...[
          if (controller.errorMessage != null) ...[
            Container(
              key: const Key('canvassing-list-error'),
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.dangerSoft,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: AppColors.danger.withValues(alpha: 0.3),
                ),
              ),
              child: Text(
                controller.errorMessage!,
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppColors.danger,
                ),
              ),
            ),
          ],
          for (final catatan in controller.catatanList) ...[
            _CatatanCard(
              catatan: catatan,
              isUpdating: controller.isUpdating(catatan.id),
              isAnyUpdating: controller.updatingId != null,
              onPerbaiki: () => onPerbaiki(catatan),
            ),
            const SizedBox(height: 10),
          ],
        ],
      ],
    );
  }
}

class _CatatanCard extends StatelessWidget {
  const _CatatanCard({
    required this.catatan,
    required this.isUpdating,
    required this.isAnyUpdating,
    required this.onPerbaiki,
  });

  final KurirCanvassingCatatan catatan;
  final bool isUpdating;
  final bool isAnyUpdating;
  final VoidCallback onPerbaiki;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: Key('canvassing-card-${catatan.id}'),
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
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${catatan.jumlahGalon} galon · ${formatRupiah(catatan.totalHarga)}',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      catatan.waktuRingkas.isNotEmpty
                          ? '#CV-${catatan.id} · ${catatan.waktuRingkas} · ${catatan.displayMetodeLabel}'
                          : '#CV-${catatan.id} · ${catatan.displayMetodeLabel}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                key: Key('canvassing-status-${catatan.id}'),
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: catatan.status.badgeBackground,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  catatan.displayStatusLabel,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: catatan.status.badgeForeground,
                  ),
                ),
              ),
            ],
          ),
          if (catatan.bisaDiperbaiki) ...[
            const SizedBox(height: 10),
            Container(
              key: Key('canvassing-alasan-${catatan.id}'),
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.dangerSoft,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Pembayaran tidak sesuai: ${catatan.alasanTolak ?? '-'}',
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  color: AppColors.danger,
                  height: 1.35,
                ),
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                key: Key('perbaiki-canvassing-${catatan.id}'),
                onPressed: isAnyUpdating ? null : onPerbaiki,
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(double.infinity, 44),
                  foregroundColor: AppColors.primary,
                  side: const BorderSide(color: AppColors.primary),
                ),
                icon: isUpdating
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.edit_outlined, size: 18),
                label: Text(isUpdating ? 'Memproses…' : 'Perbaiki'),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _QrCabangBox extends StatelessWidget {
  const _QrCabangBox({
    required this.qrUrl,
    this.qrBytes,
  });

  final String? qrUrl;
  final Uint8List? qrBytes;

  @override
  Widget build(BuildContext context) {
    final url = qrUrl;
    final bytes = qrBytes;

    if (bytes != null || (url != null && url.isNotEmpty)) {
      return Container(
        key: const Key('canvassing-qr-box'),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.line),
        ),
        child: Column(
          children: [
            const Text(
              'QR Statis Cabang',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AppColors.deep,
              ),
            ),
            const SizedBox(height: 8),
            if (bytes != null)
              Image.memory(
                bytes,
                key: const Key('canvassing-qr-image'),
                height: 180,
                fit: BoxFit.contain,
                errorBuilder: (_, error, _) {
                  debugPrint('Gagal decode QR cabang (bytes=${bytes.length}): $error');
                  return const Text(
                    'Gambar QR cabang belum dapat dimuat.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: AppColors.muted),
                  );
                },
              )
            else
              Image.network(
                url!,
                key: const Key('canvassing-qr-image'),
                height: 180,
                fit: BoxFit.contain,
                headers: const {
                  'Connection': 'close',
                  'Accept-Encoding': 'identity',
                },
                errorBuilder: (_, error, _) {
                  debugPrint('Gagal memuat QR cabang ($url): $error');
                  return const Text(
                    'Gambar QR cabang belum dapat dimuat.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: AppColors.muted),
                  );
                },
              ),
          ],
        ),
      );
    }

    return Container(
      key: const Key('canvassing-qr-empty'),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.line),
      ),
      child: const Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.qr_code_2_rounded, color: AppColors.muted, size: 20),
          SizedBox(width: 8),
          Expanded(
            child: Text(
              'Gambar QR cabang belum diunggah oleh Super Admin. Pastikan Anda sudah melihat bukti pembayaran QR sebelum menyimpan.',
              style: TextStyle(
                fontSize: 12,
                color: AppColors.muted,
                height: 1.35,
              ),
            ),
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
    required this.onTap,
  });

  final IconData icon;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: onTap != null ? AppColors.primarySoft : AppColors.surfaceLow,
      borderRadius: BorderRadius.circular(8),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: SizedBox(
          width: 44,
          height: 44,
          child: Icon(
            icon,
            color: onTap != null ? AppColors.primaryStrong : AppColors.muted,
          ),
        ),
      ),
    );
  }
}

class _ShortcutChip extends StatelessWidget {
  const _ShortcutChip({
    super.key,
    required this.label,
    required this.onTap,
  });

  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.surfaceLow,
      borderRadius: BorderRadius.circular(8),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: AppColors.deep,
            ),
          ),
        ),
      ),
    );
  }
}

class _MetodeButton extends StatelessWidget {
  const _MetodeButton({
    super.key,
    required this.label,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppColors.primary : AppColors.primarySoft,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          constraints: const BoxConstraints(minHeight: 46),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 18,
                color: selected ? AppColors.white : AppColors.primaryStrong,
              ),
              const SizedBox(width: 6),
              Text(
                label,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: selected ? AppColors.white : AppColors.primaryStrong,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _LoadingCard extends StatelessWidget {
  const _LoadingCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('canvassing-loading-card'),
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: const Column(
        children: [
          CircularProgressIndicator(color: AppColors.primary),
          SizedBox(height: 10),
          Text(
            'Memuat catatan canvassing…',
            style: TextStyle(fontSize: 13, color: AppColors.muted),
          ),
        ],
      ),
    );
  }
}

class _ErrorCard extends StatelessWidget {
  const _ErrorCard({
    required this.message,
    required this.onRetry,
  });

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('canvassing-error-card'),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.dangerSoft,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.danger.withValues(alpha: 0.3)),
      ),
      child: Column(
        children: [
          const Icon(Icons.error_outline, color: AppColors.danger, size: 30),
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
            key: const Key('canvassing-retry-button'),
            onPressed: onRetry,
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Coba Lagi'),
          ),
        ],
      ),
    );
  }
}

class _EmptyCard extends StatelessWidget {
  const _EmptyCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('canvassing-empty-card'),
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: const Column(
        children: [
          Icon(Icons.payments_outlined, color: AppColors.muted, size: 34),
          SizedBox(height: 8),
          Text(
            'Belum ada catatan canvassing',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppColors.deep,
            ),
          ),
          SizedBox(height: 4),
          Text(
            'Catat penjualan keliling Anda melalui formulir di atas.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: AppColors.muted),
          ),
        ],
      ),
    );
  }
}

class _PerbaikanInput {
  const _PerbaikanInput({
    required this.jumlahGalon,
    required this.metodeBayar,
  });

  final int jumlahGalon;
  final MetodePembayaranCanvassing metodeBayar;
}

class _PerbaikiCanvassingDialog extends StatefulWidget {
  const _PerbaikiCanvassingDialog({
    required this.catatan,
    required this.hargaSatuan,
    this.qrUrl,
    this.qrBytes,
  });

  final KurirCanvassingCatatan catatan;
  final int hargaSatuan;
  final String? qrUrl;
  final Uint8List? qrBytes;

  @override
  State<_PerbaikiCanvassingDialog> createState() =>
      _PerbaikiCanvassingDialogState();
}

class _PerbaikiCanvassingDialogState extends State<_PerbaikiCanvassingDialog> {
  late int _jumlah;
  late MetodePembayaranCanvassing _metode;
  bool _qrDikonfirmasi = false;
  late final TextEditingController _jumlahController;

  @override
  void initState() {
    super.initState();
    _jumlah = widget.catatan.jumlahGalon;
    _metode = widget.catatan.metodeBayar;
    _jumlahController = TextEditingController(text: '$_jumlah');
  }

  @override
  void dispose() {
    _jumlahController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isQr = _metode == MetodePembayaranCanvassing.qr;
    final bolehKirim = _jumlah >= 1 &&
        _jumlah <= KurirCanvassingController.jumlahMaksimal &&
        (!isQr || _qrDikonfirmasi);

    return AlertDialog(
      key: const Key('dialog-perbaiki-canvassing'),
      backgroundColor: AppColors.white,
      title: Text(
        'Perbaiki #CV-${widget.catatan.id}',
        style: const TextStyle(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: AppColors.deep,
        ),
      ),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Catatan akan dikirim kembali ke kasir untuk diverifikasi pembayarannya.',
              style: TextStyle(fontSize: 13, color: AppColors.muted),
            ),
            if (widget.catatan.alasanTolak != null) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppColors.dangerSoft,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  'Alasan sebelumnya: ${widget.catatan.alasanTolak}',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.danger,
                  ),
                ),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              key: const Key('dialog-perbaiki-jumlah'),
              controller: _jumlahController,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: const InputDecoration(labelText: 'Jumlah galon'),
              onChanged: (value) {
                setState(() {
                  _jumlah = int.tryParse(value) ?? 0;
                });
              },
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                for (final metode in MetodePembayaranCanvassing.values) ...[
                  Expanded(
                    child: _MetodeButton(
                      key: Key('dialog-perbaiki-metode-${metode.apiValue}'),
                      label: metode.label,
                      icon: metode == MetodePembayaranCanvassing.qr
                          ? Icons.qr_code_2_rounded
                          : Icons.payments_outlined,
                      selected: _metode == metode,
                      onTap: () {
                        setState(() {
                          _metode = metode;
                          _qrDikonfirmasi = false;
                        });
                      },
                    ),
                  ),
                  if (metode == MetodePembayaranCanvassing.tunai)
                    const SizedBox(width: 8),
                ],
              ],
            ),
            if (isQr) ...[
              const SizedBox(height: 10),
              _QrCabangBox(
                qrUrl: widget.qrUrl,
                qrBytes: widget.qrBytes,
              ),
              CheckboxListTile(
                key: const Key('dialog-perbaiki-konfirmasi-qr'),
                value: _qrDikonfirmasi,
                contentPadding: EdgeInsets.zero,
                controlAffinity: ListTileControlAffinity.leading,
                activeColor: AppColors.primary,
                onChanged: (nilai) {
                  setState(() {
                    _qrDikonfirmasi = nilai ?? false;
                  });
                },
                title: const Text(
                  'Saya sudah melihat bukti pembayaran QR',
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                ),
              ),
            ],
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.surfaceLow,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Perkiraan total: ${formatRupiah(_jumlah * widget.hargaSatuan)}',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primary,
                ),
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Tutup'),
        ),
        FilledButton(
          key: const Key('dialog-perbaiki-submit'),
          style: FilledButton.styleFrom(minimumSize: const Size(128, 44)),
          onPressed: bolehKirim
              ? () => Navigator.of(context).pop(
                    _PerbaikanInput(
                      jumlahGalon: _jumlah,
                      metodeBayar: _metode,
                    ),
                  )
              : null,
          child: const Text('Kirim Perbaikan'),
        ),
      ],
    );
  }
}
