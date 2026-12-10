<?php

namespace Tests\Feature\Cabang;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Pengeluaran;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanPenjualanTest extends TestCase
{
    use RefreshDatabase;

    private function cabangAktif(string $nama = 'Cabang Dadok'): Cabang
    {
        return Cabang::factory()->create([
            'nama' => $nama,
            'is_active' => true,
        ]);
    }

    // ─── 1. Otorisasi & Menu Sidebar ──────────────────────────────────────────

    public function test_tamu_diarahkan_ke_login_dan_peran_lain_ditolak(): void
    {
        $cabang = $this->cabangAktif();

        $this->get(route('cabang.laporan'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->kasir()->for($cabang)->create())
            ->get(route('cabang.laporan'))
            ->assertForbidden();

        $this->actingAs(User::factory()->kurir()->for($cabang)->create())
            ->get(route('cabang.laporan'))
            ->assertRedirect(route('akses-ditolak'));

        auth('web')->logout();

        $this->actingAs(Pelanggan::factory()->create(), 'pelanggan')
            ->get(route('cabang.laporan'))
            ->assertForbidden();
    }

    public function test_menu_laporan_tampil_di_sidebar_untuk_admin_cabang_dan_super_admin_saja(): void
    {
        $cabang = $this->cabangAktif();
        $adminCabang = User::factory()->adminCabang()->for($cabang)->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $tautan = 'href="'.route('cabang.laporan').'"';

        $this->actingAs($adminCabang)
            ->get(route('cabang.laporan'))
            ->assertOk()
            ->assertSee($tautan, false)
            ->assertSee('Laporan');

        $this->actingAs($superAdmin)
            ->get(route('cabang.laporan'))
            ->assertOk()
            ->assertSee($tautan, false);

        $this->actingAs($kasir)
            ->get(route('kasir.transaksi'))
            ->assertOk()
            ->assertDontSee($tautan, false);
    }

    public function test_admin_cabang_dengan_cabang_nonaktif_melihat_peringatan_aman_tanpa_data_cabang_lain(): void
    {
        $cabangNonaktif = Cabang::factory()->create(['nama' => 'Cabang Tutup', 'is_active' => false]);
        $cabangLain = $this->cabangAktif('Cabang Rahasia');
        Transaksi::factory()->for($cabangLain)->create(['total_harga' => 60000]);

        $admin = User::factory()->adminCabang()->for($cabangNonaktif)->create();

        $this->actingAs($admin)
            ->get(route('cabang.laporan'))
            ->assertOk()
            ->assertSeeHtml('data-test="alert-cabang-nonaktif"')
            ->assertDontSee('Rp60.000')
            ->assertDontSee('Cabang Rahasia');
    }

    // ─── 2. Aturan Hitung Pendapatan, Pengeluaran, & Selisih ──────────────────

    public function test_hanya_transaksi_sah_yang_dihitung_dan_selisih_dihitung_tepat(): void
    {
        $cabang = $this->cabangAktif();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $hariIni = CarbonImmutable::today();

        // Sah: walk-in selesai (5 * 6.000 = 30.000)
        Transaksi::factory()->for($cabang)->create([
            'jenis_kanal' => Kanal::WalkIn,
            'jenis_item' => JenisItem::IsiUlang,
            'jumlah_galon' => 5,
            'total_harga' => 30000,
            'status' => StatusTransaksi::Selesai,
            'dicatat_oleh' => $kasir->id,
            'tanggal' => $hariIni->toDateString(),
        ]);

        // Sah: COD selesai (4 * 7.000 = 28.000)
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 4,
            'total_harga' => 28000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni->toDateString(),
        ]);

        // Sah: Canvassing tervalidasi (3 * 7.000 = 21.000)
        Transaksi::factory()->canvassing(StatusTransaksi::Tervalidasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'dicatat_oleh' => $kurir->id,
            'diverifikasi_oleh' => $kasir->id,
            'jumlah_galon' => 3,
            'total_harga' => 21000,
            'tanggal' => $hariIni->toDateString(),
        ]);

        // Tidak boleh dihitung: COD diproses, dijemput, diantar, dibatalkan; canvassing menunggu & ditolak
        foreach ([StatusTransaksi::Diproses, StatusTransaksi::Dijemput, StatusTransaksi::Diantar, StatusTransaksi::Dibatalkan] as $statusCod) {
            Transaksi::factory()->cod($statusCod)->for($cabang)->create([
                'kurir_id' => $kurir->id,
                'jumlah_galon' => 10,
                'total_harga' => 70000,
                'tanggal' => $hariIni->toDateString(),
            ]);
        }

        foreach ([StatusTransaksi::MenungguVerifikasi, StatusTransaksi::Ditolak] as $statusCanvassing) {
            Transaksi::factory()->canvassing($statusCanvassing)->for($cabang)->create([
                'kurir_id' => $kurir->id,
                'dicatat_oleh' => $kurir->id,
                'jumlah_galon' => 10,
                'total_harga' => 70000,
                'tanggal' => $hariIni->toDateString(),
            ]);
        }

        // Pengeluaran: 25.000 -> total pendapatan 79.000 - 25.000 = selisih 54.000
        Pengeluaran::factory()->for($cabang)->create([
            'user_id' => $admin->id,
            'kategori' => 'listrik_air',
            'jumlah' => 25000,
            'tanggal' => $hariIni->toDateString(),
        ]);

        Livewire::actingAs($admin)
            ->test('pages::cabang.laporan')
            ->assertSet('laporan.ringkasan.totalPendapatan', 79000)
            ->assertSet('laporan.ringkasan.totalTransaksi', 3)
            ->assertSet('laporan.ringkasan.totalGalon', 12)
            ->assertSet('laporan.ringkasan.totalPengeluaran', 25000)
            ->assertSet('laporan.ringkasan.selisih', 54000)
            ->assertSee('Rp79.000')
            ->assertSee('Rp25.000')
            ->assertSee('Rp54.000')
            ->assertSee('Surplus');
    }

    public function test_selisih_negatif_ditampilkan_sebagai_defisit(): void
    {
        $cabang = $this->cabangAktif();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $hariIni = CarbonImmutable::today();

        Transaksi::factory()->for($cabang)->create([
            'jumlah_galon' => 2,
            'total_harga' => 12000,
            'tanggal' => $hariIni->toDateString(),
        ]);

        Pengeluaran::factory()->for($cabang)->create([
            'user_id' => $admin->id,
            'kategori' => 'perawatan_mesin',
            'jumlah' => 50000,
            'tanggal' => $hariIni->toDateString(),
        ]);

        Livewire::actingAs($admin)
            ->test('pages::cabang.laporan')
            ->assertSet('laporan.ringkasan.selisih', -38000)
            ->assertSee('-Rp38.000')
            ->assertSee('Defisit');
    }

    // ─── 3. Filter Periode Harian, Mingguan, Bulanan & Navigasi ───────────────

    public function test_filter_periode_harian_mingguan_dan_bulanan_memisahkan_rentang_tanggal_dengan_benar(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-09 10:00:00'));

        try {
            $cabang = $this->cabangAktif();
            $admin = User::factory()->adminCabang()->for($cabang)->create();

            // Hari ini (Rabu, 9 Des 2026): 12.000
            Transaksi::factory()->for($cabang)->create([
                'jumlah_galon' => 2,
                'total_harga' => 12000,
                'tanggal' => '2026-12-09',
            ]);

            // Senin minggu yang sama (7 Des 2026): 18.000
            Transaksi::factory()->for($cabang)->create([
                'jumlah_galon' => 3,
                'total_harga' => 18000,
                'tanggal' => '2026-12-07',
            ]);

            // Awal bulan di minggu sebelumnya (2 Des 2026): 24.000
            Transaksi::factory()->for($cabang)->create([
                'jumlah_galon' => 4,
                'total_harga' => 24000,
                'tanggal' => '2026-12-02',
            ]);

            // Bulan lalu (30 Nov 2026): 30.000 (tidak boleh masuk Des 2026)
            Transaksi::factory()->for($cabang)->create([
                'jumlah_galon' => 5,
                'total_harga' => 30000,
                'tanggal' => '2026-11-30',
            ]);

            // Pengeluaran bulan lalu (29 Nov 2026): 10.000
            Pengeluaran::factory()->for($cabang)->create([
                'user_id' => $admin->id,
                'jumlah' => 10000,
                'tanggal' => '2026-11-29',
            ]);

            $komponen = Livewire::actingAs($admin)
                ->test('pages::cabang.laporan')
                ->assertSet('laporan.ringkasan.totalPendapatan', 12000);

            $komponen->set('periode', 'mingguan')
                ->assertSet('laporan.ringkasan.totalPendapatan', 30000);

            $komponen->set('periode', 'bulanan')
                ->assertSet('laporan.ringkasan.totalPendapatan', 54000)
                ->assertSet('laporan.ringkasan.totalPengeluaran', 0);

            // Mundur ke bulan November 2026
            $komponen->call('periodeSebelumnya')
                ->assertSet('laporan.ringkasan.totalPendapatan', 30000)
                ->assertSet('laporan.ringkasan.totalPengeluaran', 10000)
                ->assertSet('laporan.ringkasan.selisih', 20000);

            // Maju kembali ke Desember 2026 dan pastikan tidak bisa melompat ke masa depan
            $komponen->call('periodeBerikutnya')
                ->assertSet('laporan.ringkasan.totalPendapatan', 54000)
                ->assertSet('bisaKePeriodeBerikutnya', false);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_input_url_periode_atau_tanggal_tidak_sah_dinormalkan(): void
    {
        $cabang = $this->cabangAktif();
        $admin = User::factory()->adminCabang()->for($cabang)->create();

        Livewire::actingAs($admin)
            ->test('pages::cabang.laporan', [
                'periode' => 'tahunan',
                'tanggal' => '2099-01-01',
            ])
            ->assertSet('periode', 'harian')
            ->assertSet('tanggal', CarbonImmutable::today()->toDateString());
    }

    // ─── 4. Rekap Kinerja Kurir per Periode ───────────────────────────────────

    public function test_rekap_kinerja_kurir_menghitung_antaran_selesai_batal_galon_dan_setoran_tunai_cod(): void
    {
        $cabang = $this->cabangAktif();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kurirAndi = User::factory()->kurir()->for($cabang)->create(['name' => 'Andi Kurir']);
        $kurirBudi = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi Kurir']);
        $kurirNonaktif = User::factory()->kurir()->inactive()->for($cabang)->create(['name' => 'Kurir Lama']);
        $hariIni = CarbonImmutable::today()->toDateString();

        // Andi: 2 COD selesai Tunai (3 + 2 galon = 35.000), 1 COD selesai QR (4 galon = 28.000),
        // 1 COD dibatalkan (5 galon), 1 COD diantar (tidak dihitung), 1 canvassing tervalidasi Tunai (tidak masuk COD)
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'jumlah_galon' => 3,
            'total_harga' => 21000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'jumlah_galon' => 2,
            'total_harga' => 14000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'jumlah_galon' => 4,
            'total_harga' => 28000,
            'metode_bayar' => MetodePembayaran::Qr,
            'tanggal' => $hariIni,
        ]);
        Transaksi::factory()->cod(StatusTransaksi::Dibatalkan)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'jumlah_galon' => 5,
            'total_harga' => 35000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);
        Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'jumlah_galon' => 6,
            'total_harga' => 42000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);
        Transaksi::factory()->canvassing(StatusTransaksi::Tervalidasi)->for($cabang)->create([
            'kurir_id' => $kurirAndi->id,
            'dicatat_oleh' => $kurirAndi->id,
            'jumlah_galon' => 8,
            'total_harga' => 56000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);

        // Kurir nonaktif masih punya antaran COD pada hari ini -> tetap tampil pada periode tersebut
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create([
            'kurir_id' => $kurirNonaktif->id,
            'jumlah_galon' => 1,
            'total_harga' => 7000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'tanggal' => $hariIni,
        ]);

        $komponen = Livewire::actingAs($admin)->test('pages::cabang.laporan');

        $rekapKurir = collect($komponen->get('laporan')['rekapKurir'])->keyBy('kurirId');

        $this->assertSame([
            'antaranSelesai' => 3,
            'antaranDibatalkan' => 1,
            'galonTerantar' => 9,
            'setoranTunaiCod' => 35000,
        ], [
            'antaranSelesai' => $rekapKurir[$kurirAndi->id]['antaranSelesai'],
            'antaranDibatalkan' => $rekapKurir[$kurirAndi->id]['antaranDibatalkan'],
            'galonTerantar' => $rekapKurir[$kurirAndi->id]['galonTerantar'],
            'setoranTunaiCod' => $rekapKurir[$kurirAndi->id]['setoranTunaiCod'],
        ]);

        // Kurir aktif tanpa antaran tetap tercantum dengan nilai 0
        $this->assertSame(0, $rekapKurir[$kurirBudi->id]['antaranSelesai']);
        $this->assertSame(0, $rekapKurir[$kurirBudi->id]['setoranTunaiCod']);

        // Kurir nonaktif yang punya transaksi periode ini ikut tampil
        $this->assertSame(1, $rekapKurir[$kurirNonaktif->id]['antaranSelesai']);
        $this->assertSame(7000, $rekapKurir[$kurirNonaktif->id]['setoranTunaiCod']);
    }

    // ─── 5. Isolasi Cabang & Laporan Gabungan Super Admin ─────────────────────

    public function test_admin_cabang_terisolasi_dan_tidak_bisa_memanipulasi_filter_cabang(): void
    {
        $cabangA = $this->cabangAktif('Cabang Dadok');
        $cabangB = $this->cabangAktif('Cabang Lubuk Buaya');

        $adminA = User::factory()->adminCabang()->for($cabangA)->create();
        $kurirB = User::factory()->kurir()->for($cabangB)->create(['name' => 'Kurir Rahasia B']);

        Transaksi::factory()->for($cabangA)->create(['jumlah_galon' => 2, 'total_harga' => 12000]);
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabangB)->create([
            'kurir_id' => $kurirB->id,
            'jumlah_galon' => 10,
            'total_harga' => 70000,
        ]);
        Pengeluaran::factory()->for($cabangB)->create(['jumlah' => 90000]);

        Livewire::actingAs($adminA)
            ->test('pages::cabang.laporan', ['cabangFilter' => (string) $cabangB->id])
            ->set('cabangFilter', (string) $cabangB->id)
            ->assertSet('cabangFilter', '')
            ->assertSet('laporan.ringkasan.totalPendapatan', 12000)
            ->assertSet('laporan.ringkasan.totalPengeluaran', 0)
            ->assertDontSee('Kurir Rahasia B')
            ->assertDontSee('Rp70.000');
    }

    public function test_super_admin_melihat_gabungan_cabang_dan_dapat_memfilter_per_cabang(): void
    {
        $cabangA = $this->cabangAktif('Cabang Dadok');
        $cabangB = $this->cabangAktif('Cabang Lubuk Buaya');
        $superAdmin = User::factory()->superAdmin()->create();
        $kurirA = User::factory()->kurir()->for($cabangA)->create(['name' => 'Kurir A']);
        $kurirB = User::factory()->kurir()->for($cabangB)->create(['name' => 'Kurir B']);

        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabangA)->create([
            'kurir_id' => $kurirA->id,
            'jumlah_galon' => 5,
            'total_harga' => 35000,
            'metode_bayar' => MetodePembayaran::Tunai,
        ]);
        Pengeluaran::factory()->for($cabangA)->create(['jumlah' => 10000]);

        Transaksi::factory()->for($cabangB)->create([
            'jenis_kanal' => Kanal::WalkIn,
            'jumlah_galon' => 4,
            'total_harga' => 24000,
        ]);
        Pengeluaran::factory()->for($cabangB)->create(['jumlah' => 4000]);

        // Gabungan 2 cabang: pendapatan 59.000, pengeluaran 14.000, selisih 45.000
        $komponen = Livewire::actingAs($superAdmin)
            ->test('pages::cabang.laporan')
            ->assertSet('laporan.ringkasan.totalPendapatan', 59000)
            ->assertSet('laporan.ringkasan.totalPengeluaran', 14000)
            ->assertSet('laporan.ringkasan.selisih', 45000)
            ->assertSeeHtml('data-test="tabel-per-cabang"')
            ->assertSee('Cabang Dadok')
            ->assertSee('Cabang Lubuk Buaya')
            ->assertSee('Kurir A')
            ->assertSee('Kurir B');

        // Filter khusus Cabang Lubuk Buaya
        $komponen->set('cabangFilter', (string) $cabangB->id)
            ->assertSet('laporan.ringkasan.totalPendapatan', 24000)
            ->assertSet('laporan.ringkasan.totalPengeluaran', 4000)
            ->assertSet('laporan.ringkasan.selisih', 20000)
            ->assertDontSeeHtml('data-test="tabel-per-cabang"')
            ->assertSee('Kurir B')
            ->assertDontSee('Kurir A');
    }

    // ─── 6. Empty State & Escaping ────────────────────────────────────────────

    public function test_empty_state_dan_escaping_nama_cabang_serta_kurir(): void
    {
        $cabang = $this->cabangAktif('Cabang <script>alert(1)</script>');
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        User::factory()->kurir()->for($cabang)->create(['name' => 'Kurir <img src=x onerror=alert(1)>']);

        Livewire::actingAs($admin)
            ->test('pages::cabang.laporan')
            ->assertSet('laporan.ringkasan.totalPendapatan', 0)
            ->assertSeeHtml('data-test="pengeluaran-kategori-kosong"')
            ->assertSeeHtml('data-test="rekap-harian-kosong"')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
