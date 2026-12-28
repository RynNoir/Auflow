import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/theme/app_colors.dart';
import '../../walkin/domain/katalog_produk.dart';
import '../domain/kurir_tugas.dart';
import 'kurir_tugas_controller.dart';

/// Halaman daftar tugas pengiriman untuk Kurir Android (US-26).
///
/// Mengikuti `docs/DESIGN_SYSTEM.md` (bagian Kurir Android): kartu tugas satu
/// kolom tanpa tabel lebar, menampilkan alamat, jumlah galon, metode bayar,
/// total tagihan, dan status (teks + badge).
class KurirTugasPage extends StatefulWidget {
  const KurirTugasPage({
    super.key,
    required this.controller,
  });

  final KurirTugasController controller;

  @override
  State<KurirTugasPage> createState() => _KurirTugasPageState();
}

class _KurirTugasPageState extends State<KurirTugasPage> {
  @override
  void initState() {
    super.initState();
    if (!widget.controller.hasLoaded && !widget.controller.isLoading) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadTugas();
        }
      });
    }
  }

  Future<void> _salinTeks(String label, String nilai) async {
    await Clipboard.setData(ClipboardData(text: nilai));
    if (!mounted) {
      return;
    }
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text('$label disalin.'),
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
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

  Future<void> _majukanStatus(KurirTugas tugas, StatusTugasCod statusBaru) async {
    final hasil = await widget.controller.perbaruiStatus(
      tugas: tugas,
      statusBaru: statusBaru,
    );

    if (hasil.success && hasil.message != null) {
      _tampilkanPesan(hasil.message!);
    }
  }

  Future<void> _bukaDialogSelesai(KurirTugas tugas) async {
    final dikonfirmasi = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => _KonfirmasiSelesaiDialog(
        tugas: tugas,
        qrUrl: widget.controller.qrUrl,
        qrBytes: widget.controller.qrBytes,
      ),
    );

    if (dikonfirmasi != true || !mounted) {
      return;
    }

    final hasil = await widget.controller.perbaruiStatus(
      tugas: tugas,
      statusBaru: StatusTugasCod.selesai,
      pembayaranDikonfirmasi: true,
    );

    if (hasil.success && hasil.message != null) {
      _tampilkanPesan(hasil.message!);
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
          onRefresh: controller.loadTugas,
          child: ListView(
            padding: const EdgeInsets.all(16),
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              _HeaderCard(onRefresh: controller.isLoading ? null : controller.loadTugas),
              const SizedBox(height: 12),
              _TabFilterBar(
                selectedTab: controller.tab,
                jumlahAktif: controller.jumlahAktif,
                onSelect: controller.pilihTab,
              ),
              const SizedBox(height: 16),
              if (controller.isLoading && controller.tugasList.isEmpty)
                const _LoadingCard()
              else if (controller.errorMessage != null &&
                  controller.tugasList.isEmpty)
                _ErrorCard(
                  message: controller.errorMessage!,
                  onRetry: controller.loadTugas,
                )
              else if (controller.tugasList.isEmpty)
                _EmptyCard(
                  tab: controller.tab,
                  onRefresh: controller.loadTugas,
                )
              else ...[
                if (controller.errorMessage != null) ...[
                  _InlineErrorBanner(message: controller.errorMessage!),
                  const SizedBox(height: 12),
                ],
                for (final tugas in controller.tugasList) ...[
                  _TugasCard(
                    tugas: tugas,
                    isUpdating: controller.isUpdating(tugas.id),
                    isAnyUpdating: controller.updatingTugasId != null,
                    onCopyAlamat: () => _salinTeks('Alamat', tugas.alamatAntar),
                    onCopyTelepon: tugas.noHpPemesan.trim().isNotEmpty
                        ? () => _salinTeks('Nomor HP', tugas.noHpPemesan.trim())
                        : null,
                    onMajukanStatus: (statusBaru) {
                      if (statusBaru == StatusTugasCod.selesai) {
                        _bukaDialogSelesai(tugas);
                      } else {
                        _majukanStatus(tugas, statusBaru);
                      }
                    },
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
  const _HeaderCard({required this.onRefresh});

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
              Icons.delivery_dining_outlined,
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
                  'KURIR • PENGANTARAN COD',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AppColors.primary,
                  ),
                ),
                SizedBox(height: 2),
                Text(
                  'Tugas Saya',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Daftar pengantaran COD yang ditugaskan kepada Anda.',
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
            key: const Key('kurir-refresh-button'),
            tooltip: 'Segarkan daftar tugas',
            onPressed: onRefresh,
            icon: const Icon(Icons.refresh, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

class _TabFilterBar extends StatelessWidget {
  const _TabFilterBar({
    required this.selectedTab,
    required this.jumlahAktif,
    required this.onSelect,
  });

  final TabTugasKurir selectedTab;
  final int jumlahAktif;
  final ValueChanged<TabTugasKurir> onSelect;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(6),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        children: [
          for (final item in TabTugasKurir.values) ...[
            Expanded(
              child: _TabButton(
                key: Key('kurir-tab-${item.apiValue}'),
                label: item.label,
                badgeCount: item == TabTugasKurir.aktif ? jumlahAktif : null,
                selected: selectedTab == item,
                onTap: () => onSelect(item),
              ),
            ),
            if (item == TabTugasKurir.aktif) const SizedBox(width: 6),
          ],
        ],
      ),
    );
  }
}

class _TabButton extends StatelessWidget {
  const _TabButton({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
    this.badgeCount,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final int? badgeCount;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppColors.primaryStrong : AppColors.surfaceLow,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          constraints: const BoxConstraints(minHeight: 44),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Flexible(
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: selected ? AppColors.white : AppColors.ink,
                  ),
                ),
              ),
              if (badgeCount != null) ...[
                const SizedBox(width: 6),
                Container(
                  key: const Key('kurir-jumlah-aktif'),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 7,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '$badgeCount',
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: AppColors.ink,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _TugasCard extends StatelessWidget {
  const _TugasCard({
    required this.tugas,
    required this.isUpdating,
    required this.isAnyUpdating,
    required this.onCopyAlamat,
    required this.onMajukanStatus,
    this.onCopyTelepon,
  });

  final KurirTugas tugas;
  final bool isUpdating;
  final bool isAnyUpdating;
  final VoidCallback onCopyAlamat;
  final ValueChanged<StatusTugasCod> onMajukanStatus;
  final VoidCallback? onCopyTelepon;

  @override
  Widget build(BuildContext context) {
    final jam = tugas.jamSingkat;
    final waktuText =
        jam != null && tugas.tanggal.isNotEmpty ? '${tugas.tanggal} · $jam' : tugas.tanggal;
    final statusBerikutnya = tugas.status.statusBerikutnya;

    return Container(
      key: Key('tugas-card-${tugas.id}'),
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
                      '#COD-${tugas.id}',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                    if (waktuText.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        waktuText,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              Container(
                key: Key('tugas-status-${tugas.id}'),
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: tugas.status.badgeBackground,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  tugas.displayStatusLabel,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: tugas.status.badgeForeground,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            tugas.namaPemesan,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 6),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Padding(
                padding: EdgeInsets.only(top: 2),
                child: Icon(
                  Icons.location_on_outlined,
                  size: 16,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  tugas.alamatAntar,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.ink,
                    height: 1.4,
                  ),
                ),
              ),
              IconButton(
                key: Key('copy-alamat-${tugas.id}'),
                tooltip: 'Salin alamat',
                constraints: const BoxConstraints(minWidth: 36, minHeight: 36),
                padding: EdgeInsets.zero,
                onPressed: onCopyAlamat,
                icon: const Icon(
                  Icons.copy_rounded,
                  size: 16,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
          if (tugas.noHpPemesan.trim().isNotEmpty) ...[
            const SizedBox(height: 4),
            Row(
              children: [
                const Icon(
                  Icons.phone_outlined,
                  size: 15,
                  color: AppColors.muted,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    tugas.noHpPemesan,
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppColors.muted,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
                if (onCopyTelepon != null)
                  TextButton.icon(
                    key: Key('copy-telepon-${tugas.id}'),
                    onPressed: onCopyTelepon,
                    style: TextButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 8),
                      minimumSize: const Size(0, 34),
                      foregroundColor: AppColors.primary,
                    ),
                    icon: const Icon(Icons.copy_rounded, size: 14),
                    label: const Text(
                      'Salin HP',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                    ),
                  ),
              ],
            ),
          ],
          if (tugas.items.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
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
                  for (var i = 0; i < tugas.items.length; i++) ...[
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Text(
                            '${tugas.items[i].nama} × ${tugas.items[i].jumlah}',
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AppColors.ink,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          formatRupiah(tugas.items[i].subtotal),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppColors.muted,
                          ),
                        ),
                      ],
                    ),
                    if (i < tugas.items.length - 1) const SizedBox(height: 4),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppColors.surfaceLow,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                Expanded(
                  child: _MetricCell(
                    label: 'Jumlah',
                    value: '${tugas.jumlahGalon} galon',
                    valueColor: AppColors.ink,
                  ),
                ),
                Expanded(
                  child: _MetricCell(
                    label: 'Metode Bayar',
                    value: tugas.displayMetodeLabel,
                    valueColor: AppColors.ink,
                  ),
                ),
                Expanded(
                  child: _MetricCell(
                    label: 'Total',
                    value: formatRupiah(tugas.totalHarga),
                    valueColor: AppColors.primary,
                    alignEnd: true,
                  ),
                ),
              ],
            ),
          ),
          if (statusBerikutnya != null) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                key: Key(
                  statusBerikutnya == StatusTugasCod.selesai
                      ? 'selesai-tugas-${tugas.id}'
                      : 'maju-tugas-${tugas.id}',
                ),
                onPressed: isAnyUpdating
                    ? null
                    : () => onMajukanStatus(statusBerikutnya),
                style: FilledButton.styleFrom(
                  minimumSize: const Size(double.infinity, 48),
                ),
                child: isUpdating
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
                          Text('Memproses…'),
                        ],
                      )
                    : Text(
                        statusBerikutnya == StatusTugasCod.selesai
                            ? 'Tandai Selesai'
                            : 'Tandai ${statusBerikutnya.label}',
                      ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _MetricCell extends StatelessWidget {
  const _MetricCell({
    required this.label,
    required this.value,
    required this.valueColor,
    this.alignEnd = false,
  });

  final String label;
  final String value;
  final Color valueColor;
  final bool alignEnd;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment:
          alignEnd ? CrossAxisAlignment.end : CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: AppColors.muted),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: valueColor,
          ),
        ),
      ],
    );
  }
}

class _LoadingCard extends StatelessWidget {
  const _LoadingCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('kurir-loading-card'),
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
            'Memuat daftar tugas pengiriman…',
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
      key: const Key('kurir-error-card'),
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
            key: const Key('kurir-retry-button'),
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
  const _EmptyCard({
    required this.tab,
    required this.onRefresh,
  });

  final TabTugasKurir tab;
  final VoidCallback onRefresh;

  @override
  Widget build(BuildContext context) {
    final isAktif = tab == TabTugasKurir.aktif;

    return Container(
      key: const Key('kurir-empty-card'),
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: [
          const Icon(Icons.local_shipping_outlined, color: AppColors.muted, size: 36),
          const SizedBox(height: 8),
          Text(
            isAktif ? 'Belum ada tugas pengiriman' : 'Belum ada riwayat tugas',
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppColors.deep,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isAktif
                ? 'Tugas pengantaran akan muncul di sini setelah Kasir atau Admin Cabang menugaskan Anda.'
                : 'Pesanan yang sudah Anda selesaikan atau dibatalkan akan tampil di sini.',
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 13, color: AppColors.muted, height: 1.4),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            key: const Key('kurir-empty-refresh-button'),
            onPressed: onRefresh,
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Muat Ulang'),
          ),
        ],
      ),
    );
  }
}

class _InlineErrorBanner extends StatelessWidget {
  const _InlineErrorBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('kurir-error-banner'),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.dangerSoft,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.danger.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.error_outline, color: AppColors.danger, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppColors.danger,
                height: 1.35,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _KonfirmasiSelesaiDialog extends StatefulWidget {
  const _KonfirmasiSelesaiDialog({
    required this.tugas,
    this.qrUrl,
    this.qrBytes,
  });

  final KurirTugas tugas;
  final String? qrUrl;
  final Uint8List? qrBytes;

  @override
  State<_KonfirmasiSelesaiDialog> createState() =>
      _KonfirmasiSelesaiDialogState();
}

class _KonfirmasiSelesaiDialogState extends State<_KonfirmasiSelesaiDialog> {
  bool _sudahKonfirmasi = false;

  @override
  Widget build(BuildContext context) {
    final isQr = widget.tugas.metodeBayar == 'qr';
    final qrUrl = widget.qrUrl;
    final qrBytes = widget.qrBytes;

    return AlertDialog(
      key: const Key('dialog-konfirmasi-selesai'),
      backgroundColor: AppColors.white,
      title: Text(
        'Selesaikan #COD-${widget.tugas.id}',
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
              'Status selesai tidak bisa diubah kembali.',
              style: TextStyle(fontSize: 13, color: AppColors.muted),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppColors.surfaceLow,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                children: [
                  Text(
                    'Total tagihan · ${widget.tugas.displayMetodeLabel}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.muted,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    formatRupiah(widget.tugas.totalHarga),
                    key: const Key('dialog-total-tagihan'),
                    style: const TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primary,
                    ),
                  ),
                ],
              ),
            ),
            if (isQr) ...[
              const SizedBox(height: 12),
              if (qrBytes != null || (qrUrl != null && qrUrl.isNotEmpty))
                Container(
                  padding: const EdgeInsets.all(10),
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
                      if (qrBytes != null)
                        Image.memory(
                          qrBytes,
                          key: const Key('dialog-qr-image'),
                          height: 180,
                          fit: BoxFit.contain,
                          errorBuilder: (_, error, _) {
                            debugPrint('Gagal decode QR cabang (bytes=${qrBytes.length}): $error');
                            return const Text(
                              'Gambar QR cabang belum dapat dimuat.',
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 12, color: AppColors.muted),
                            );
                          },
                        )
                      else
                        Image.network(
                          qrUrl!,
                          key: const Key('dialog-qr-image'),
                          height: 180,
                          fit: BoxFit.contain,
                          headers: const {
                            'Connection': 'close',
                            'Accept-Encoding': 'identity',
                          },
                          errorBuilder: (_, error, _) {
                            debugPrint('Gagal memuat QR cabang ($qrUrl): $error');
                            return const Text(
                              'Gambar QR cabang belum dapat dimuat.',
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 12, color: AppColors.muted),
                            );
                          },
                        ),
                    ],
                  ),
                )
              else
                Container(
                  key: const Key('dialog-qr-belum-ada'),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.surface,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: const Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.qr_code_2_rounded,
                        color: AppColors.muted,
                        size: 20,
                      ),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Gambar QR cabang belum diunggah oleh Super Admin. '
                          'Anda tetap dapat menyelesaikan pesanan setelah memastikan bukti pembayaran QR pelanggan.',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.muted,
                            height: 1.35,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
            ],
            const SizedBox(height: 12),
            CheckboxListTile(
              key: const Key('checkbox-konfirmasi-bayar'),
              value: _sudahKonfirmasi,
              contentPadding: EdgeInsets.zero,
              controlAffinity: ListTileControlAffinity.leading,
              activeColor: AppColors.primary,
              onChanged: (nilai) {
                setState(() {
                  _sudahKonfirmasi = nilai ?? false;
                });
              },
              title: Text(
                isQr
                    ? 'Saya sudah melihat bukti pembayaran QR di ponsel pelanggan'
                    : 'Saya sudah menerima pembayaran tunai',
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppColors.ink,
                ),
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          key: const Key('batal-selesaikan-button'),
          onPressed: () => Navigator.of(context).pop(false),
          child: const Text('Batal'),
        ),
        FilledButton(
          key: const Key('konfirmasi-selesaikan-button'),
          style: FilledButton.styleFrom(minimumSize: const Size(120, 44)),
          onPressed: _sudahKonfirmasi
              ? () => Navigator.of(context).pop(true)
              : null,
          child: const Text('Selesaikan'),
        ),
      ],
    );
  }
}
