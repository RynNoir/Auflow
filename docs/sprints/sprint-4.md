# Sprint 4 — SIGALON

**Sumber:** Form J-01 Sprint Planning dan Sprint Backlog, Sprint ke-4  
**Periode sprint:** 23 November – 6 Desember 2026  
**Tanggal Sprint Planning:** 23 November 2026 · **Anggota hadir:** belum diisi  
**Scrum Master:** Reyhan Dwi Saputra · **Product Owner:** Fikri Adiyofa

## A. Sprint Goal
Menyediakan aplikasi Android bagi kasir dan kurir CV. Aufa agar transaksi, status pengantaran, pembayaran, dan canvassing tercatat langsung dari lapangan, lalu memastikan seluruh alur web dan mobile siap diuji di cabang pilot.

## B. Sprint Backlog

| Kode US | Judul user story | Acceptance criteria (ringkas) | Prioritas | SP | PIC utama |
|---|---|---|---|---:|---|
| US-33 | Kasir/Admin Cabang memakai data pelanggan tersimpan untuk COD manual | **(tambahan Desember 2026)** Kasir/Admin Cabang mencari pelanggan lewat nomor HP lengkap, lalu nama dan alamat terisi otomatis; nomor yang belum ada bisa disimpan sebagai pelanggan baru; pendaftaran (nomor HP atau Google) dengan nomor yang sama melanjutkan data itu tanpa duplikat, sedangkan nomor yang sudah punya akun tetap ditolak; alamat dan riwayat lama baru tampil setelah staf mencocokkan kode yang dikirim pelanggan lewat WhatsApp *(diganti 29 Des 2026: pesanan yang dicatat staf tidak pernah tampil di akun pelanggan, lihat "US-33 (revisi)")*; walk-in tetap tanpa data pelanggan | Must | 5 | Reyhan |
| US-23 | Login staf (kasir/kurir) di aplikasi Android | Login dengan akun staf; token tersimpan aman; role selain kasir/kurir dan akun nonaktif ditolak; menu menyesuaikan role | Must | 2 | Velisa |
| US-24 | Kasir mencatat transaksi walk-in & galon baru di aplikasi | Form item (isi ulang/galon baru), jumlah, metode bayar; tanpa data pelanggan; total dari backend; transaksi tampil di dashboard web cabang | Must | 3 | Shalwa |
| US-25 | Kasir mencatat pesanan COD manual di aplikasi | Form nama pemesan, no HP, alamat, jumlah galon, metode bayar; status awal "diproses"; pesanan tampil di web | Must | 3 | Nurul |
| US-26 | Kurir melihat daftar tugas pengiriman | Kurir hanya melihat tugas yang ditugaskan kepadanya; tampil alamat, jumlah galon, metode bayar, dan status (teks + badge) | Must | 3 | Fikri |
| US-27 | Kurir memperbarui status & mengonfirmasi pembayaran | Status berubah berurutan: diproses, dijemput, diantar, selesai; saat selesai kurir mengonfirmasi pembayaran tunai atau bukti bayar QR; perubahan tercatat di RIWAYAT_STATUS dan terlihat di web & linimasa pelanggan; **(tambahan keputusan PO 20 Nov 2026)** Admin Cabang memantau kurir cabangnya di web: status kurir (sedang bertugas/bebas), tugas aktif, aktivitas terakhir, dan peringatan untuk pesanan yang berstatus Diantar lebih dari 60 menit | Must | 3 | Shalwa |
| US-28 | Kurir mencatat & memperbaiki penjualan canvassing | Form jumlah galon & metode bayar (tunai/QR, gambar QR ditampilkan); tanpa data pelanggan; tersimpan "menunggu_verifikasi"; catatan yang ditolak dapat diperbaiki lalu kembali "menunggu_verifikasi" | Must | 3 | Velisa |
| US-32 | Kasir memverifikasi canvassing & menugaskan kurir di aplikasi | Kasir dapat menerima/menolak (dengan alasan) catatan canvassing dan memilih kurir aktif untuk pesanan COD dari aplikasi; hasil sama dengan versi web | Should | 2 | Reyhan |
| US-29 | Uji integrasi web dan mobile | Data dari aplikasi muncul di dashboard, linimasa & laporan web; skenario prioritas Dokumentasi v1.1 lulus; UAT bersama cabang pilot; bug tercatat dan diperbaiki | Should | 2 | Reyhan |

**Total story point terpilih:** 26 · **Kapasitas/velocity acuan:** 21 SP (sementara, dari rencana Sprint 3; ganti dengan velocity aktual setelah Sprint 3 selesai) · **Selisih:** -5 SP (US-33 ditambahkan di luar rencana awal)

## C. Breakdown task

| No | Kode US | Uraian task | Estimasi (jam) | PIC | Status awal |
|---:|---|---|---:|---|---|
| 1 | US-33 | Aturan sinkron pelanggan lewat nomor HP (simpan oleh staf, daftar, Google) | 4 | Reyhan | To Do |
| 2 | US-33 | Cari dan simpan pelanggan di form COD manual | 3 | Reyhan | To Do |
| 3 | US-33 | Kode WhatsApp pelanggan dan konfirmasi oleh staf | 3 | Reyhan | To Do |
| 4 | US-33 | Feature test sinkron, privasi, dan akses | 2 | Reyhan | To Do |
| 5 | US-23 | Setup project Flutter, struktur folder & koneksi ke API Laravel | 3 | Fikri | To Do |
| 6 | US-23 | Halaman login + simpan token aman + arahkan menu per role (kasir/kurir) | 3 | Velisa | To Do |
| 7 | US-24 | Buat UI form walk-in (item isi ulang/galon baru, jumlah, metode bayar) | 2 | Nurul | To Do |
| 8 | US-24 | Integrasi form walk-in ke endpoint simpan transaksi | 3 | Shalwa | To Do |
| 9 | US-25 | Buat UI form COD manual (nama pemesan, no HP, alamat, jumlah, metode bayar) | 3 | Nurul | To Do |
| 10 | US-25 | Integrasi form COD ke endpoint & tampilkan hasil/error | 2 | Reyhan | To Do |
| 11 | US-26 | Endpoint API daftar tugas pengiriman milik kurir login (Laravel) | 3 | Fikri | To Do |
| 12 | US-26 | Buat UI daftar tugas dengan label status teks + badge | 3 | Velisa | To Do |
| 13 | US-27 | API ubah status berurutan, RIWAYAT_STATUS, dan notifikasi | 2 | Shalwa | To Do |
| 14 | US-27 | Tombol status, konfirmasi bayar, dan halaman pantau kurir | 5 | Shalwa | To Do |
| 15 | US-28 | Buat UI form canvassing (jumlah, metode bayar, tampilan gambar QR) | 2 | Nurul | To Do |
| 16 | US-28 | Integrasi canvassing + daftar catatan ditolak & form perbaikan | 3 | Velisa | To Do |
| 17 | US-32 | Endpoint API verifikasi canvassing & penugasan kurir untuk kasir | 2 | Fikri | To Do |
| 18 | US-32 | UI daftar verifikasi canvassing & pilihan kurir di aplikasi kasir | 3 | Reyhan | To Do |
| 19 | US-29 | Susun & jalankan skenario uji end-to-end (aplikasi → dashboard, linimasa, laporan web) | 3 | Reyhan | To Do |
| 20 | US-29 | UAT bersama cabang pilot & perbaikan bug hasil uji | 3 | Fikri | To Do |

**Total estimasi:** 57 jam

## D. Kesepakatan tambahan sprint ini

| No | Hal yang disepakati | PIC |
|---:|---|---|
| 1 | Daily Scrum setiap pagi pukul 08.00 via WhatsApp Group | Seluruh tim |
| 2 | Sprint 4 bergantung pada API Sprint 3 (US-22); jika belum selesai, diselesaikan lebih dulu. Endpoint tugas kurir, ubah status, dan verifikasi dibuat di sprint ini | Fikri |
| 3 | Platform aplikasi: Android saja; iOS di luar ruang lingkup (sudah diputuskan) | Fikri |
| 4 | Kasir adalah peran terpisah dari Admin Cabang pada kolom role (sudah diputuskan) | Reyhan |
| 5 | Fase implementasi/deployment setelah 6 Desember 2026; jadwal menyusul | Reyhan |
| 6 | Scope data tetap 2 cabang pilot | Seluruh tim |

## Dependensi dari Sprint 1–3
- US-33 dikerjakan pertama, karena form COD Android (US-25) memakai data pelanggan yang sama.
- Seluruh story Android bergantung pada API dan token Sanctum dari US-22.
- US-27 dan US-28 bergantung pada service transisi status dan RIWAYAT_STATUS (US-12, US-16).
- US-29 membutuhkan dashboard (US-04/US-05), linimasa (US-13), dan laporan (US-20) yang sudah berjalan.

## Referensi desain
Aplikasi Flutter memakai palet dan font yang sama dengan web (PRD v1.2 §11). Pola form Kasir mengacu `06-admin-transaksi-kasir.jpg`; daftar tugas Kurir memakai kartu tugas, bukan tabel (`docs/DESIGN_SYSTEM.md`, bagian Kurir Android).

## Catatan rekonsiliasi J-01 dengan PRD dan kondisi proyek (25 Oktober 2026)
Bagian ini bukan isi J-01.
- **Lokasi kode Flutter belum ditentukan.** Belum diputuskan apakah dipisah di repository sendiri atau ditaruh di folder dalam repository ini.
- **Versi Android minimum belum ditetapkan** (PRD §16 terbuka no. 6).
- **Flutter SDK belum terpasang** di komputer pengembang yang dipakai sejauh ini. Siapkan sebelum task no. 5.
- **Token dicabut saat akun dinonaktifkan.** PRD §7.J mewajibkannya, jadi US-23 dan US-22 perlu tes untuk kasus ini.

## Catatan untuk PIC story berikutnya
Diperbarui 25 Oktober 2026 dari hasil Sprint 1.

- **Akun uji:** `kasir@sigalon.test` dan `kurir@sigalon.test` dari `php artisan db:seed` bisa dipakai untuk login Android setelah API US-22 tersedia. Kurir sengaja ditolak di website, jadi uji login Kurir hanya lewat aplikasi.
- **Status dan transisi** mengikuti enum `StatusTransaksi` dan service transisi dari US-12. Jangan menulis aturan transisi kedua di endpoint.
- **Harga** dihitung di backend dari `config/sigalon.php`. Aplikasi hanya mengirim jenis item, jumlah, dan metode bayar (AC US-24: total dari backend).
- **Batas cabang:** setiap endpoint harus memakai `cabang_id` milik akun yang login, bukan nilai yang dikirim aplikasi.
- **US-27 (ditambahkan 20 Nov 2026):** PO menyisipkan pantauan harian kurir untuk Admin Cabang ke AC US-27 (rekap per periode ada di US-20). Aktivitas terakhir dan lama status Diantar dibaca dari `riwayat_status`; batas peringatan 60 menit sebaiknya disimpan di `config/auflow.php`, bukan ditulis langsung di kode. Jam penugasan kurir belum tercatat di `riwayat_status` (ERD hanya untuk perubahan status), jadi durasi dihitung mulai dari status Dijemput. Story point belum diubah; tinjau ulang SP dan tambahkan task-nya di Sprint Planning.
- **US-23 (ditambahkan 20 Des 2026):** Proyek Flutter diletakkan di folder `mobile/` dengan arsitektur `lib/core/{config,network,storage,theme}` dan `lib/features/{auth,home}`. Story Android berikutnya (US-24–US-28, US-32) cukup memakai `ApiClient` (dengan bearer token dari `TokenStorage`), `AppColors`/`AppTheme`, serta mengganti placeholder di `StaffHomeShell` (`mobile/lib/features/home/presentation/staff_home_shell.dart`) sesuai tab peran Kasir/Kurir, dan memanggil `authController.handleSessionExpired()` bila endpoint mengembalikan `401`/`403`.
- **US-24 (ditambahkan 21 Des 2026):** `AuthRepository` kini mengekspos getter `apiClient`/`tokenStorage`, dan `AuthController` mengekspos getter `repository` agar fitur lain di `StaffHomeShell` bisa langsung membangun repository masing-masing tanpa duplikasi klien HTTP. Format Rupiah (`formatRupiah`) dan batas `500` galon mengikuti `KeranjangService::MAKSIMAL_STAF`. Saat submit transaksi gagal karena timeout/jaringan putus (`ApiException.statusCode == null`), **jangan retry otomatis** — pertahankan state form dan minta kasir/kurir memeriksa data di web dulu.
- **US-26 (ditambahkan 22 Des 2026, untuk US-27):** Endpoint `GET /api/v1/kurir/tugas?tab=aktif|riwayat` sudah tersedia di `KurirTugasController` (mengembalikan `TransaksiResource` lengkap dengan `items` serta `meta.jumlah_aktif`). Di Flutter, `KurirTugasPage` dan `KurirTugasController` siap diperluas dengan tombol aksi status berurutan serta dialog konfirmasi pembayaran tunai/QR pada US-27.
- **US-28 (ditambahkan 23 Des 2026):** Endpoint `GET /api/v1/kurir/canvassing` (menyertakan `alasan_tolak`, `meta.jumlah_ditolak`, `meta.harga_satuan`, `meta.qr_url`) dan `POST /api/v1/kurir/canvassing/{transaksi}/perbaiki` tersedia di `KurirCanvassingController` menggunakan `CanvassingService`. Modul Flutter `mobile/lib/features/kurir_canvassing/` terhubung ke tab **Canvassing** milik Kurir di `StaffHomeShell`.

## Definition of Done
Mengikuti PRD v1.2 §14.

## Catatan status per story

Tambahkan catatan dengan format:
- **Tanggal:**
- **Story/Task:**
- **Dikerjakan oleh:**
- **Perubahan:**
- **Acceptance criteria yang lulus:**
- **Tes dan hasil:**
- **Yang belum selesai / blocker:**
- **Reviewer:**
- **Status yang diusulkan:**
- **Saran pesan commit (tidak dijalankan):**

### US-33 — Kasir/Admin Cabang memakai data pelanggan tersimpan untuk COD manual
- **Tanggal:** 20 Desember 2026
- **Story/Task:** US-33 task 1–4, branch `feature/US-33-data-pelanggan`
- **Dikerjakan oleh:** Reyhan (PIC) dengan bantuan AI (Claude Code)
- **Keputusan yang dipakai (disetujui Reyhan, 20 Des 2026):**
  - Nomor baru di COD manual otomatis tersimpan. Data milik akun pelanggan tidak diubah oleh staf.
  - Pencarian berlaku untuk semua cabang, tetapi harus memakai nomor HP lengkap.
  - COD manual sebelum US-33 tidak dihubungkan ke data pelanggan.
  - Kode konfirmasi dikirim ke satu nomor WhatsApp admin; Kasir atau Admin Cabang mana pun bisa mengonfirmasi.
- **Perubahan:**
  - `DataPelangganService` memuat semua aturan: cari, simpan dari staf, daftar, pasang nomor (gabung data), dan konfirmasi nomor.
  - Kolom baru `pelanggan`: `disimpan_oleh`, `nomor_dikonfirmasi_pada`, `kode_konfirmasi`.
  - Halaman `cabang.konfirmasi-nomor`, isi otomatis di form COD manual, dan kode konfirmasi di Pesanan Saya.
  - `Transaksi::terlihatOleh()` menentukan pesanan yang boleh dilihat akun; `dipesanOnline()` menggantikan pemeriksaan `pelanggan_id` untuk label Online/Manual.
- **Untuk US-25 (Android):** `GET /api/v1/pelanggan?no_hp=…` mengisi nama dan alamat. `POST /api/v1/transaksi/cod` otomatis menyimpan pelanggan.
- **Acceptance criteria yang lulus (diuji otomatis):** semua AC US-33.
- **Tes dan hasil:** PHPUnit 690/690 (SQLite) dan 62 tes utama di MariaDB 10.4, PHPStan 0 error, Pint lulus, `npm run build` berhasil.
- **Yang belum selesai / blocker:** reviewer belum ditunjuk.
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-33): reuse saved customer data for manual COD and sync accounts by phone`

### US-33 (lanjutan) — Daftar pelanggan di form COD manual
- **Tanggal:** 27 Desember 2026
- **Story/Task:** lanjutan US-33 task 2, branch `feature/US-33-daftar-pelanggan-cod` (dibuat di atas `fix/kasir-login-redirect`)
- **Dikerjakan oleh:** Reyhan (PIC) dengan bantuan AI (Claude Code)
- **Keputusan yang dipakai (Reyhan, disetujui PO Fikri, 27 Des 2026):**
  - Form COD manual punya dua opsi: **Pilih Pelanggan** dari daftar dan **Pelanggan Baru**.
  - Daftar berisi semua pelanggan bernomor HP dari semua cabang, dengan nama, nomor, dan alamat lengkap; dicari lewat nama atau potongan nomor. Ini mengganti aturan lama "hanya lewat nomor HP lengkap".
  - Alamat akun yang nomornya belum dikonfirmasi tetap tidak ditampilkan; daftar memakai nama dan alamat dari pesanan staf terakhir, sama dengan isi otomatis.
  - Langsung untuk web dan Android.
- **Perubahan:**
  - `DataPelangganService::daftar()` (10 per halaman, alamat dihitung untuk satu halaman dalam dua query) dan `nomorLokal()`.
  - Web `kasir.pesanan-cod`: tombol dua opsi, panel modal daftar dengan pencarian dan halaman, kartu pelanggan terpilih dengan tombol Ganti.
  - API `GET /api/v1/pelanggan/daftar?cari=&halaman=` khusus Kasir; Postman diperbarui.
  - Flutter `cod_manual`: tombol dua opsi, bottom sheet daftar (cari dengan jeda, muat lebih banyak), `DaftarPelangganController`.
- **Acceptance criteria yang lulus (diuji otomatis di backend):** daftar lintas cabang, pencarian nama/potongan nomor, halaman, alamat akun belum dikonfirmasi tersembunyi, mode daftar wajib memilih pelanggan, pelanggan terpilih tersimpan tanpa duplikat, API khusus Kasir.
- **Tes dan hasil:** PHPUnit 730/730 (3.178 assertions), PHPStan 0 error, Pint lulus, `npm run build` berhasil. Tes Flutter baru dan tes lama yang disesuaikan (`mobile/test/cod_manual_page_test.dart`, `mobile/test/cod_manual_repository_test.dart`) **belum dijalankan**.
- **Yang belum selesai / blocker:** `flutter analyze` dan `flutter test` belum dijalankan karena Flutter SDK tidak terpasang di laptop pengembang. Belum dicek visual di browser dan perangkat Android. Reviewer belum ditunjuk.
- **Reviewer:** belum ada
- **Status yang diusulkan:** tetap REVIEW setelah tes Flutter lulus
- **Saran pesan commit (tidak dijalankan):** `feat(US-33): add searchable customer list to manual COD on web and Android`

### US-33 (revisi) — Konfirmasi nomor lewat WhatsApp dihapus
- **Tanggal:** 29 Desember 2026
- **Story/Task:** revisi US-33 task 3, branch `feature/US-33-daftar-pelanggan-cod` (dimajukan ke `origin/main` lebih dulu)
- **Dikerjakan oleh:** Reyhan (PIC) dengan bantuan AI (Claude Code)
- **Keputusan yang dipakai (Reyhan, disetujui PO Fikri, 29 Des 2026):**
  - Konfirmasi nomor lewat kode WhatsApp dihapus.
  - Pesanan yang dicatat staf (COD manual) tidak pernah tampil di akun pelanggan, termasuk akun yang dulu sudah dikonfirmasi. Pelanggan hanya melihat, membatalkan, dan menerima notifikasi untuk pesanan online miliknya.
  - Daftar pelanggan dan isi otomatis Kasir tetap memakai nama dan alamat dari pesanan staf terakhir; isian akun dipakai bila belum ada catatan staf.
  - `ADMIN_WHATSAPP_NUMBER` tetap dipakai halaman lain (landing page, login, navbar, form pesan, riwayat).
- **Perubahan:**
  - Dihapus: halaman dan route `cabang.konfirmasi-nomor`, menu sidebar Konfirmasi Nomor, kotak kode di Pesanan Saya, `DataPelangganService::adaDataTersembunyi()/kodeKonfirmasi()/konfirmasiNomor()`, `Pelanggan::nomorDikonfirmasi()`.
  - `Transaksi::terlihatOleh()` dan `StatusPesananService` hanya mengizinkan pesanan online.
  - Migration baru `2026_12_29_180821_drop_konfirmasi_nomor_from_pelanggan_table` menghapus kolom `nomor_dikonfirmasi_pada` dan `kode_konfirmasi`.
  - Android tidak berubah.
- **Acceptance criteria yang lulus (diuji otomatis):** data staf tidak tampil di akun setelah pendaftaran nomor HP/Google, pesanan online tetap terlihat dan bisa dibatalkan, pesanan staf tidak bisa dibatalkan pelanggan dan tidak memicu notifikasi, halaman konfirmasi nomor 404, daftar memakai catatan staf.
- **Tes dan hasil:** `DataPelangganTest` 23/23 (118 assertions); seluruh suite PHPUnit 734/734 (3.193 assertions); PHPStan 0 error; Pint lulus; `npm run build` berhasil.
- **Yang belum selesai / blocker:** migration perlu dijalankan di TiDB setelah deploy. Belum dicek visual di browser. Reviewer belum ditunjuk.
- **Reviewer:** belum ada
- **Status yang diusulkan:** tetap REVIEW
- **Saran pesan commit (tidak dijalankan):** `refactor(US-33): remove WhatsApp number confirmation and keep staff orders private`

### [US-23] — Login staf (kasir/kurir) di aplikasi Android
- **Tanggal:** 20 Desember 2026
- **Story/Task:** US-23 / Task 5 & Task 6, branch `feature/US-23-login-staf-android`
- **Dikerjakan oleh:** Velisa (PIC)
- **Keputusan yang dipakai:**
  - Kode aplikasi Android Flutter ditempatkan pada subfolder `mobile/` di dalam repository ini.
  - Menggunakan paket `http` dan `flutter_secure_storage` (Android Keystore) serta menetapkan `minSdk = 24` (Android 7.0) dan `API_BASE_URL` via `--dart-define` (default `http://10.0.2.2:8000`).
  - Tidak mengubah backend API dari US-22 (mengikuti kontrak `AuthController` dan `StaffAuthApiTest`).
- **Perubahan:**
  - Inisialisasi project Flutter `mobile/` (`id.cvaufa.auflow_mobile`, target Android) dengan izin `INTERNET`, label `Auflow`, dan `usesCleartextTraffic="true"` khusus build `debug`.
  - Menambahkan lapisan inti `mobile/lib/core/`: `AppConfig`, `AppColors` & `AppTheme` (palet Aqua Professional, mode terang saja), `ApiClient` & `ApiException`, serta `TokenStorage` (`SecureTokenStorage`).
  - Menambahkan fitur autentikasi `mobile/lib/features/auth/`: `StaffRole` (`kasir`/`kurir`), `StaffUser`/`CabangInfo`, `AuthRepository` (`POST /api/v1/auth/login`, `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`, pembersihan token otomatis saat `401`/`403` atau payload role tidak sah), `AuthController`, dan `LoginPage` (validasi client-side, toggle visibilitas password, banner error, pencegahan double-submit).
  - Menambahkan shell menu per peran `mobile/lib/features/home/presentation/staff_home_shell.dart`: menampilkan nama cabang, profil staf, badge peran, tombol logout berkonfirmasi, 4 tab menu khusus Kasir (*Walk-in*, *COD Manual*, *Canvassing*, *Pesanan*), dan 2 tab menu khusus Kurir (*Tugas Antar*, *Canvassing*).
  - Menambahkan 13 unit & widget test di `mobile/test/auth_repository_test.dart` dan `mobile/test/widget_test.dart`, serta panduan menjalankan di `mobile/README.md`.
- **Acceptance criteria yang lulus (diuji otomatis dengan mock HTTP & storage):**
  - Proyek Flutter, struktur folder, dan koneksi klien ke endpoint autentikasi API Laravel siap [LULUS].
  - Kasir dan Kurir aktif dengan cabang dapat masuk dan menyimpan token di `TokenStorage` [LULUS].
  - Peran selain Kasir/Kurir (`super_admin`, `admin_cabang`), akun nonaktif, akun tanpa cabang, kredensial salah (`422`), rate limit (`429`), dan error jaringan ditolak aman tanpa menyimpan token [LULUS].
  - Pemulihan sesi otomatis saat start (`auth/me`) membersihkan token bila dicabut/nonaktif (`401`/`403`), dan logout mencabut token di server & storage lokal [LULUS].
  - Navigasi menu menyesuaikan peran Kasir vs Kurir [LULUS].
- **Tes dan hasil:**
  - `flutter analyze` (di `mobile/`): **No issues found**.
  - `flutter test` (di `mobile/`): **13/13 tests passed** (`auth_repository_test.dart` & `widget_test.dart`).
  - `vendor\bin\pint --dirty --format agent`: passed.
  - `composer test` (dengan `$env:SEED_SUPERADMIN_EMAIL='superadmin@auflow.test'`): Pint passed, PHPStan 0 error, PHPUnit **690/690 passed (2.828 assertions)**.
  - `npm run build`: lulus (`4.11s`).
- **Yang belum selesai / blocker:**
  - Belum dijalankan langsung di emulator Android atau perangkat fisik terhubung ke server Laravel lokal.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-23): setup Flutter Android app with secure staff login and role-based menus`

### [US-24] — Kasir mencatat transaksi walk-in & galon baru di aplikasi
- **Tanggal:** 21 Desember 2026
- **Story/Task:** US-24 / Task 7 & Task 8, branch `feature/US-24-kasir-mencatat-transaksi-walk-in-dan-galon-baru`
- **Dikerjakan oleh:** Shalwa (PIC)
- **Keputusan yang dipakai:**
  - Menggunakan katalog dinamis `GET /api/v1/katalog` dan payload multi-item `items: [{produk, jumlah}]` ke `POST /api/v1/transaksi/walk-in` (sesuai backend `origin/main`).
  - Batas maksimal total galon per transaksi ditetapkan `500`, sama dengan `KeranjangService::MAKSIMAL_STAF`.
  - Jika submit gagal karena timeout atau gangguan jaringan (`statusCode == null`), aplikasi tidak melakukan kirim ulang otomatis, mempertahankan isi keranjang, dan menampilkan peringatan agar kasir mengecek daftar transaksi di web terlebih dahulu.
- **Perubahan:**
  - Menambahkan modul `mobile/lib/features/walkin/`: `KatalogProduk`, `MetodePembayaranWalkIn`, `formatRupiah`, `WalkInItemResult`, `WalkInTransaksiResult`, `WalkInRepository`, `WalkInController`, dan `WalkInPage` (tema Aqua Professional, mode terang saja, tanpa data pelanggan, stepper `−`/`+` + pintasan `+1`/`+5`, ringkasan total estimasi, pilihan Tunai/QR statis, kartu konfirmasi total resmi server, state loading/empty/error/success, dan anti double-submit).
  - Mengintegrasikan `WalkInPage` ke tab **Walk-in** khusus Kasir di `mobile/lib/features/home/presentation/staff_home_shell.dart` dan menambahkan getter `apiClient`/`tokenStorage`/`repository` pada `AuthRepository`/`AuthController`.
  - Menambahkan unit & widget test Flutter di `mobile/test/walkin_repository_test.dart` dan `mobile/test/walkin_page_test.dart`, serta memperbarui mock katalog di `mobile/test/widget_test.dart`.
  - Menambahkan tes integrasi backend `test_walkin_dari_api_tampil_di_dashboard_dan_daftar_transaksi_cabang` di `tests/Feature/Api/TransaksiApiTest.php`.
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Form memilih item (isi ulang & galon baru dari `/api/v1/katalog`), jumlah (batas 1–500), dan metode bayar (Tunai/QR statis) [LULUS].
  - Tanpa data pelanggan [LULUS].
  - Total resmi dari backend ditampilkan pada kartu konfirmasi [LULUS].
  - Transaksi walk-in dari API tampil di dashboard web cabang & daftar transaksi cabang dengan isolasi cabang [LULUS].
  - Timeout/jaringan putus tidak retry otomatis, mempertahankan keranjang, dan menampilkan peringatan cek daftar transaksi [LULUS].
  - Respons `401`/`403` otomatis memanggil `handleSessionExpired()` dan tombol simpan terkunci saat submit [LULUS].
- **Tes dan hasil:**
  - `flutter analyze` (di `mobile/`): **No issues found! (4.7s)**.
  - `flutter test` (di `mobile/`): **24/24 passed**.
  - `vendor/bin/pint --dirty`: **passed**.
  - `composer test`: Pint passed, PHPStan 0 error, PHPUnit **691/691 passed (2.837 assertions)**.
  - `npm run build`: lulus (`6.17s`).
- **Yang belum selesai / blocker:**
  - Belum diuji langsung di emulator Android atau perangkat fisik terhadap server Laravel lokal.
  - Reviewer belum ditunjuk (DoD no. 8). Dependensi US-22 dan US-23 masih berstatus REVIEW (sudah di-merge ke `origin/main`).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-24): add Flutter walk-in and new gallon transaction form`

### [US-26] — Kurir melihat daftar tugas pengiriman
- **Tanggal:** 22 Desember 2026
- **Story/Task:** US-26 / Task 11 & Task 12, branch `feature/US-26-daftar-tugas-kurir`
- **Dikerjakan oleh:** Fikri (PIC)
- **Perubahan:**
  - Membuat `App\Http\Controllers\Api\KurirTugasController` (`GET /api/v1/kurir/tugas`) di `routes/api.php` (middleware `auth:sanctum`, `EnsureStaffCanAccessApi`) yang membatasi akses hanya untuk Kurir aktif pada cabang aktif, mengisolasi query ke `jenis_kanal = cod`, `cabang_id = kurir.cabang_id`, dan `kurir_id = kurir.id`, mendukung `tab=aktif|riwayat`, memuat relasi `cabang` dan `detail` (`items`), serta mengembalikan `meta.jumlah_aktif`.
  - Menambahkan modul Flutter `mobile/lib/features/kurir_tugas/` (`kurir_tugas.dart`, `kurir_tugas_repository.dart`, `kurir_tugas_controller.dart`, `kurir_tugas_page.dart`) dengan desain kartu tugas satu kolom sesuai `docs/DESIGN_SYSTEM.md` (mode terang Aqua Professional), tab `Tugas Aktif` + badge jumlah & `Riwayat`, salin alamat/nomor HP, rincian produk, jumlah galon, metode bayar, total tagihan, badge status berwarna + teks, state loading/empty/error, pull-to-refresh, dan delegasi `401`/`403` ke `handleSessionExpired()`.
  - Menghubungkan `KurirTugasPage` ke tab **Tugas Antar** milik Kurir di `mobile/lib/features/home/presentation/staff_home_shell.dart`.
  - Memperbarui `docs/api/auflow-api.postman_collection.json` dengan endpoint `GET /api/v1/kurir/tugas?tab=aktif`.
  - Menambahkan 4 feature test Laravel (`tests/Feature/Api/KurirTugasApiTest.php`) serta unit & widget test Flutter (`mobile/test/kurir_tugas_repository_test.dart`, `mobile/test/kurir_tugas_page_test.dart`, dan penyesuaian mock di `mobile/test/widget_test.dart`).
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Kurir hanya melihat tugas pengiriman COD yang ditugaskan kepadanya pada cabangnya sendiri (tugas rekan, cabang lain, belum ditugaskan, walk-in, dan canvassing tidak tampil; peran selain Kurir/nonaktif ditolak `403`) [LULUS].
  - Kartu tugas menampilkan alamat, rincian item & jumlah galon, metode bayar, total tagihan, dan status (teks + badge) serta pemisahan tab Tugas Aktif & Riwayat [LULUS].
- **Tes dan hasil:**
  - `flutter analyze` (di `mobile/`): **No issues found! (1.3s)**.
  - `flutter test` (di `mobile/`): **30/30 passed**.
  - `php vendor\bin\pint --dirty`: **passed**.
  - `composer test`: Pint passed, PHPStan 0 error, PHPUnit **695/695 passed (2.873 assertions)**.
  - `npm run build`: lulus (`953ms`).
- **Yang belum selesai / blocker:**
  - Belum diuji langsung di emulator Android atau perangkat fisik terhadap server Laravel lokal.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-26): add courier delivery task list API and Flutter screen`

### US-25 — Kasir mencatat pesanan COD manual di aplikasi
- **Tanggal:** 23 Desember 2026
- **Story/Task:** US-25 / Task 9 & Task 10, branch `feature/US-25-pesanan-cod-manual`
- **Dikerjakan oleh:** Nurul (PIC)
- **Keputusan yang dipakai (disetujui pengguna, 23 Des 2026):**
  - Form COD manual di Android mendukung multi-produk dari `GET /api/v1/katalog` dengan `harga_cod`, mengikuti PRD v1.2 §6, form COD web, dan pola `WalkInPage` (US-24).
  - Pencarian pelanggan (`GET /api/v1/pelanggan?no_hp=...`) dipicu lewat tombol **Cari** dan otomatis saat fokus keluar (blur) dari kolom nomor HP. Jika tidak ditemukan, nama dan alamat yang sudah diketik tetap dipertahankan. Jika ditemukan dan ada isian berbeda, tidak menimpa tanpa konfirmasi (banner **Pertahankan Isian** / **Terapkan Data**).
  - Metode pembayaran hanya pilihan **Tunai** atau **QR statis**, tanpa menampilkan gambar QR.
  - Tidak mengambil elemen referensi di luar PRD (kas awal laci, sesi shift, cetak struk/F10, diskon, tutup/segel, galon baru Rp45.000, uang diterima/kembalian).
- **Perubahan:**
  - Menambahkan modul `mobile/lib/features/cod_manual/`:
    - `domain/cod_pesanan.dart`: `MetodePembayaranCod`, `StatusLookupPelanggan`, `KatalogProdukCod` (`harga_cod`), `PelangganLookup`, `CodItemResult`, `CodPesananResult`, dan `PhoneFormatValidator` (selaras dengan `CustomerPhoneService`).
    - `data/cod_manual_repository.dart`: `fetchKatalog()`, `cariPelanggan(noHp)`, dan `simpanCod(...)` tanpa mengirim `cabang_id`, `total_harga`, atau `status` dari klien.
    - `presentation/cod_manual_controller.dart`: state katalog, keranjang (batas `500` galon sesuai `KeranjangService::MAKSIMAL_STAF`), lookup pelanggan non-destruktif + konfirmasi penimpaan, validasi client-side, pemetaan error `422`, anti double-submit, tanpa retry otomatis saat `statusCode == null`, dan delegasi `401`/`403` ke `onSessionExpired`.
    - `presentation/cod_manual_page.dart`: UI Aqua Professional mode terang, tombol **Cari** + blur listener, banner konfirmasi timpa, kartu produk multi-item dengan stepper & pintasan `+1`/`+5`, ringkasan estimasi `harga_cod`, pilihan Tunai/QR statis, kartu konfirmasi pesanan `#COD-<id>` dengan status `Diproses` dan total resmi server, serta state loading/empty/error/success.
  - Mengintegrasikan `CodManualPage` ke tab **COD Manual** khusus Kasir di `mobile/lib/features/home/presentation/staff_home_shell.dart`.
  - Memperbarui `mobile/test/widget_test.dart` untuk memeriksa tab `COD Manual` menampilkan `CodManualPage`.
  - Menambahkan unit & widget test Flutter: `mobile/test/cod_manual_repository_test.dart` dan `mobile/test/cod_manual_page_test.dart`.
  - Menambahkan tes integrasi backend `test_cod_manual_dari_api_tampil_di_daftar_pesanan_web_dan_terisolasi_per_cabang` di `tests/Feature/Api/TransaksiApiTest.php`.
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Form input nama pemesan, no HP, alamat, produk & jumlah galon (`harga_cod`, 1–500), dan metode bayar Tunai/QR statis (tanpa gambar QR) [LULUS].
  - Pencarian pelanggan lewat tombol **Cari** dan blur; tidak menghapus isian bila nomor baru dan meminta konfirmasi sebelum menimpa isian bila pelanggan ditemukan [LULUS].
  - Validasi client-side & pemetaan error `422` server, anti double-submit, serta peringatan tanpa retry otomatis saat timeout/jaringan putus [LULUS].
  - Tidak mengirim `cabang_id`, `total_harga`, atau `status` palsu; status awal `diproses` dan total resmi dari server tampil di kartu konfirmasi [LULUS].
  - Pesanan COD manual dari API tampil di halaman web daftar pesanan cabang (`cabang.pesanan`) dan terisolasi per `cabang_id` [LULUS].
  - Respons `401`/`403` memanggil `handleSessionExpired()` [LULUS].
- **Tes dan hasil:**
  - `flutter analyze --no-pub` (di `mobile/`): 0 error/warning (15 info `deprecated_member_use` `package:flutter/material.dart` bawaan Flutter 3.50.1 pada seluruh file lama maupun baru).
  - `flutter test --no-pub` (di `mobile/`): **41/41 passed**.
  - `php vendor/bin/pint --dirty`: **passed**.
  - `composer test`: Pint passed, PHPStan 0 error, PHPUnit **696/696 passed (2.884 assertions)**.
  - `npm run build`: lulus (`3.46s`).
- **Yang belum selesai / blocker:**
  - Belum diuji langsung di emulator Android atau perangkat fisik terhadap server Laravel lokal.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-25): add Flutter manual COD order form with customer lookup`

### [US-27] — Kurir memperbarui status & mengonfirmasi pembayaran
- **Tanggal:** 23 Desember 2026
- **Story/Task:** US-27, branch `feature/US-27-kurir-memperbarui-status-dan-mengonfirmasi-pembayaran`
- **Dikerjakan oleh:** Shalwa (PIC)
- **Keputusan yang dipakai (disetujui pengguna):**
  - Endpoint `POST /api/v1/kurir/tugas/{transaksi}/status` menerima `{status: "dijemput"|"diantar"|"selesai", pembayaran_dikonfirmasi?: bool}` (`selesai` wajib `pembayaran_dikonfirmasi = true`, catatan `riwayat_status` sesuai web `kurir/tugas`), dan `GET /api/v1/kurir/tugas` menyertakan `meta.qr_url` dari `QrCodeService::getQrCodeUrl()`.
  - Ambang peringatan durasi `Diantar` disimpan di `config/auflow.php` (`pantau_kurir.batas_diantar_menit => 60`).
  - Durasi `Diantar` dihitung dari `riwayat_status.created_at` dengan `status_baru = diantar` (cadangan: `updated_at` / `created_at`).
  - Halaman web `/cabang/pantau-kurir` (`cabang.pantau-kurir`) hanya untuk **Admin Cabang** aktif (cabang sendiri saja; peran lain ditolak).
  - Bila QR cabang belum diunggah (`qr_url == null`), kurir tetap dapat menyelesaikan pesanan dan melihat pesan netral.
  - Klik ganda / kirim ulang tidak boleh melompati status atau membuat riwayat ganda (ditolak `422` di backend, tombol terkunci di Flutter).
- **Perubahan:**
  - Backend: `app/Http/Requests/Api/UpdateStatusTugasRequest.php` (baru), `app/Http/Controllers/Api/KurirTugasController.php`, `config/auflow.php`, `routes/api.php`, `routes/web.php`, `resources/views/layouts/app/sidebar.blade.php`, `resources/views/pages/cabang/⚡pantau-kurir.blade.php` (baru), dan `docs/api/auflow-api.postman_collection.json`.
  - Flutter (`mobile/`): `kurir_tugas.dart`, `kurir_tugas_repository.dart`, `kurir_tugas_controller.dart`, dan `kurir_tugas_page.dart` (tombol `Tandai Dijemput`/`Tandai Diantar`/`Tandai Selesai`, dialog konfirmasi selesai dengan checkbox wajib + gambar QR atau pesan netral bila QR belum diunggah, anti double-click, tanpa auto-retry saat jaringan putus).
  - Tes: `tests/Feature/Api/KurirTugasApiTest.php`, `tests/Feature/Cabang/PantauKurirTest.php` (baru), `mobile/test/kurir_tugas_repository_test.dart`, dan `mobile/test/kurir_tugas_page_test.dart`.
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Transisi berurutan `diproses → dijemput → diantar → selesai` oleh kurir pemilik tugas di cabang aktif [LULUS].
  - Konfirmasi pembayaran wajib sebelum `selesai`; catatan `riwayat_status` sesuai metode Tunai/QR [LULUS].
  - QR cabang tampil di dialog selesai bila ada; pesan netral & tetap bisa selesai bila QR belum diunggah [LULUS].
  - Klik ganda/kirim ulang ditolak `422` tanpa lompat status/riwayat ganda; jaringan putus tidak auto-retry [LULUS].
  - Notifikasi dalam aplikasi terkirim ke pelanggan & status `Selesai` tampil di `pelanggan.riwayat` (`?tab=riwayat`) [LULUS].
  - Halaman `/cabang/pantau-kurir` menampilkan status kurir, aktivitas terakhir, tugas aktif, peringatan ketat `> 60` menit dari config, isolasi cabang, XSS escaping, dan akses khusus Admin Cabang [LULUS].
- **Tes dan hasil:**
  - `vendor/bin/pint --dirty`: **passed**.
  - `composer test`: Pint passed, PHPStan 0 error, PHPUnit **707/707 passed (2.996 assertions)**.
  - `npm run build`: lulus (`10.56s`).
  - `flutter analyze --no-pub` (di `mobile/`): **No issues found!**.
  - `flutter test --no-pub` (di `mobile/`): **50/50 passed**.
- **Yang belum selesai / blocker:**
  - Belum diuji langsung di emulator Android atau perangkat fisik terhadap server Laravel lokal, dan belum dicek visual di browser untuk `/cabang/pantau-kurir`.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-27): add courier status update API, Flutter completion flow, and branch courier monitoring page`

### [US-28] — Kurir mencatat & memperbaiki penjualan canvassing
- **Tanggal:** 23 Desember 2026
- **Story/Task:** US-28 / Task 15 & Task 16, branch `feature/US-28-canvassing-kurir`
- **Dikerjakan oleh:** Velisa (PIC)
- **Keputusan yang dipakai:**
  - Metode pembayaran QR mewajibkan centang konfirmasi bukti pembayaran QR (termasuk bila gambar QR cabang belum diunggah, menampilkan pesan netral dan tetap bisa disimpan).
  - Batas jumlah galon `1..500` mengikuti `CanvassingService::JUMLAH_MAKSIMAL` dan `StoreCanvassingRequest`.
  - Catatan `ditolak` (*Pembayaran tidak sesuai*) selalu diurutkan paling atas beserta `alasan_tolak` dari `riwayat_status` terakhir dan tombol **Perbaiki**.
- **Perubahan:**
  - Backend: `app/Http/Controllers/Api/KurirCanvassingController.php` (`GET /api/v1/kurir/canvassing` & `POST /api/v1/kurir/canvassing/{transaksi}/perbaiki`), `routes/api.php` (blok `// [US-28]`), dan dokumentasi di `docs/api/auflow-api.postman_collection.json`.
  - Flutter (`mobile/`): modul `mobile/lib/features/kurir_canvassing/` (`kurir_canvassing.dart`, `kurir_canvassing_repository.dart`, `kurir_canvassing_controller.dart`, `kurir_canvassing_page.dart`) terhubung ke tab **Canvassing** milik Kurir di `mobile/lib/features/home/presentation/staff_home_shell.dart`.
  - Tes: `tests/Feature/Api/KurirCanvassingApiTest.php` (4 tes), `mobile/test/kurir_canvassing_repository_test.dart` (4 tes), `mobile/test/kurir_canvassing_page_test.dart` (5 tes), dan penyesuaian mock di `mobile/test/widget_test.dart`.
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Form jumlah galon (1–500) & metode bayar Tunai/QR statis (menampilkan gambar QR cabang bila ada atau pesan netral + wajib konfirmasi bukti QR) [LULUS].
  - Tanpa data pelanggan [LULUS].
  - Tersimpan berstatus `menunggu_verifikasi` lewat `POST /api/v1/transaksi/canvassing` [LULUS].
  - Daftar catatan kurir menampilkan `ditolak` paling atas beserta alasan penolakan ter-escape; catatan yang ditolak dapat diperbaiki dan kembali ke `menunggu_verifikasi` dengan audit trail `riwayat_status` [LULUS].
  - Otorisasi hanya Kurir aktif cabang aktif, isolasi `cabang_id` & `kurir_id`, anti double-submit, tanpa auto-retry saat jaringan putus, serta delegasi `401`/`403` ke `handleSessionExpired()` [LULUS].
- **Tes dan hasil:**
  - `flutter analyze --no-pub` (di `mobile/`): **No issues found**.
  - `flutter test --no-pub` (di `mobile/`): **59/59 passed**.
  - `vendor\bin\pint --dirty --format agent`: **passed**.
  - `php artisan test tests/Feature/Api/KurirCanvassingApiTest.php`: **4/4 passed (34 assertions)**.
  - `composer test` (dengan `$env:SEED_SUPERADMIN_EMAIL='superadmin@auflow.test'`): Pint passed, PHPStan 0 error, 710/711 lulus (1 error mass-assignment di `KurirCanvassingApiTest` sudah diperbaiki lalu lulus ulang 4/4).
  - `npm run build`: **passed** (`8.74s`).
- **Yang belum selesai / blocker:**
  - Belum diuji langsung di emulator/perangkat Android fisik terhadap server Laravel lokal.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-28): add courier canvassing API and Flutter record/fix screens`

### US-32 — Kasir memverifikasi canvassing & menugaskan kurir di aplikasi
- **Tanggal:** 27 Desember 2026
- **Story/Task:** US-32 task 17–18, branch `feature/US-32-verifikasi-dan-penugasan-android`
- **Dikerjakan oleh:** Reyhan (PIC task 18, juga mengerjakan task 17 atas persetujuan 27 Des 2026) dengan bantuan AI (Claude Code)
- **Keputusan yang dipakai (disetujui Reyhan, 27 Des 2026):**
  - Task 17 (API) dan task 18 (Flutter) dikerjakan dalam satu branch.
  - Tab Pesanan menampilkan pesanan aktif dan riwayat; tombol tugaskan/ganti kurir hanya untuk pesanan Diproses, sama dengan web.
  - Ubah status dan pembatalan pesanan tidak ditambahkan ke aplikasi Kasir karena di luar AC; tetap tersedia di web.
- **Perubahan:**
  - API Kasir: `GET /api/v1/kasir/canvassing`, `POST /api/v1/kasir/canvassing/{id}/terima`, `POST /api/v1/kasir/canvassing/{id}/tolak`, `GET /api/v1/kasir/pesanan`, `GET /api/v1/kasir/kurir`, `POST /api/v1/kasir/pesanan/{id}/kurir`.
  - Aturan bisnis memakai service yang sama dengan web (`VerifikasiCanvassingService`, `StatusPesananService::tugaskanKurir()`), jadi riwayat status, notifikasi kurir, dan pesan error identik.
  - Flutter: tab Kasir **Canvassing** (`KasirCanvassingPage`) dan **Pesanan** (`KasirPesananPage`) menggantikan placeholder `KasirFeaturePlaceholder` (dihapus).
  - Postman: folder baru "04. Kasir: Verifikasi & Penugasan".
- **Acceptance criteria yang lulus (diuji otomatis di backend):** Kasir menerima/menolak catatan canvassing dengan alasan wajib; Kasir memilih kurir aktif cabangnya untuk pesanan COD; hasilnya sama dengan web (riwayat status, notifikasi, aturan status Diproses).
- **Tes dan hasil:** PHPUnit 722/722 (termasuk 11 tes baru di `tests/Feature/Api/KasirCanvassingApiTest.php` dan `KasirPesananApiTest.php`), PHPStan 0 error, Pint lulus, `npm run build` berhasil. Tes Flutter baru (`mobile/test/kasir_canvassing_test.dart`, `mobile/test/kasir_pesanan_test.dart`) sudah ditulis tetapi **belum dijalankan**.
- **Yang belum selesai / blocker:** `flutter analyze` dan `flutter test` belum dijalankan karena Flutter SDK tidak terpasang di laptop pengembang; penguji akan ditentukan Reyhan. Belum dicoba di emulator atau perangkat Android. Reviewer belum ditunjuk.
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW setelah `flutter analyze` dan `flutter test` lulus; sampai saat itu IN_PROGRESS
- **Saran pesan commit (tidak dijalankan):** `feat(US-32): add cashier canvassing verification and courier assignment to Android app`
