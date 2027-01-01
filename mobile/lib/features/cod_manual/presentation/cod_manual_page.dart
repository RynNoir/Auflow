import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../walkin/domain/katalog_produk.dart' show formatRupiah;
import '../domain/cod_pesanan.dart';
import 'cod_manual_controller.dart';
import 'daftar_pelanggan_controller.dart';

/// Halaman input pesanan COD manual untuk Kasir Android (US-25).
///
/// Mengikuti gaya Aqua Professional (docs/DESIGN_SYSTEM.md), pola form COD web,
/// dan layar `06-admin-transaksi-kasir.jpg` tanpa kas laci, diskon, cetak struk, atau gambar QR.
class CodManualPage extends StatefulWidget {
  const CodManualPage({
    super.key,
    required this.controller,
  });

  final CodManualController controller;

  @override
  State<CodManualPage> createState() => _CodManualPageState();
}

class _CodManualPageState extends State<CodManualPage> {
  final _noHpController = TextEditingController();
  final _namaController = TextEditingController();
  final _alamatController = TextEditingController();
  final _lokasiController = TextEditingController();
  final _noHpFocusNode = FocusNode();

  @override
  void initState() {
    super.initState();
    _noHpFocusNode.addListener(_onNoHpFocusChanged);
    _muatKatalogJikaPerlu();
  }

  @override
  void didUpdateWidget(covariant CodManualPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      _muatKatalogJikaPerlu();
    }
  }

  void _muatKatalogJikaPerlu() {
    if (!widget.controller.katalogLoaded &&
        !widget.controller.isLoadingKatalog) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.controller.loadKatalog();
        }
      });
    }
  }

  @override
  void dispose() {
    _noHpFocusNode.removeListener(_onNoHpFocusChanged);
    _noHpFocusNode.dispose();
    _noHpController.dispose();
    _namaController.dispose();
    _alamatController.dispose();
    _lokasiController.dispose();
    super.dispose();
  }

  void _onNoHpFocusChanged() {
    if (!_noHpFocusNode.hasFocus && mounted) {
      _cariPelanggan(hanyaJikaBerubah: true);
    }
  }

  Future<void> _cariPelanggan({required bool hanyaJikaBerubah}) async {
    final decision = await widget.controller.cariPelanggan(
      noHp: _noHpController.text,
      currentNama: _namaController.text,
      currentAlamat: _alamatController.text,
      hanyaJikaBerubah: hanyaJikaBerubah,
    );

    if (!mounted) {
      return;
    }

    final autoFill = decision.autoFilledPelanggan;
    if (autoFill != null) {
      _namaController.text = autoFill.nama;
      _alamatController.text = autoFill.alamat;
    }
  }

  void _terapkanKonfirmasiPelanggan() {
    final data = widget.controller.terapkanKonfirmasiPelanggan();
    if (data == null) {
      return;
    }
    _namaController.text = data.nama;
    _alamatController.text = data.alamat;
  }

  void _pilihModePelanggan(ModeInputPelanggan mode) {
    if (widget.controller.pilihModePelanggan(mode)) {
      _noHpController.clear();
      _namaController.clear();
      _alamatController.clear();
      _lokasiController.clear();
    }
  }

  Future<void> _bukaDaftarPelanggan() async {
    FocusScope.of(context).unfocus();
    final hasil = await showModalBottomSheet<Object>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _DaftarPelangganSheet(
        controller: widget.controller.buatDaftarPelangganController(),
      ),
    );

    if (!mounted) {
      return;
    }

    if (hasil is PelangganDaftarItem) {
      _noHpController.text = hasil.noHp;
      _namaController.text = hasil.nama;
      _alamatController.text = hasil.alamat;
      widget.controller.pilihPelanggan(hasil);
    } else if (hasil == _DaftarPelangganSheet.tambahBaru) {
      _pilihModePelanggan(ModeInputPelanggan.baru);
    }
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    final berhasil = await widget.controller.simpan(
      namaPemesan: _namaController.text,
      noHpPemesan: _noHpController.text,
      alamatAntar: _alamatController.text,
      lokasiAntar: _lokasiController.text,
    );

    if (berhasil && mounted) {
      _noHpController.clear();
      _namaController.clear();
      _alamatController.clear();
      _lokasiController.clear();
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final controller = widget.controller;
        final fieldErrors = controller.fieldErrors;

        return RefreshIndicator(
          color: AppColors.primary,
          onRefresh: controller.loadKatalog,
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            physics: const AlwaysScrollableScrollPhysics(),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const _HeaderCard(),
                const SizedBox(height: 16),
                if (controller.pesananTerakhir != null) ...[
                  _KonfirmasiPesananCard(
                    pesanan: controller.pesananTerakhir!,
                    onDismiss: controller.tutupKonfirmasi,
                  ),
                  const SizedBox(height: 16),
                ],
                _DataPemesanCard(
                  noHpController: _noHpController,
                  namaController: _namaController,
                  alamatController: _alamatController,
                  lokasiController: _lokasiController,
                  noHpFocusNode: _noHpFocusNode,
                  controller: controller,
                  fieldErrors: fieldErrors,
                  onCariPressed: () => _cariPelanggan(hanyaJikaBerubah: false),
                  onTerapkanData: _terapkanKonfirmasiPelanggan,
                  onPertahankanIsian: controller.tolakKonfirmasiPelanggan,
                  onPilihMode: _pilihModePelanggan,
                  onBukaDaftar: _bukaDaftarPelanggan,
                ),
                const SizedBox(height: 16),
                if (controller.isLoadingKatalog && controller.katalog.isEmpty)
                  const _LoadingKatalogCard()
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
                    _InlineBanner(
                      key: const Key('cod-katalog-error-banner'),
                      message: controller.katalogError!,
                      tone: _BannerTone.danger,
                    ),
                    const SizedBox(height: 12),
                  ],
                  const _SectionLabel(text: 'PILIH PRODUK & JUMLAH GALON (COD)'),
                  const SizedBox(height: 8),
                  for (final produk in controller.katalog) ...[
                    _ProdukCodCard(
                      produk: produk,
                      jumlah: controller.jumlahProduk(produk.produk),
                      enabled: !controller.isSubmitting,
                      onChanged: (delta) =>
                          controller.ubahJumlah(produk.produk, delta),
                    ),
                    const SizedBox(height: 10),
                  ],
                  const SizedBox(height: 6),
                  _RingkasanCodCard(controller: controller),
                  const SizedBox(height: 16),
                  if (controller.submitError != null) ...[
                    _InlineBanner(
                      key: Key(
                        controller.isAmbiguousNetworkError
                            ? 'cod-network-warning-banner'
                            : 'cod-submit-error-banner',
                      ),
                      message: controller.submitError!,
                      tone: controller.isAmbiguousNetworkError
                          ? _BannerTone.warning
                          : _BannerTone.danger,
                    ),
                    const SizedBox(height: 12),
                  ],
                  _MetodePembayaranCodCard(
                    selected: controller.metodeBayar,
                    enabled: !controller.isSubmitting,
                    errorText: fieldErrors['metode_bayar'],
                    onSelect: controller.pilihMetode,
                  ),
                  const SizedBox(height: 16),
                  FilledButton(
                    key: const Key('cod-submit-button'),
                    onPressed: controller.isSubmitting ? null : _submit,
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
                                ? 'Simpan Pesanan COD (${formatRupiah(controller.estimasiTotalHarga)})'
                                : 'Simpan Pesanan COD',
                          ),
                  ),
                  const SizedBox(height: 24),
                ],
              ],
            ),
          ),
        );
      },
    );
  }
}

class _HeaderCard extends StatelessWidget {
  const _HeaderCard();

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
              Icons.local_shipping_outlined,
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
                  'KASIR • COD TELEPON/WA',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AppColors.primary,
                  ),
                ),
                SizedBox(height: 2),
                Text(
                  'Input Pesanan COD Telepon/WA',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Catat pesanan telepon atau WhatsApp. Status awal Diproses dan total dihitung di server.',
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

class _DataPemesanCard extends StatelessWidget {
  const _DataPemesanCard({
    required this.noHpController,
    required this.namaController,
    required this.alamatController,
    required this.lokasiController,
    required this.noHpFocusNode,
    required this.controller,
    required this.fieldErrors,
    required this.onCariPressed,
    required this.onTerapkanData,
    required this.onPertahankanIsian,
    required this.onPilihMode,
    required this.onBukaDaftar,
  });

  final TextEditingController noHpController;
  final TextEditingController namaController;
  final TextEditingController alamatController;
  final TextEditingController lokasiController;
  final FocusNode noHpFocusNode;
  final CodManualController controller;
  final Map<String, String> fieldErrors;
  final VoidCallback onCariPressed;
  final VoidCallback onTerapkanData;
  final VoidCallback onPertahankanIsian;
  final ValueChanged<ModeInputPelanggan> onPilihMode;
  final VoidCallback onBukaDaftar;

  @override
  Widget build(BuildContext context) {
    final enabled = !controller.isSubmitting;
    final pending = controller.pendingConfirmationPelanggan;
    final modeBaru = controller.modePelanggan == ModeInputPelanggan.baru;
    final terpilih = controller.pelangganTerpilih;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const _SectionLabel(text: 'DATA PEMESAN & ALAMAT ANTAR'),
          const SizedBox(height: 12),
          _ModePelangganToggle(
            mode: controller.modePelanggan,
            enabled: enabled,
            onPilih: onPilihMode,
          ),
          const SizedBox(height: 12),
          if (modeBaru) ...[
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('cod-no-hp-field'),
                    controller: noHpController,
                    focusNode: noHpFocusNode,
                    enabled: enabled,
                    keyboardType: TextInputType.phone,
                    textInputAction: TextInputAction.next,
                    onChanged: controller.onNoHpChanged,
                    onSubmitted: (_) => onCariPressed(),
                    decoration: InputDecoration(
                      labelText: 'Nomor Telepon / WhatsApp *',
                      hintText: 'Contoh: 081234567890',
                      prefixIcon: const Icon(Icons.phone_outlined),
                      errorText: fieldErrors['no_hp_pemesan'],
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                SizedBox(
                  height: 52,
                  child: OutlinedButton(
                    key: const Key('cod-cari-pelanggan-button'),
                    onPressed:
                        enabled && !controller.isLookingUpPelanggan
                            ? onCariPressed
                            : null,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.primary,
                      backgroundColor: AppColors.primarySoft,
                      side: const BorderSide(color: AppColors.primary),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                    ),
                    child: controller.isLookingUpPelanggan
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppColors.primary,
                            ),
                          )
                        : const Text(
                            'Cari',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                  ),
                ),
              ],
            ),
            if (controller.isLookingUpPelanggan) ...[
              const SizedBox(height: 8),
              const Text(
                'Mencari data pelanggan…',
                key: Key('cod-lookup-loading'),
                style: TextStyle(fontSize: 12, color: AppColors.muted),
              ),
            ] else if (controller.lookupError != null) ...[
              const SizedBox(height: 8),
              _InlineBanner(
                key: const Key('cod-lookup-error-banner'),
                message: controller.lookupError!,
                tone: _BannerTone.danger,
              ),
            ] else if (controller.statusPelanggan ==
                StatusLookupPelanggan.ditemukan) ...[
              const SizedBox(height: 8),
              const _InlineBanner(
                key: Key('cod-pelanggan-ditemukan'),
                message:
                    'Pelanggan ditemukan. Pastikan nama dan alamat masih sesuai.',
                tone: _BannerTone.success,
              ),
            ] else if (controller.statusPelanggan ==
                StatusLookupPelanggan.baru) ...[
              const SizedBox(height: 8),
              const _InlineBanner(
                key: Key('cod-pelanggan-baru'),
                message:
                    'Nomor baru. Datanya otomatis tersimpan bersama pesanan ini.',
                tone: _BannerTone.info,
              ),
            ],
            if (pending != null) ...[
              const SizedBox(height: 10),
              Container(
                key: const Key('cod-konfirmasi-timpa-banner'),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.warningSoft,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppColors.warning.withValues(alpha: 0.35),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(
                          Icons.help_outline_rounded,
                          size: 18,
                          color: AppColors.warning,
                        ),
                        SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            'Timpa isian nama & alamat dengan data tersimpan?',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppColors.warning,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Nama: ${pending.nama}\nAlamat: ${pending.alamat}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.ink,
                        height: 1.35,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            key: const Key('cod-pertahankan-isian-button'),
                            onPressed: enabled ? onPertahankanIsian : null,
                            style: OutlinedButton.styleFrom(
                              minimumSize: const Size(0, 40),
                              foregroundColor: AppColors.ink,
                              side: const BorderSide(color: AppColors.outline),
                              backgroundColor: AppColors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                            ),
                            child: const Text(
                              'Pertahankan Isian',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: FilledButton(
                            key: const Key('cod-terapkan-data-button'),
                            onPressed: enabled ? onTerapkanData : null,
                            style: FilledButton.styleFrom(
                              minimumSize: const Size(0, 40),
                              backgroundColor: AppColors.primary,
                            ),
                            child: const Text(
                              'Terapkan Data',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ] else if (terpilih == null) ...[
            _TombolBukaDaftar(
              enabled: enabled,
              onTap: onBukaDaftar,
            ),
            if (fieldErrors['no_hp_pemesan'] != null) ...[
              const SizedBox(height: 6),
              Text(
                fieldErrors['no_hp_pemesan']!,
                key: const Key('cod-error-pilih-pelanggan'),
                style: const TextStyle(fontSize: 12, color: AppColors.danger),
              ),
            ],
          ] else
            _PelangganTerpilihCard(
              pelanggan: terpilih,
              enabled: enabled,
              onGanti: onBukaDaftar,
            ),
          if (modeBaru || terpilih != null) ...[
            const SizedBox(height: 12),
            TextField(
              key: const Key('cod-nama-field'),
              controller: namaController,
              enabled: enabled,
              textInputAction: TextInputAction.next,
              onChanged: (_) => controller.onNamaChanged(),
              decoration: InputDecoration(
                labelText: 'Nama Pemesan *',
                hintText: 'Contoh: Ibu Siti / Pak Budi',
                prefixIcon: const Icon(Icons.person_outline),
                errorText: fieldErrors['nama_pemesan'],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              key: const Key('cod-alamat-field'),
              controller: alamatController,
              enabled: enabled,
              minLines: 2,
              maxLines: 3,
              keyboardType: TextInputType.streetAddress,
              onChanged: (_) => controller.onAlamatChanged(),
              decoration: InputDecoration(
                labelText: 'Alamat Lengkap Pengantaran *',
                hintText:
                    'Contoh: Jl. Merpati No. 12, RT 02/RW 04 (Depan Musholla)',
                prefixIcon: const Icon(Icons.location_on_outlined),
                alignLabelWithHint: true,
                errorText: fieldErrors['alamat_antar'],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              key: const Key('cod-lokasi-field'),
              controller: lokasiController,
              enabled: enabled,
              keyboardType: TextInputType.url,
              onChanged: (_) => controller.onLokasiChanged(),
              decoration: InputDecoration(
                labelText: 'Lokasi Google Maps (opsional)',
                hintText: 'Tempel tautan dari "Bagikan Lokasi" WhatsApp',
                helperText: 'Membantu kurir menemukan alamat.',
                prefixIcon: const Icon(Icons.map_outlined),
                errorText: fieldErrors['lokasi_antar'],
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _ModePelangganToggle extends StatelessWidget {
  const _ModePelangganToggle({
    required this.mode,
    required this.enabled,
    required this.onPilih,
  });

  final ModeInputPelanggan mode;
  final bool enabled;
  final ValueChanged<ModeInputPelanggan> onPilih;

  @override
  Widget build(BuildContext context) {
    Widget tombol(ModeInputPelanggan nilai, String label, IconData ikon) {
      final aktif = mode == nilai;
      return Expanded(
        child: Material(
          color: aktif ? AppColors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          elevation: aktif ? 1 : 0,
          child: InkWell(
            key: Key('cod-mode-${nilai.name}'),
            borderRadius: BorderRadius.circular(10),
            onTap: enabled ? () => onPilih(nilai) : null,
            child: SizedBox(
              height: 44,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    ikon,
                    size: 18,
                    color: aktif ? AppColors.primary : AppColors.muted,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: aktif ? AppColors.primary : AppColors.muted,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: AppColors.surfaceLow,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          tombol(
            ModeInputPelanggan.daftar,
            'Pilih Pelanggan',
            Icons.people_alt_outlined,
          ),
          const SizedBox(width: 4),
          tombol(
            ModeInputPelanggan.baru,
            'Pelanggan Baru',
            Icons.person_add_alt_1_outlined,
          ),
        ],
      ),
    );
  }
}

class _TombolBukaDaftar extends StatelessWidget {
  const _TombolBukaDaftar({required this.enabled, required this.onTap});

  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      key: const Key('cod-buka-daftar-pelanggan'),
      onPressed: enabled ? onTap : null,
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(double.infinity, 52),
        foregroundColor: AppColors.muted,
        side: const BorderSide(color: AppColors.line),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        padding: const EdgeInsets.symmetric(horizontal: 14),
      ),
      child: const Row(
        children: [
          Icon(Icons.search, size: 20),
          SizedBox(width: 10),
          Expanded(
            child: Text(
              'Cari & pilih pelanggan tersimpan…',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
            ),
          ),
          Icon(Icons.chevron_right, size: 20),
        ],
      ),
    );
  }
}

class _PelangganTerpilihCard extends StatelessWidget {
  const _PelangganTerpilihCard({
    required this.pelanggan,
    required this.enabled,
    required this.onGanti,
  });

  final PelangganDaftarItem pelanggan;
  final bool enabled;
  final VoidCallback onGanti;

  @override
  Widget build(BuildContext context) {
    final inisial = pelanggan.nama.isEmpty
        ? '?'
        : pelanggan.nama.substring(0, 1).toUpperCase();

    return Container(
      key: const Key('cod-pelanggan-terpilih'),
      padding: const EdgeInsets.fromLTRB(12, 10, 4, 10),
      decoration: BoxDecoration(
        color: AppColors.primarySoft,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 18,
            backgroundColor: AppColors.white,
            child: Text(
              inisial,
              style: const TextStyle(
                fontWeight: FontWeight.w700,
                color: AppColors.primary,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  pelanggan.nama,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.ink,
                  ),
                ),
                Text(
                  formatNomorTampil(pelanggan.noHp),
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          TextButton(
            key: const Key('cod-ganti-pelanggan'),
            onPressed: enabled ? onGanti : null,
            child: const Text('Ganti'),
          ),
        ],
      ),
    );
  }
}

/// Panel bawah berisi daftar semua pelanggan tersimpan. Menutup dengan [PelangganDaftarItem]
/// yang dipilih, atau [tambahBaru] bila kasir ingin mengetik pelanggan baru.
class _DaftarPelangganSheet extends StatefulWidget {
  const _DaftarPelangganSheet({required this.controller});

  static const String tambahBaru = 'tambah-baru';

  final DaftarPelangganController controller;

  @override
  State<_DaftarPelangganSheet> createState() => _DaftarPelangganSheetState();
}

class _DaftarPelangganSheetState extends State<_DaftarPelangganSheet> {
  @override
  void initState() {
    super.initState();
    widget.controller.muatAwal();
  }

  @override
  void dispose() {
    widget.controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final tinggi = MediaQuery.sizeOf(context).height * 0.85;

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SizedBox(
        height: tinggi,
        child: ListenableBuilder(
          listenable: widget.controller,
          builder: (context, _) {
            final daftar = widget.controller;

            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 16, 8, 4),
                  child: Row(
                    children: [
                      const Expanded(
                        child: Text(
                          'Pilih Pelanggan',
                          style: TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                            color: AppColors.deep,
                          ),
                        ),
                      ),
                      IconButton(
                        tooltip: 'Tutup',
                        onPressed: () => Navigator.of(context).pop(),
                        icon: const Icon(Icons.close),
                      ),
                    ],
                  ),
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 16),
                  child: Text(
                    'Semua pelanggan tersimpan dari seluruh cabang.',
                    style: TextStyle(fontSize: 12, color: AppColors.muted),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: TextField(
                    key: const Key('cod-cari-pelanggan-field'),
                    onChanged: daftar.ubahCari,
                    textInputAction: TextInputAction.search,
                    decoration: const InputDecoration(
                      hintText: 'Cari nama atau nomor HP…',
                      prefixIcon: Icon(Icons.search),
                    ),
                  ),
                ),
                Expanded(child: _isiDaftar(context, daftar)),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _isiDaftar(BuildContext context, DaftarPelangganController daftar) {
    if (daftar.items.isEmpty && daftar.isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppColors.primary),
      );
    }

    if (daftar.items.isEmpty && daftar.error != null) {
      return _PesanDaftar(
        key: const Key('cod-daftar-pelanggan-error'),
        pesan: daftar.error!,
        labelTombol: 'Coba Lagi',
        ikonTombol: Icons.refresh,
        onTombol: daftar.muatAwal,
      );
    }

    if (daftar.items.isEmpty) {
      return _PesanDaftar(
        key: const Key('cod-daftar-pelanggan-kosong'),
        pesan: daftar.cari.isEmpty
            ? 'Belum ada pelanggan tersimpan.'
            : 'Tidak ada pelanggan yang cocok dengan pencarian.',
        labelTombol: 'Tambah Pelanggan Baru',
        ikonTombol: Icons.person_add_alt_1_outlined,
        onTombol: () =>
            Navigator.of(context).pop(_DaftarPelangganSheet.tambahBaru),
      );
    }

    final adaFooter = daftar.adaBerikutnya || daftar.error != null;

    return ListView.separated(
      key: const Key('cod-daftar-pelanggan'),
      padding: const EdgeInsets.only(bottom: 16),
      itemCount: daftar.items.length + (adaFooter ? 1 : 0),
      separatorBuilder: (_, _) =>
          const Divider(height: 1, color: AppColors.line),
      itemBuilder: (context, index) {
        if (index == daftar.items.length) {
          return Padding(
            padding: const EdgeInsets.all(12),
            child: Center(
              child: daftar.isLoading
                  ? const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : TextButton(
                      key: const Key('cod-muat-lebih-banyak'),
                      onPressed: daftar.muatLagi,
                      child: Text(
                        daftar.error != null
                            ? 'Gagal memuat. Coba lagi'
                            : 'Muat lebih banyak',
                      ),
                    ),
            ),
          );
        }

        final item = daftar.items[index];
        final keterangan = item.alamat.isEmpty
            ? formatNomorTampil(item.noHp)
            : '${formatNomorTampil(item.noHp)} · ${item.alamat}';

        return InkWell(
          key: Key('cod-pelanggan-item-${item.id}'),
          onTap: () => Navigator.of(context).pop(item),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.nama,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  keterangan,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _PesanDaftar extends StatelessWidget {
  const _PesanDaftar({
    super.key,
    required this.pesan,
    required this.labelTombol,
    required this.ikonTombol,
    required this.onTombol,
  });

  final String pesan;
  final String labelTombol;
  final IconData ikonTombol;
  final VoidCallback onTombol;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            pesan,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 13, color: AppColors.muted),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: onTombol,
            icon: Icon(ikonTombol, size: 18),
            label: Text(labelTombol),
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

class _ProdukCodCard extends StatelessWidget {
  const _ProdukCodCard({
    required this.produk,
    required this.jumlah,
    required this.enabled,
    required this.onChanged,
  });

  final KatalogProdukCod produk;
  final int jumlah;
  final bool enabled;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final isSelected = jumlah > 0;

    return Container(
      key: Key('cod-produk-card-${produk.produk}'),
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
                      '${formatRupiah(produk.hargaCod)} / galon',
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
                key: Key('cod-kurang-${produk.produk}'),
                icon: Icons.remove,
                tooltip: 'Kurangi ${produk.nama}',
                onPressed: enabled && jumlah > 0 ? () => onChanged(-1) : null,
              ),
              SizedBox(
                width: 48,
                child: Text(
                  '$jumlah',
                  key: Key('cod-jumlah-${produk.produk}'),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              _StepperButton(
                key: Key('cod-tambah-${produk.produk}'),
                icon: Icons.add,
                tooltip: 'Tambah ${produk.nama}',
                onPressed: enabled ? () => onChanged(1) : null,
              ),
              const Spacer(),
              _QuickAddChip(
                key: Key('cod-pintasan-1-${produk.produk}'),
                label: '+1',
                onTap: enabled ? () => onChanged(1) : null,
              ),
              const SizedBox(width: 6),
              _QuickAddChip(
                key: Key('cod-pintasan-5-${produk.produk}'),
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

class _RingkasanCodCard extends StatelessWidget {
  const _RingkasanCodCard({required this.controller});

  final CodManualController controller;

  @override
  Widget build(BuildContext context) {
    final rincian = controller.rincianTerpilih;

    return Container(
      key: const Key('cod-ringkasan-card'),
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
                  'Ringkasan Pesanan COD',
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.deep,
                  ),
                ),
              ),
              Text(
                '${controller.totalGalon} / ${CodManualController.maxTotalGalon} galon',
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
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Total Estimasi',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: AppColors.deep,
                      ),
                    ),
                    Text(
                      'COD: dibayar saat diantar kurir',
                      style: TextStyle(
                        fontSize: 11,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                ),
              ),
              Text(
                formatRupiah(controller.estimasiTotalHarga),
                key: const Key('cod-estimasi-total'),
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

class _MetodePembayaranCodCard extends StatelessWidget {
  const _MetodePembayaranCodCard({
    required this.selected,
    required this.enabled,
    required this.onSelect,
    this.errorText,
  });

  final MetodePembayaranCod selected;
  final bool enabled;
  final ValueChanged<MetodePembayaranCod> onSelect;
  final String? errorText;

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
                key: const Key('cod-metode-tunai'),
                label: 'Tunai',
                icon: Icons.payments_outlined,
                selected: selected == MetodePembayaranCod.tunai,
                enabled: enabled,
                onTap: () => onSelect(MetodePembayaranCod.tunai),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _MetodeButton(
                key: const Key('cod-metode-qr'),
                label: 'QRIS',
                icon: Icons.qr_code_2_rounded,
                selected: selected == MetodePembayaranCod.qr,
                enabled: enabled,
                onTap: () => onSelect(MetodePembayaranCod.qr),
              ),
            ),
          ],
        ),
        if (errorText != null) ...[
          const SizedBox(height: 6),
          Text(
            errorText!,
            style: const TextStyle(
              fontSize: 12,
              color: AppColors.danger,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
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

class _KonfirmasiPesananCard extends StatelessWidget {
  const _KonfirmasiPesananCard({
    required this.pesanan,
    required this.onDismiss,
  });

  final CodPesananResult pesanan;
  final VoidCallback onDismiss;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('cod-konfirmasi-card'),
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
                  'Pesanan #COD-${pesanan.id} Dibuat',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppColors.success,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: AppColors.infoSoft,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  pesanan.statusLabel,
                  key: const Key('cod-konfirmasi-status'),
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: AppColors.info,
                  ),
                ),
              ),
              IconButton(
                key: const Key('cod-tutup-konfirmasi'),
                tooltip: 'Tutup konfirmasi',
                icon: const Icon(
                  Icons.close,
                  size: 18,
                  color: AppColors.success,
                ),
                onPressed: onDismiss,
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${pesanan.namaPemesan} • ${pesanan.noHpPemesan}',
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            pesanan.alamatAntar,
            style: const TextStyle(fontSize: 12, color: AppColors.muted),
          ),
          const SizedBox(height: 8),
          for (final item in pesanan.items)
            Text(
              '• ${item.nama} × ${item.jumlah} (${formatRupiah(item.subtotal)})',
              style: const TextStyle(fontSize: 13, color: AppColors.ink),
            ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${pesanan.metodeBayarLabel} • ${pesanan.statusLabel}',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppColors.deep,
                ),
              ),
              Text(
                formatRupiah(pesanan.totalHarga),
                key: const Key('cod-konfirmasi-total'),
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

class _LoadingKatalogCard extends StatelessWidget {
  const _LoadingKatalogCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      key: const Key('cod-loading-card'),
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
            'Memuat katalog harga COD dari server…',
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
      key: const Key('cod-katalog-error-card'),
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
            key: const Key('cod-retry-katalog'),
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
      key: const Key('cod-katalog-empty-card'),
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: [
          const Icon(
            Icons.inventory_2_outlined,
            color: AppColors.muted,
            size: 36,
          ),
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

enum _BannerTone {
  info,
  success,
  warning,
  danger,
}

class _InlineBanner extends StatelessWidget {
  const _InlineBanner({
    super.key,
    required this.message,
    required this.tone,
  });

  final String message;
  final _BannerTone tone;

  @override
  Widget build(BuildContext context) {
    final (bg, fg, icon) = switch (tone) {
      _BannerTone.info => (
          AppColors.infoSoft,
          AppColors.info,
          Icons.info_outline,
        ),
      _BannerTone.success => (
          AppColors.successSoft,
          AppColors.success,
          Icons.check_circle_outline,
        ),
      _BannerTone.warning => (
          AppColors.warningSoft,
          AppColors.warning,
          Icons.wifi_off_rounded,
        ),
      _BannerTone.danger => (
          AppColors.dangerSoft,
          AppColors.danger,
          Icons.error_outline,
        ),
    };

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
