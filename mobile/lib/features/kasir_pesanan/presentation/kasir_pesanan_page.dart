import 'package:flutter/material.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/rincian_item_box.dart';
import '../../../core/widgets/tombol_buka_peta.dart';
import '../../walkin/domain/katalog_produk.dart' show formatRupiah;
import '../domain/kasir_pesanan.dart';
import 'kasir_pesanan_controller.dart';

/// Halaman pesanan COD cabang & penugasan kurir untuk Kasir Android (US-32).
///
/// Kartu satu kolom (DESIGN_SYSTEM.md). Kurir hanya bisa ditugaskan atau diganti
/// selama pesanan berstatus Diproses, sama dengan halaman web.
class KasirPesananPage extends StatefulWidget {
  const KasirPesananPage({super.key, required this.controller});

  final KasirPesananController controller;

  @override
  State<KasirPesananPage> createState() => _KasirPesananPageState();
}

class _KasirPesananPageState extends State<KasirPesananPage> {
  @override
  void initState() {
    super.initState();
    if (!widget.controller.hasLoaded && !widget.controller.isLoading) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadPesanan();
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

  Future<void> _pilihKurir(KasirPesanan pesanan) async {
    final kurir = await showModalBottomSheet<KurirPilihan>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _PilihKurirSheet(
        pesanan: pesanan,
        muatKurir: widget.controller.muatKurir,
      ),
    );
    if (kurir == null || !mounted) {
      return;
    }

    final hasil = await widget.controller.tugaskanKurir(
      pesanan: pesanan,
      kurir: kurir,
    );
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
          onRefresh: controller.loadPesanan,
          child: ListView(
            padding: const EdgeInsets.all(16),
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              _HeaderCard(
                jumlahAktif: controller.jumlahAktif,
                jumlahBelumAdaKurir: controller.jumlahBelumAdaKurir,
                onRefresh:
                    controller.isLoading ? null : controller.loadPesanan,
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  for (final item in TabPesananKasir.values) ...[
                    ChoiceChip(
                      key: Key('kasir-pesanan-tab-${item.apiValue}'),
                      label: Text(
                        item == TabPesananKasir.aktif
                            ? '${item.label} (${controller.jumlahAktif})'
                            : item.label,
                      ),
                      selected: controller.tab == item,
                      showCheckmark: false,
                      labelStyle: TextStyle(
                        fontWeight: FontWeight.w700,
                        color: controller.tab == item
                            ? AppColors.white
                            : AppColors.ink,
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
              const SizedBox(height: 16),
              if (controller.isLoading && controller.pesananList.isEmpty)
                const _InfoCard(
                  key: Key('kasir-pesanan-loading'),
                  title: 'Memuat pesanan COD...',
                  showProgress: true,
                )
              else if (controller.errorMessage != null &&
                  controller.pesananList.isEmpty)
                _InfoCard(
                  key: const Key('kasir-pesanan-error'),
                  title: 'Pesanan belum bisa dimuat',
                  message: controller.errorMessage,
                  isError: true,
                  actionLabel: 'Coba lagi',
                  onAction: controller.loadPesanan,
                )
              else if (controller.pesananList.isEmpty)
                _InfoCard(
                  key: const Key('kasir-pesanan-empty'),
                  title: controller.tab == TabPesananKasir.aktif
                      ? 'Tidak ada pesanan COD yang sedang berjalan'
                      : 'Belum ada riwayat pesanan',
                )
              else ...[
                if (controller.errorMessage != null) ...[
                  Container(
                    key: const Key('kasir-pesanan-error-banner'),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.dangerSoft,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      controller.errorMessage!,
                      style: const TextStyle(
                        fontSize: 13,
                        color: AppColors.danger,
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                for (final pesanan in controller.pesananList) ...[
                  _PesananCard(
                    pesanan: pesanan,
                    isUpdating: controller.isUpdating(pesanan.id),
                    isAnyUpdating: controller.updatingId != null,
                    onPilihKurir: () => _pilihKurir(pesanan),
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
    required this.jumlahAktif,
    required this.jumlahBelumAdaKurir,
    required this.onRefresh,
  });

  final int jumlahAktif;
  final int jumlahBelumAdaKurir;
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
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'KASIR • PENUGASAN',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 2),
                const Text(
                  'Daftar Pesanan COD',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  jumlahBelumAdaKurir > 0
                      ? '$jumlahBelumAdaKurir pesanan diproses belum punya kurir.'
                      : 'Semua pesanan diproses sudah punya kurir.',
                  key: const Key('kasir-pesanan-ringkasan'),
                  style: TextStyle(
                    fontSize: 13,
                    height: 1.35,
                    fontWeight: jumlahBelumAdaKurir > 0
                        ? FontWeight.w700
                        : FontWeight.w400,
                    color: jumlahBelumAdaKurir > 0
                        ? AppColors.warning
                        : AppColors.muted,
                  ),
                ),
              ],
            ),
          ),
          IconButton(
            key: const Key('kasir-pesanan-refresh'),
            tooltip: 'Segarkan daftar',
            onPressed: onRefresh,
            icon: const Icon(Icons.refresh, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

class _PesananCard extends StatelessWidget {
  const _PesananCard({
    required this.pesanan,
    required this.isUpdating,
    required this.isAnyUpdating,
    required this.onPilihKurir,
  });

  final KasirPesanan pesanan;
  final bool isUpdating;
  final bool isAnyUpdating;
  final VoidCallback onPilihKurir;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: Key('kasir-pesanan-card-${pesanan.id}'),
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
                      '#COD-${pesanan.id} · ${pesanan.dipesanOnline ? 'Online' : 'Telepon/WA'}',
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppColors.deep,
                      ),
                    ),
                    if (pesanan.waktuRingkas.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        pesanan.waktuRingkas,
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
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: pesanan.status.badgeBackground,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  pesanan.displayStatusLabel,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: pesanan.status.badgeForeground,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            pesanan.namaPemesan.isNotEmpty ? pesanan.namaPemesan : '-',
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            pesanan.alamatAntar.isNotEmpty ? pesanan.alamatAntar : '-',
            style: const TextStyle(fontSize: 14, color: AppColors.ink),
          ),
          if (pesanan.lokasiAntar != null) ...[
            const SizedBox(height: 6),
            Align(
              alignment: Alignment.centerLeft,
              child: TombolBukaPeta(
                key: Key('buka-peta-${pesanan.id}'),
                url: pesanan.lokasiAntar!,
              ),
            ),
          ],
          if (pesanan.items.isNotEmpty) ...[
            const SizedBox(height: 8),
            RincianItemBox(items: pesanan.items),
          ],
          const SizedBox(height: 6),
          Text(
            '${pesanan.jumlahGalon} galon · ${formatRupiah(pesanan.totalHarga)} · ${pesanan.metodeBayarLabel}',
            style: const TextStyle(fontSize: 13, color: AppColors.muted),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Icon(
                pesanan.sudahAdaKurir
                    ? Icons.delivery_dining
                    : Icons.person_off_outlined,
                size: 18,
                color: pesanan.sudahAdaKurir
                    ? AppColors.primary
                    : AppColors.warning,
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  pesanan.sudahAdaKurir
                      ? 'Kurir: ${pesanan.namaKurir ?? '-'}'
                      : 'Belum ada kurir',
                  key: Key('kasir-pesanan-kurir-${pesanan.id}'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: pesanan.sudahAdaKurir
                        ? AppColors.ink
                        : AppColors.warning,
                  ),
                ),
              ),
            ],
          ),
          if (pesanan.bisaTugaskanKurir) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                key: Key('kasir-pesanan-tugaskan-${pesanan.id}'),
                style: FilledButton.styleFrom(
                  minimumSize: const Size.fromHeight(48),
                ),
                onPressed: isAnyUpdating ? null : onPilihKurir,
                icon: isUpdating
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: AppColors.white,
                        ),
                      )
                    : const Icon(Icons.person_add_alt_1),
                label: Text(
                  isUpdating
                      ? 'Menyimpan...'
                      : pesanan.sudahAdaKurir
                          ? 'Ganti kurir'
                          : 'Tugaskan kurir',
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _PilihKurirSheet extends StatefulWidget {
  const _PilihKurirSheet({required this.pesanan, required this.muatKurir});

  final KasirPesanan pesanan;
  final Future<List<KurirPilihan>?> Function() muatKurir;

  @override
  State<_PilihKurirSheet> createState() => _PilihKurirSheetState();
}

class _PilihKurirSheetState extends State<_PilihKurirSheet> {
  List<KurirPilihan>? _kurirList;
  String? _error;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final hasil = await widget.muatKurir();
      if (!mounted) {
        return;
      }
      if (hasil == null) {
        Navigator.of(context).pop();
        return;
      }
      setState(() => _kurirList = hasil);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final kurirList = _kurirList ?? const <KurirPilihan>[];

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Pilih kurir untuk #COD-${widget.pesanan.id}',
              style: const TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w700,
                color: AppColors.deep,
              ),
            ),
            const SizedBox(height: 4),
            const Text(
              'Hanya kurir aktif di cabang Anda.',
              style: TextStyle(fontSize: 13, color: AppColors.muted),
            ),
            const SizedBox(height: 12),
            if (_isLoading)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(
                  child: CircularProgressIndicator(color: AppColors.primary),
                ),
              )
            else if (_error != null)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12),
                child: Column(
                  children: [
                    Text(
                      _error!,
                      key: const Key('kasir-kurir-error'),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.danger),
                    ),
                    const SizedBox(height: 8),
                    OutlinedButton(
                      onPressed: _muat,
                      child: const Text('Coba lagi'),
                    ),
                  ],
                ),
              )
            else if (kurirList.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16),
                child: Text(
                  'Belum ada kurir aktif di cabang ini. Hubungi Admin Cabang.',
                  key: Key('kasir-kurir-kosong'),
                  style: TextStyle(color: AppColors.muted),
                ),
              )
            else
              Flexible(
                child: ListView(
                  shrinkWrap: true,
                  children: [
                    for (final kurir in kurirList)
                      ListTile(
                        key: Key('kasir-kurir-${kurir.id}'),
                        minVerticalPadding: 12,
                        contentPadding:
                            const EdgeInsets.symmetric(horizontal: 4),
                        leading: CircleAvatar(
                          backgroundColor: AppColors.primarySoft,
                          child: Icon(
                            kurir.id == widget.pesanan.kurirId
                                ? Icons.check
                                : Icons.delivery_dining,
                            color: AppColors.primaryStrong,
                          ),
                        ),
                        title: Text(
                          kurir.nama,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            color: AppColors.ink,
                          ),
                        ),
                        subtitle: Text(
                          kurir.id == widget.pesanan.kurirId
                              ? 'Kurir saat ini · ${kurir.jumlahTugasAktif} tugas aktif'
                              : kurir.jumlahTugasAktif == 0
                                  ? 'Bebas'
                                  : '${kurir.jumlahTugasAktif} tugas aktif',
                        ),
                        onTap: () => Navigator.of(context).pop(kurir),
                      ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _InfoCard extends StatelessWidget {
  const _InfoCard({
    super.key,
    required this.title,
    this.message,
    this.isError = false,
    this.showProgress = false,
    this.actionLabel,
    this.onAction,
  });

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
              isError ? Icons.error_outline : Icons.inbox_outlined,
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
