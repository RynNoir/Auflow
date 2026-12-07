# Sprint 3 — SIGALON

**Sumber:** Form J-01 Sprint Planning dan Sprint Backlog, Sprint ke-3  
**Periode sprint:** 9–22 November 2026  
**Tanggal Sprint Planning:** 9 November 2026 · **Anggota hadir:** belum diisi  
**Scrum Master:** Reyhan Dwi Saputra · **Product Owner:** Fikri Adiyofa

## A. Sprint Goal
Melengkapi verifikasi canvassing, pencatatan pengeluaran, laporan otomatis, dan linimasa pesanan pelanggan, sehingga pemilik dan Admin Cabang mendapat gambaran pendapatan dan pengeluaran yang akurat tanpa rekap manual.

## B. Sprint Backlog

| Kode US | Judul user story | Acceptance criteria (ringkas) | Prioritas | SP | PIC utama |
|---|---|---|---|---:|---|
| US-13 | Pelanggan melihat riwayat, status, dan linimasa pesanan | Pelanggan hanya melihat pesanan miliknya; linimasa tahap demi tahap dari RIWAYAT_STATUS; status terbaru tampil tanpa muat ulang manual; pelanggan dapat membatalkan pesanan berstatus "diproses" | Should | 3 | Nurul |
| US-16 | Kasir memverifikasi catatan canvassing | Daftar catatan berstatus "menunggu_verifikasi" di cabangnya; tanpa data pelanggan; Rp7.000 × jumlah, tunai/QR; terima → "tervalidasi" (diverifikasi_oleh terisi); tolak wajib alasan → "ditolak"; setiap perubahan tercatat di RIWAYAT_STATUS | Must | 3 | Shalwa |
| US-19 | Admin Cabang mencatat pengeluaran depot | Form kategori, jumlah, tanggal, keterangan; dapat ditambah, diubah, dihapus, dan difilter per bulan; hanya data cabangnya | Must | 3 | Reyhan |
| US-20 | Laporan penjualan otomatis harian/mingguan/bulanan | Admin Cabang melihat pendapatan per periode & per kanal, total pengeluaran, dan selisihnya; hanya COD selesai dan canvassing tervalidasi yang dihitung; Super Admin melihat gabungan 2 cabang pilot; **(tambahan keputusan PO 20 Nov 2026)** Admin Cabang melihat rekap kinerja kurir cabangnya per periode: jumlah antaran selesai dan dibatalkan, galon terantar, dan setoran tunai COD | Must | 5 | Fikri |
| US-21 | Reset password pelanggan manual & tautan WhatsApp | Kasir/Admin Cabang membuat password sementara untuk akun nomor HP setelah verifikasi identitas; pelanggan wajib menggantinya saat login; pelanggan dapat mengubah password; tautan wa.me tersedia di halaman lupa password & detail pesanan | Should | 2 | Velisa |
| US-22 | API autentikasi staf & endpoint transaksi dasar untuk aplikasi Flutter | Kasir & kurir login mendapat token Sanctum; akun nonaktif ditolak; endpoint simpan walk-in, COD manual, dan canvassing memvalidasi role & cabang; terdokumentasi | Should | 3 | Shalwa |
| US-30 | Notifikasi dalam aplikasi | Notifikasi (tabel bawaan Laravel) untuk pesanan baru (Kasir/Admin Cabang), penugasan (Kurir), perubahan status & pembatalan (Pelanggan); tidak menampilkan status "terkirim" untuk WhatsApp | Should | 2 | Reyhan |

**Total story point terpilih:** 21 · **Kapasitas/velocity acuan:** 23 SP (sementara, dari rencana Sprint 2; ganti dengan velocity aktual setelah Sprint 2 selesai) · **Selisih:** +2 SP

## C. Breakdown task

| No | Kode US | Uraian task | Estimasi (jam) | PIC | Status awal |
|---:|---|---|---:|---|---|
| 1 | US-13 | Halaman riwayat pesanan milik pelanggan | 3 | Nurul | To Do |
| 2 | US-13 | Komponen linimasa dari RIWAYAT_STATUS + pembaruan otomatis (Livewire polling) | 3 | Shalwa | To Do |
| 3 | US-13 | Tombol batalkan pesanan oleh pelanggan (hanya status diproses) | 2 | Velisa | To Do |
| 4 | US-16 | Aturan data canvassing (status menunggu_verifikasi, harga dari file konfigurasi, tunai/QR) | 2 | Reyhan | To Do |
| 5 | US-16 | Halaman daftar verifikasi canvassing + tombol terima/tolak dengan alasan | 3 | Shalwa | To Do |
| 6 | US-16 | Feature test verifikasi canvassing & isolasi cabang | 2 | Fikri | To Do |
| 7 | US-19 | Buat form tambah/edit pengeluaran (kategori, jumlah, tanggal, keterangan) | 3 | Reyhan | To Do |
| 8 | US-19 | Daftar pengeluaran + hapus + filter per bulan | 3 | Shalwa | To Do |
| 9 | US-20 | Desain UI laporan per periode dan rekap kurir | 3 | Nurul | To Do |
| 10 | US-20 | Query pendapatan per periode dan per kanal (hanya transaksi selesai) | 4 | Fikri | To Do |
| 11 | US-20 | Hitung pengeluaran, selisih, dan rekap kinerja kurir | 4 | Velisa | To Do |
| 12 | US-20 | Laporan gabungan dan per cabang untuk Super Admin | 3 | Reyhan | To Do |
| 13 | US-21 | Fitur reset password sementara oleh Kasir/Admin Cabang | 2 | Velisa | To Do |
| 14 | US-21 | Halaman ubah password pelanggan + wajib ganti password sementara | 2 | Nurul | To Do |
| 15 | US-21 | Tautan wa.me ke cabang di halaman lupa password & detail pesanan | 1 | Reyhan | To Do |
| 16 | US-22 | Setup rute API login staf (kasir/kurir) & token Sanctum; tolak akun nonaktif | 3 | Fikri | To Do |
| 17 | US-22 | Endpoint simpan transaksi walk-in/COD manual/canvassing + validasi role & cabang | 4 | Shalwa | To Do |
| 18 | US-22 | Dokumentasi endpoint (Postman collection) & uji | 2 | Nurul | To Do |
| 19 | US-30 | Setup notifikasi Laravel & kirim pada event pesanan baru, penugasan, status, pembatalan | 3 | Reyhan | To Do |
| 20 | US-30 | Ikon & daftar notifikasi di website (staf dan pelanggan) | 2 | Velisa | To Do |

**Total estimasi:** 54 jam

## D. Kesepakatan tambahan sprint ini

| No | Hal yang disepakati | PIC |
|---:|---|---|
| 1 | Daily Scrum setiap pagi pukul 08.00 via WhatsApp Group | Seluruh tim |
| 2 | Sprint 3 bergantung pada Sprint 1–2 (tabel, akun kurir, data walk-in/COD, RIWAYAT_STATUS); item yang belum selesai dikerjakan lebih dulu | Reyhan |
| 3 | Canvassing dicatat kurir lewat Android (Sprint 4); di Sprint 3 verifikasi kasir diuji dengan data dari endpoint API/seeder | Seluruh tim |
| 4 | Canvassing tidak memerlukan data pelanggan (sudah diputuskan) | Fikri |
| 5 | Peminjaman galon (US-17, US-18 versi lama) dikeluarkan dari ruang lingkup | Fikri |
| 6 | Setiap user story diuji (unit/feature test) sebelum dinyatakan Done | Seluruh tim |
| 7 | Scope data tetap 2 cabang pilot | Seluruh tim |

## Dependensi dari Sprint 1–2
- US-13 dan US-16 membutuhkan tabel RIWAYAT_STATUS dan service transisi status dari US-12.
- US-20 membutuhkan data TRANSAKSI (US-09–US-11) dan PENGELUARAN (US-19).
- US-21 membutuhkan akun nomor HP (US-08) dan akses web Kasir (US-01).
- US-22 menambah Laravel Sanctum, yang sudah disetujui di PRD §10.

## Referensi desain per story

| Story | Layar referensi (`docs/design/references/`) |
|---|---|
| US-13 | `04-pelanggan-status-riwayat.jpg` (label linimasa wajib memakai status PRD) |
| US-16 | `08-admin-canvassing.jpg` |
| US-20 | `09-admin-laporan.jpg` |
| US-19, US-21, US-30 | Tidak ada layar khusus; pakai pola form/tabel dari design system |

## Catatan rekonsiliasi J-01 dengan PRD, ERD, dan kode (25 Oktober 2026)
Bagian ini bukan isi J-01.
- **US-20 butuh library grafik.** Flux versi gratis tidak menyediakan grafik, dan pilihan library masih terbuka (PRD §16 terbuka no. 5).
- **US-21 butuh penanda "wajib ganti password".** ERD tidak punya kolom untuk itu, jadi cara penyimpanannya perlu disepakati sebelum coding.
- **US-30 membuat tabel `notifications`** bawaan Laravel lewat migration. Ini sesuai PRD §8, karena tabel bawaan tidak digambar di ERD.

## Catatan untuk PIC story berikutnya
Diperbarui 25 Oktober 2026 dari hasil Sprint 1. Periksa juga catatan di `sprint-2.md`, karena Sprint 3 memakai hasilnya.

- **US-13:** label status untuk linimasa pelanggan ada di `StatusTransaksi::label()`. Route pelanggan wajib memakai middleware `auth:pelanggan`, dan pelanggan hanya boleh melihat transaksi dengan `pelanggan_id` miliknya (uji akses ke pesanan pelanggan lain).
- **US-16:** status canvassing `menunggu_verifikasi` → `tervalidasi` atau `ditolak`; `diverifikasi_oleh` diisi Kasir yang memverifikasi. Layanan verifikasi tersedia di `App\Services\VerifikasiCanvassingService`. Status `tervalidasi` adalah status yang dihitung di laporan (PRD §6).
- **US-20:** pakai `Transaksi::ringkasanPerCabangDanKanal($dari, $sampai, $cabangId)` dan scope `sah()` dari US-04. Aturan hitungnya sudah diuji di `tests/Feature/Dashboard/SuperAdminDashboardTest.php`. Grafik masih butuh keputusan library (PRD §16 no. 5); dasbor US-04 memakai batang Tailwind.
- **US-20 (ditambahkan 20 Nov 2026):** PO menyisipkan rekap kinerja kurir per periode ke AC US-20 (bagian dari fitur pantau kurir; pantauan harian ada di US-27, Sprint 4). Data dari `transaksi` kanal COD: `kurir_id`, status `selesai`/`dibatalkan`, `jumlah_galon`, dan `total_harga` bermetode tunai. Story point belum diubah; tinjau ulang SP dan tambahkan task-nya di Sprint Planning/Review.
- **US-20 (ditambahkan 29 Nov 2026, dari US-19):** total pengeluaran per periode dari `Pengeluaran::query()->where('cabang_id', …)` dengan scope `dalamBulan($bulan)`; untuk periode harian/mingguan buat filter tanggal sendiri. `jumlah` disimpan sebagai bilangan bulat Rupiah. Label kategori dari `Pengeluaran::daftarKategori()` (`config/auflow.php`).
- **US-21:** password pelanggan ada di `pelanggan.password` (cast `hashed`). Penanda "wajib ganti password" belum ada di ERD dan perlu disepakati.
- **US-22:** `Role::canAccessWeb()` hanya untuk website. API Android butuh aturannya sendiri (hanya Kasir dan Kurir yang aktif dan punya cabang). Laravel Sanctum belum terpasang.
- **US-30:** model `Pelanggan` dan `User` perlu trait `Notifiable`. `User` sudah memilikinya, `Pelanggan` belum.
- **US-22 dan Android (ditambahkan 29 Nov 2026, dari US-30):** notifikasi kurir (`KurirDitugaskanNotification`) sudah tersimpan di tabel `notifications`, tetapi belum ada yang menampilkannya. API kurir cukup membaca `$user->notifications()` / `unreadNotifications()` dan menandai dibaca. Notifikasi dipicu dari `StatusPesananService`, jadi perubahan status lewat API ikut mengirim notifikasi ke pelanggan.
- **Akun uji:** `php artisan db:seed` membuat akun default per peran staf (lihat `sprint-1.md`).

## Definition of Done
Mengikuti PRD v1.2 §14. Tambahan sprint ini: setiap story diuji dengan unit/feature test sebelum Done (kesepakatan no. 6).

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

### [US-16] — Kasir memverifikasi catatan canvassing

- **Tanggal:** 22 November 2026
- **Story/Task:** US-16 / Task 4, 5, 6
- **Dikerjakan oleh:** Shalwa
- **Perubahan:**
  - Membuat service `App\Services\VerifikasiCanvassingService` untuk menangani aksi verifikasi terima (`tervalidasi`) dan tolak (`ditolak` dengan alasan wajib 5–500 karakter), isolasi cabang, penguncian baris (`lockForUpdate`), pengisian `diverifikasi_oleh`, dan pencatatan riwayat perubahan ke tabel `riwayat_status`.
  - Membuat komponen halaman Livewire Kasir `resources/views/pages/kasir/⚡canvassing.blade.php` dengan ringkasan stat card (catatan menunggu, galon menunggu, total setoran Rp7.000 × kuantitas), tab filter status, tabel per kurir tanpa data pelanggan, badge metode pembayaran Tunai/QR, modal konfirmasi terima dengan catatan opsional, dan modal tolak ber-alasan.
  - Menambahkan route `kasir.canvassing` di `routes/web.php` dalam grup middleware auth kasir.
  - Menambahkan menu `Verifikasi Canvassing` di sidebar kasir `resources/views/layouts/app/sidebar.blade.php`.
  - Membuat rangkaian feature test `tests/Feature/Kasir/VerifikasiCanvassingTest.php` (25 pengujian).
- **Acceptance criteria yang lulus:**
  - Daftar catatan berstatus `menunggu_verifikasi` di cabang kasir tampil dengan benar.
  - Data pelanggan tidak ditampilkan (canvassing tanpa data pelanggan).
  - Nilai setoran Rp7.000 × kuantitas galon, metode Tunai/QR.
  - Terima mengubah status menjadi `tervalidasi` dan mengisi `diverifikasi_oleh` dengan ID kasir.
  - Tolak mewajibkan alasan (5–500 karakter), mengubah status menjadi `ditolak`, dan mengisi `diverifikasi_oleh`.
  - Setiap perubahan status tercatat di tabel `riwayat_status`.
- **Tes dan hasil:**
  - `composer test`: Pint passed, PHPStan 0 error, PHPUnit 444/444 tests passed (1.664 assertions).
  - `php artisan test tests/Feature/Kasir/VerifikasiCanvassingTest.php`: 25/25 tests passed (92 assertions).
  - `npm run build`: asset build sukses.
- **Yang belum selesai / blocker:**
  - Reviewer belum ditunjuk (DoD no. 8).
  - Pengujian visual di peramban (browser) oleh tim/reviewer.
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):**
  - `feat(US-16): implement cashier canvassing verification with audit trail and status management`

### US-19 — Admin Cabang mencatat pengeluaran depot
- **Tanggal:** 29 November 2026
- **Story/Task:** US-19 task 7–8, branch `feature/US-19-pengeluaran-depot`
- **Dikerjakan oleh:** Reyhan (PIC) dengan bantuan AI (Claude Code). Task 8 di J-01 tercatat milik Shalwa.
- **Keputusan yang dipakai (disetujui Reyhan, 29 Nov 2026):**
  - Kategori berupa daftar tetap di `config/auflow.php`: Bahan & air baku, Listrik & air, Perawatan mesin/filter, Galon & tutup, Transportasi/BBM, Gaji/upah, Lain-lain. Lain-lain wajib keterangan. **Perlu konfirmasi mitra.**
  - `jumlah` disimpan sebagai bilangan bulat Rupiah (mengikuti `transaksi.total_harga`; ERD menulis `decimal`), minimal Rp1, maksimal Rp100.000.000 per catatan.
  - Tanggal tidak boleh di masa depan; bulan-bulan sebelumnya boleh.
  - Hapus permanen dengan konfirmasi (PRD §7.G).
  - Semua Admin Cabang di cabang yang sama boleh mengubah dan menghapus; penginput asli (`user_id`) tidak berubah saat diedit.
- **Perubahan:**
  - Migration `create_pengeluaran_table`, model `Pengeluaran` (scope `dalamBulan`, `daftarKategori()`, `labelKategori()`), dan `PengeluaranFactory`.
  - Halaman Livewire `resources/views/pages/cabang/⚡pengeluaran.blade.php`, route `cabang.pengeluaran` (`/cabang/pengeluaran`), dan menu "Pengeluaran" khusus Admin Cabang.
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Form kategori, jumlah, tanggal, dan keterangan; data bisa ditambah, diubah, dan dihapus.
  - Filter per bulan (tanggal 1 dan akhir bulan masuk, bulan lain tidak) dengan total bulan.
  - Hanya data cabang sendiri: aksi ke pengeluaran cabang lain mengembalikan 404; Kasir, Super Admin, dan pelanggan 403; Kurir ke akses ditolak; tamu ke login; cabang nonaktif hanya melihat pesan aman.
- **Tes dan hasil:**
  - `composer test`: Pint lulus, PHPStan 0 error, PHPUnit 481/481 (1.788 assertions).
  - `tests/Feature/Cabang/PengeluaranTest.php`: 37 tes.
  - `npm run build` berhasil.
- **Yang belum selesai / blocker:**
  - Belum diuji di MariaDB (server tidak menyala saat pengujian) dan belum dicek di browser.
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-19): add branch expense recording with monthly filter`

### US-13 — Pelanggan melihat riwayat, status, dan linimasa pesanan

- **Tanggal:** 29 November 2026
- **Story/Task:** US-13 / Task 1, 2, 3 (semua task sprint), branch `feature/US-13-riwayat-pesanan`
- **Dikerjakan oleh:** Nurul (PIC)
- **Perubahan:**
  - Membuat halaman Livewire `resources/views/pages/pelanggan/⚡riwayat.blade.php`:
    - Komponen class dengan dua computed property: `pesananAktif` (status `diproses`, `dijemput`, `diantar`) dan `riwayatPesanan` (status `selesai`, `dibatalkan`).
    - Navigasi tab "Pesanan Aktif" / "Riwayat Selesai".
    - Kartu pesanan aktif dengan linimasa 4 tahap (`Diproses → Dijemput → Diantar → Selesai`) berdasarkan `riwayatStatus`, badge status animasi, nama kurir jika ditugaskan, alamat, rincian galon & total, dan metode bayar.
    - Polling otomatis `wire:poll.5s` hanya jika `pesananAktif->isNotEmpty()`.
    - Modal pembatalan pesanan: validasi alasan wajib diisi (3–500 karakter), memanggil `StatusPesananService::batalkan($pesanan, $pelanggan, $alasan)`, blokir jika status bukan `Diproses`.
    - Tab riwayat: list pesanan selesai/batal beserta info kurir, alasan batal (dari `riwayatStatus.catatan`), dan accordion linimasa audit trail lengkap.
    - Empty state ramah dengan CTA ke `route('pelanggan.pesan')` di kedua tab.
  - Mendaftarkan route `pelanggan.riwayat` di `routes/web.php` dalam grup middleware `auth:pelanggan` (blok komentar `// [US-13]`).
  - Menambahkan link "Pesanan Saya" menuju `route('pelanggan.riwayat')` di desktop nav dan mobile drawer `resources/views/components/customer-navbar.blade.php` — hanya tampil jika pelanggan sudah login.
  - Memperbarui `docs/USER_STORIES_STATUS.md` baris US-13 ke `IN_PROGRESS` lalu ke `REVIEW`.
  - Membuat `tests/Feature/Pelanggan/RiwayatPesananTest.php` (19 tes, 41 assertions).
- **Acceptance criteria yang lulus (diuji otomatis):**
  - AC-1: Hanya pelanggan terautentikasi (`auth:pelanggan`) dapat mengakses — tamu diarahkan ke login, staf via guard `web` diarahkan juga. ✅
  - AC-2: Pelanggan hanya melihat pesanan miliknya (`pelanggan_id === auth()->id()`). ✅
  - AC-3: Pelanggan tidak bisa membatalkan pesanan milik pelanggan lain (404). ✅
  - AC-4: Linimasa 4 tahap tampil dengan label PRD (`Diproses → Dijemput → Diantar → Selesai`) beserta waktu dari `riwayatStatus`. ✅
  - AC-5: Badge status ditampilkan dengan animasi untuk pesanan aktif. ✅
  - AC-6: Nama kurir ditampilkan jika sudah ditugaskan; "Menunggu penugasan" jika belum. ✅
  - AC-7: Status terbaru tampil tanpa muat ulang manual — `wire:poll.5s` aktif jika ada pesanan berjalan, berhenti jika tidak ada. ✅
  - AC-8: Pelanggan dapat membatalkan pesanan berstatus `Diproses` dengan alasan, tercatat di `riwayat_status` dengan `diubah_oleh_pelanggan`. ✅
  - AC-9: Validasi alasan wajib diisi (required, min:3, max:500). ✅
  - AC-10: Pembatalan ditolak jika status ≥ `Dijemput`, `Diantar`, atau `Selesai`. ✅
  - AC-11 (WhatsApp): Dihapus dari scope atas keputusan PO — tidak ada di AC US-13. ✅
  - Empty state dengan CTA pesan di kedua tab. ✅
  - Tab riwayat: pesanan selesai dan dibatalkan tampil, pesanan aktif tidak muncul. ✅
- **Tes dan hasil:**
  - `pint --parallel --test`: lulus.
  - `phpstan analyse --memory-limit=1G`: 0 error.
  - PHPUnit: **500/500 tests passed (1.829 assertions)** — naik dari 481 menjadi 500 tes.
  - `tests/Feature/Pelanggan/RiwayatPesananTest.php`: 19/19 tes lulus (41 assertions).
  - `npm run build`: lulus, Vite build sukses.
- **Yang belum selesai / blocker:**
  - Reviewer belum ditunjuk (DoD no. 8).
  - Verifikasi visual di browser belum dilakukan (MySQL/XAMPP perlu dinyalakan).
  - Belum diuji di MariaDB (uji berjalan di SQLite in-memory).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):**
  - `feat(US-13): add customer order history page with live status timeline and cancellation`

### US-30 — Notifikasi dalam aplikasi
- **Tanggal:** 29 November 2026
- **Story/Task:** US-30 task 19–20, branch `feature/US-30-notifikasi`
- **Dikerjakan oleh:** Reyhan (PIC) dengan bantuan AI (Claude Code). Task 20 (ikon dan daftar notifikasi) di J-01 tercatat milik Velisa; dikerjakan sekalian dan perlu ditinjau Velisa.
- **Keputusan yang dipakai (disetujui Reyhan, 29 Nov 2026):**
  - Pembatalan oleh pelanggan juga memberi notifikasi ke Kasir dan Admin Cabang (tambahan di luar AC, agar pesanan batal tidak tetap disiapkan).
  - Pesanan COD yang diinput Kasir ikut memberi notifikasi ke staf lain di cabang; pembuat pesanan tidak menerima notifikasi.
  - Notifikasi dikirim langsung (tanpa antrean) di dalam transaksi database yang sama; tidak butuh queue worker.
  - Lonceng diperbarui tiap 30 detik (`wire:poll.30s.visible`); daftar menampilkan 10 notifikasi terbaru.
  - Penghapusan notifikasi lama belum dibuat. **Keputusan terbuka untuk PO.**
- **Perubahan:**
  - Migration `create_notifications_table` (bawaan Laravel) dan trait `Notifiable` di model `Pelanggan`.
  - Kelas `app/Notifications/`: `PesananNotification` (dasar), `PesananBaruNotification`, `KurirDitugaskanNotification`, `StatusPesananBerubahNotification`, `PesananDibatalkanPelangganNotification`. Isi hanya id pesanan, jumlah galon, status, judul, dan pesan (tanpa nama, nomor HP, atau alamat).
  - `StatusPesananService` mengirim notifikasi pada `catatStatusAwal`, `tugaskanKurir` (hanya bila kurir berganti), `ubahStatus`, dan `batalkan`.
  - Komponen Livewire `resources/views/components/⚡notifikasi.blade.php` (guard `web` atau `pelanggan`): badge belum dibaca, daftar, keadaan kosong, tandai dibaca, dan tandai semua dibaca. Klik notifikasi membuka Daftar Pesanan (staf) atau Pesanan Saya (pelanggan).
  - Lonceng dipasang di header staf (desktop dan mobile, menggantikan tombol yang belum berfungsi) dan navbar pelanggan (hanya saat login).
- **Acceptance criteria yang lulus (diuji otomatis):**
  - Notifikasi memakai tabel bawaan Laravel.
  - Pesanan baru → Kasir dan Admin Cabang aktif di cabang pesanan; staf nonaktif, cabang lain, kurir, dan Super Admin tidak menerima.
  - Penugasan → kurir yang ditugaskan, satu kali (penugasan ulang kurir yang sama tidak mengirim lagi).
  - Perubahan status dan pembatalan oleh depot → pelanggan pemilik pesanan online; COD manual tanpa akun tidak mengirim apa pun.
  - Tidak ada teks status WhatsApp "terkirim".
  - Perubahan yang ditolak dan transaksi yang gagal tidak meninggalkan notifikasi.
  - Lonceng hanya menampilkan dan mengubah notifikasi milik akun yang login (termasuk staf dan pelanggan dengan id sama); tamu dan guard tak dikenal ditolak 403; alasan batal di-escape.
- **Tes dan hasil:**
  - `composer test`: Pint lulus, PHPStan 0 error, PHPUnit 522/522 (1.901 assertions).
  - `tests/Feature/Notifikasi/NotifikasiPesananTest.php`: 12 tes; `tests/Feature/Notifikasi/LoncengNotifikasiTest.php`: 10 tes.
  - `npm run build` berhasil.
- **Yang belum selesai / blocker:**
  - Belum diuji di MariaDB (server tidak menyala saat pengujian) dan belum dicek di browser.
  - Notifikasi kurir baru tersimpan; tampilannya menunggu aplikasi Android (US-22/US-23).
  - Reviewer belum ditunjuk (DoD no. 8).
- **Reviewer:** belum ada
- **Status yang diusulkan:** REVIEW
- **Saran pesan commit (tidak dijalankan):** `feat(US-30): add in-app notifications for orders, courier assignment, and status changes`
