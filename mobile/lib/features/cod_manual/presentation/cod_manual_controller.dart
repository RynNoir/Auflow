import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/cod_manual_repository.dart';
import '../domain/cod_pesanan.dart';
import 'daftar_pelanggan_controller.dart';

/// Hasil aksi pencarian pelanggan agar tampilan bisa memutuskan pengisian field.
class LookupApplyDecision {
  const LookupApplyDecision({
    this.autoFilledPelanggan,
  });

  /// Terisi bila form nama & alamat sebelumnya kosong sehingga otomatis diisi.
  final PelangganLookup? autoFilledPelanggan;
}

/// Controller form input pesanan COD manual untuk Kasir Android (US-25).
class CodManualController extends ChangeNotifier {
  CodManualController({
    required CodManualRepository repository,
    required Future<void> Function([String? notice]) onSessionExpired,
  })  : _repository = repository,
        _onSessionExpired = onSessionExpired;

  /// Batas maksimal total galon per pesanan staf, sama dengan `KeranjangService::MAKSIMAL_STAF`.
  static const int maxTotalGalon = 500;

  /// Pesan saat mode daftar dipakai tetapi belum ada pelanggan yang dipilih (sama dengan web).
  static const String pesanPilihPelanggan =
      'Pilih pelanggan dari daftar, atau pilih Pelanggan Baru.';

  final CodManualRepository _repository;
  final Future<void> Function([String? notice]) _onSessionExpired;

  List<KatalogProdukCod> _katalog = const [];
  final Map<String, int> _keranjang = {};
  MetodePembayaranCod _metodeBayar = MetodePembayaranCod.tunai;

  bool _isLoadingKatalog = false;
  bool _katalogLoaded = false;
  bool _isLookingUpPelanggan = false;
  bool _isSubmitting = false;

  String? _katalogError;
  String? _lookupError;
  String? _submitError;
  bool _isAmbiguousNetworkError = false;
  Map<String, String> _fieldErrors = const {};

  ModeInputPelanggan _modePelanggan = ModeInputPelanggan.daftar;
  PelangganDaftarItem? _pelangganTerpilih;
  StatusLookupPelanggan _statusPelanggan = StatusLookupPelanggan.idle;
  PelangganLookup? _pendingConfirmationPelanggan;
  String? _lastLookedUpRawPhone;
  CodPesananResult? _pesananTerakhir;

  List<KatalogProdukCod> get katalog => _katalog;
  MetodePembayaranCod get metodeBayar => _metodeBayar;
  bool get isLoadingKatalog => _isLoadingKatalog;
  bool get katalogLoaded => _katalogLoaded;
  bool get isLookingUpPelanggan => _isLookingUpPelanggan;
  bool get isSubmitting => _isSubmitting;

  String? get katalogError => _katalogError;
  String? get lookupError => _lookupError;
  String? get submitError => _submitError;
  bool get isAmbiguousNetworkError => _isAmbiguousNetworkError;
  Map<String, String> get fieldErrors => _fieldErrors;

  ModeInputPelanggan get modePelanggan => _modePelanggan;
  PelangganDaftarItem? get pelangganTerpilih => _pelangganTerpilih;
  StatusLookupPelanggan get statusPelanggan => _statusPelanggan;
  PelangganLookup? get pendingConfirmationPelanggan =>
      _pendingConfirmationPelanggan;
  CodPesananResult? get pesananTerakhir => _pesananTerakhir;

  int jumlahProduk(String kode) => _keranjang[kode] ?? 0;

  int get totalGalon {
    var total = 0;
    for (final qty in _keranjang.values) {
      total += qty;
    }
    return total;
  }

  /// Estimasi total harga COD berdasarkan `harga_cod` dari katalog server.
  int get estimasiTotalHarga {
    var total = 0;
    for (final produk in _katalog) {
      total += jumlahProduk(produk.produk) * produk.hargaCod;
    }
    return total;
  }

  List<({KatalogProdukCod produk, int jumlah, int subtotal})>
      get rincianTerpilih {
    final hasil = <({KatalogProdukCod produk, int jumlah, int subtotal})>[];
    for (final produk in _katalog) {
      final qty = jumlahProduk(produk.produk);
      if (qty > 0) {
        hasil.add((
          produk: produk,
          jumlah: qty,
          subtotal: qty * produk.hargaCod,
        ));
      }
    }
    return hasil;
  }

  /// Muat katalog produk dari backend (`GET /api/v1/katalog`).
  Future<void> loadKatalog() async {
    if (_isLoadingKatalog) {
      return;
    }

    _isLoadingKatalog = true;
    _katalogError = null;
    notifyListeners();

    try {
      final items = await _repository.fetchKatalog();
      _katalog = items;
      _katalogLoaded = true;
      _resetKeranjangKeDefault();
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return;
      }
      _katalogError = e.message;
    } finally {
      _isLoadingKatalog = false;
      notifyListeners();
    }
  }

  void ubahJumlah(String kode, int delta) {
    final current = jumlahProduk(kode);
    final nextRaw = current + delta;
    if (nextRaw < 0) {
      _keranjang[kode] = 0;
      notifyListeners();
      return;
    }

    final totalLain = totalGalon - current;
    final sisaBatas = maxTotalGalon - totalLain;
    if (sisaBatas <= 0 && delta > 0) {
      _submitError = 'Jumlah galon maksimal $maxTotalGalon per pesanan.';
      _isAmbiguousNetworkError = false;
      notifyListeners();
      return;
    }

    final clamped = nextRaw > sisaBatas ? sisaBatas : nextRaw;
    _keranjang[kode] = clamped;

    if (nextRaw > sisaBatas) {
      _submitError = 'Jumlah galon maksimal $maxTotalGalon per pesanan.';
      _isAmbiguousNetworkError = false;
    } else if (_submitError != null && !_isAmbiguousNetworkError) {
      _submitError = null;
    }

    _clearFieldError('items');
    notifyListeners();
  }

  void pilihMetode(MetodePembayaranCod metode) {
    if (_metodeBayar == metode) {
      return;
    }
    _metodeBayar = metode;
    _clearFieldError('metode_bayar');
    notifyListeners();
  }

  /// Panel daftar pelanggan memakai repository dan penanganan sesi yang sama dengan form ini.
  DaftarPelangganController buatDaftarPelangganController() {
    return DaftarPelangganController(
      repository: _repository,
      onSessionExpired: _onSessionExpired,
    );
  }

  /// Ganti cara mengisi pelanggan. Mengembalikan `true` bila mode berubah, supaya halaman
  /// mengosongkan kolom nomor, nama, dan alamat.
  bool pilihModePelanggan(ModeInputPelanggan mode) {
    if (_modePelanggan == mode) {
      return false;
    }
    _modePelanggan = mode;
    _kosongkanPelanggan();
    notifyListeners();
    return true;
  }

  /// Tandai pelanggan yang dipilih dari daftar; halaman mengisi kolom dari [item].
  void pilihPelanggan(PelangganDaftarItem item) {
    _modePelanggan = ModeInputPelanggan.daftar;
    _kosongkanPelanggan();
    _pelangganTerpilih = item;
    notifyListeners();
  }

  void _kosongkanPelanggan() {
    _pelangganTerpilih = null;
    _statusPelanggan = StatusLookupPelanggan.idle;
    _pendingConfirmationPelanggan = null;
    _lastLookedUpRawPhone = null;
    _lookupError = null;
    _clearFieldError('no_hp_pemesan');
    _clearFieldError('nama_pemesan');
    _clearFieldError('alamat_antar');
  }

  void onNoHpChanged(String currentText) {
    if (_lastLookedUpRawPhone != currentText.trim()) {
      _statusPelanggan = StatusLookupPelanggan.idle;
      _pendingConfirmationPelanggan = null;
      _lookupError = null;
    }
    _clearFieldError('no_hp_pemesan');
    notifyListeners();
  }

  void onNamaChanged() {
    if (_fieldErrors.containsKey('nama_pemesan')) {
      _clearFieldError('nama_pemesan');
      notifyListeners();
    }
  }

  void onAlamatChanged() {
    if (_fieldErrors.containsKey('alamat_antar')) {
      _clearFieldError('alamat_antar');
      notifyListeners();
    }
  }

  void onLokasiChanged() {
    if (_fieldErrors.containsKey('lokasi_antar')) {
      _clearFieldError('lokasi_antar');
      notifyListeners();
    }
  }

  /// Cari pelanggan dari `GET /api/v1/pelanggan?no_hp=...`.
  ///
  /// - Jika [hanyaJikaBerubah] true (pemicu blur/keluar fokus), tidak mengulang
  ///   pencarian bila nomor sama dengan yang baru saja dicari atau formatnya belum lengkap.
  /// - Jika tidak ditemukan, nama dan alamat yang sudah diketik tetap dipertahankan.
  /// - Jika ditemukan dan kasir belum mengisi nama maupun alamat, langsung terisi.
  /// - Jika ditemukan dan kasir sudah mengetik nama atau alamat yang berbeda,
  ///   data disimpan di [pendingConfirmationPelanggan] agar tidak menimpa tanpa konfirmasi.
  Future<LookupApplyDecision> cariPelanggan({
    required String noHp,
    required String currentNama,
    required String currentAlamat,
    bool hanyaJikaBerubah = false,
  }) async {
    final trimmedPhone = noHp.trim();

    if (trimmedPhone.isEmpty) {
      if (!hanyaJikaBerubah) {
        _setFieldError(
          'no_hp_pemesan',
          'Nomor telepon / WhatsApp pemesan wajib diisi.',
        );
        notifyListeners();
      }
      return const LookupApplyDecision();
    }

    if (!PhoneFormatValidator.isValid(trimmedPhone)) {
      if (!hanyaJikaBerubah) {
        _setFieldError(
          'no_hp_pemesan',
          PhoneFormatValidator.invalidFormatMessage,
        );
        notifyListeners();
      }
      return const LookupApplyDecision();
    }

    if (hanyaJikaBerubah && _lastLookedUpRawPhone == trimmedPhone) {
      return const LookupApplyDecision();
    }

    if (_isLookingUpPelanggan) {
      return const LookupApplyDecision();
    }

    _isLookingUpPelanggan = true;
    _lookupError = null;
    _pendingConfirmationPelanggan = null;
    _clearFieldError('no_hp_pemesan');
    notifyListeners();

    try {
      final ditemukan = await _repository.cariPelanggan(trimmedPhone);
      _lastLookedUpRawPhone = trimmedPhone;

      if (ditemukan == null) {
        _statusPelanggan = StatusLookupPelanggan.baru;
        return const LookupApplyDecision();
      }

      _statusPelanggan = StatusLookupPelanggan.ditemukan;

      final trimmedNama = currentNama.trim();
      final trimmedAlamat = currentAlamat.trim();
      final sudahAdaIsian =
          trimmedNama.isNotEmpty || trimmedAlamat.isNotEmpty;
      final samaPersis = trimmedNama == ditemukan.nama &&
          trimmedAlamat == ditemukan.alamat;

      if (!sudahAdaIsian || samaPersis) {
        _clearFieldError('nama_pemesan');
        _clearFieldError('alamat_antar');
        return LookupApplyDecision(autoFilledPelanggan: ditemukan);
      }

      _pendingConfirmationPelanggan = ditemukan;
      return const LookupApplyDecision();
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return const LookupApplyDecision();
      }

      final hpError = e.fieldErrors['no_hp'];
      if (hpError != null) {
        _setFieldError('no_hp_pemesan', hpError);
      } else {
        _lookupError = e.message;
      }
      return const LookupApplyDecision();
    } finally {
      _isLookingUpPelanggan = false;
      notifyListeners();
    }
  }

  /// Terapkan data pelanggan tersimpan setelah kasir mengonfirmasi penimpaan.
  PelangganLookup? terapkanKonfirmasiPelanggan() {
    final data = _pendingConfirmationPelanggan;
    if (data == null) {
      return null;
    }
    _pendingConfirmationPelanggan = null;
    _clearFieldError('nama_pemesan');
    _clearFieldError('alamat_antar');
    notifyListeners();
    return data;
  }

  /// Batalkan penimpaan agar isian yang sudah diketik kasir tetap dipertahankan.
  void tolakKonfirmasiPelanggan() {
    if (_pendingConfirmationPelanggan != null) {
      _pendingConfirmationPelanggan = null;
      notifyListeners();
    }
  }

  void tutupKonfirmasi() {
    if (_pesananTerakhir != null) {
      _pesananTerakhir = null;
      notifyListeners();
    }
  }

  /// Validasi dan kirim pesanan COD manual ke `POST /api/v1/transaksi/cod`.
  ///
  /// Tidak pernah retry otomatis bila timeout/jaringan terputus (`statusCode == null`).
  Future<bool> simpan({
    required String namaPemesan,
    required String noHpPemesan,
    required String alamatAntar,
    String lokasiAntar = '',
  }) async {
    if (_isSubmitting) {
      return false;
    }

    final trimmedNama = namaPemesan.trim();
    final trimmedPhone = noHpPemesan.trim();
    final trimmedAlamat = alamatAntar.trim();
    final trimmedLokasi = lokasiAntar.trim();

    final errors = <String, String>{};
    final belumPilihPelanggan = _modePelanggan == ModeInputPelanggan.daftar &&
        _pelangganTerpilih == null;
    if (belumPilihPelanggan) {
      errors['no_hp_pemesan'] = pesanPilihPelanggan;
    } else if (trimmedPhone.isEmpty) {
      errors['no_hp_pemesan'] =
          'Nomor telepon / WhatsApp pemesan wajib diisi.';
    } else if (!PhoneFormatValidator.isValid(trimmedPhone)) {
      errors['no_hp_pemesan'] = PhoneFormatValidator.invalidFormatMessage;
    }

    // Kolom nama dan alamat baru tampil setelah pelanggan dipilih dari daftar.
    if (!belumPilihPelanggan) {
      if (trimmedNama.isEmpty) {
        errors['nama_pemesan'] = 'Nama pemesan wajib diisi.';
      } else if (trimmedNama.length < 2) {
        errors['nama_pemesan'] = 'Nama pemesan minimal 2 karakter.';
      } else if (trimmedNama.length > 100) {
        errors['nama_pemesan'] = 'Nama pemesan maksimal 100 karakter.';
      }

      if (trimmedAlamat.isEmpty) {
        errors['alamat_antar'] = 'Alamat pengantaran wajib diisi.';
      } else if (trimmedAlamat.length < 5) {
        errors['alamat_antar'] = 'Alamat pengantaran minimal 5 karakter.';
      } else if (trimmedAlamat.length > 500) {
        errors['alamat_antar'] = 'Alamat pengantaran maksimal 500 karakter.';
      }

      if (trimmedLokasi.length > 500) {
        errors['lokasi_antar'] = 'Tautan lokasi maksimal 500 karakter.';
      }
    }

    final total = totalGalon;
    if (total < 1) {
      errors['items'] = 'Pilih minimal 1 galon sebelum menyimpan pesanan.';
    } else if (total > maxTotalGalon) {
      errors['items'] = 'Jumlah galon maksimal $maxTotalGalon per pesanan.';
    }

    if (errors.isNotEmpty) {
      _fieldErrors = errors;
      _submitError = errors['items'] ??
          'Periksa kembali data pemesan dan rincian pesanan.';
      _isAmbiguousNetworkError = false;
      notifyListeners();
      return false;
    }

    final itemsPayload = <Map<String, Object>>[];
    for (final produk in _katalog) {
      final qty = jumlahProduk(produk.produk);
      if (qty > 0) {
        itemsPayload.add({
          'produk': produk.produk,
          'jumlah': qty,
        });
      }
    }

    _isSubmitting = true;
    _fieldErrors = const {};
    _submitError = null;
    _isAmbiguousNetworkError = false;
    _pesananTerakhir = null;
    notifyListeners();

    try {
      final hasil = await _repository.simpanCod(
        namaPemesan: trimmedNama,
        noHpPemesan: trimmedPhone,
        alamatAntar: trimmedAlamat,
        lokasiAntar: trimmedLokasi,
        items: itemsPayload,
        metodeBayar: _metodeBayar,
      );

      _pesananTerakhir = hasil;
      _metodeBayar = MetodePembayaranCod.tunai;
      _modePelanggan = ModeInputPelanggan.daftar;
      _pelangganTerpilih = null;
      _statusPelanggan = StatusLookupPelanggan.idle;
      _pendingConfirmationPelanggan = null;
      _lastLookedUpRawPhone = null;
      _lookupError = null;
      _resetKeranjangKeDefault();
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      if (e.isSessionInvalid) {
        await _onSessionExpired(e.message);
        return false;
      }

      if (e.statusCode == null) {
        _isAmbiguousNetworkError = true;
        _submitError =
            'Koneksi terputus atau habis waktu. Pesanan tidak dikirim ulang otomatis. '
            'Silakan cek daftar pesanan di web terlebih dahulu sebelum mencoba lagi '
            'agar tidak tercatat ganda.';
      } else {
        _isAmbiguousNetworkError = false;
        _fieldErrors = Map<String, String>.from(e.fieldErrors);
        _submitError = e.message;
      }
      notifyListeners();
      return false;
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }

  void _resetKeranjangKeDefault() {
    _keranjang.clear();
    for (final produk in _katalog) {
      _keranjang[produk.produk] = 0;
    }
    if (_katalog.any((p) => p.produk == 'isi_ulang')) {
      _keranjang['isi_ulang'] = 1;
    }
  }

  void _setFieldError(String key, String message) {
    final next = Map<String, String>.from(_fieldErrors);
    next[key] = message;
    _fieldErrors = next;
  }

  void _clearFieldError(String key) {
    if (_fieldErrors.containsKey(key)) {
      final next = Map<String, String>.from(_fieldErrors);
      next.remove(key);
      _fieldErrors = next;
    }
  }
}
