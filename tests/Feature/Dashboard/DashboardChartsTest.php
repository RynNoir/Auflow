<?php

namespace Tests\Feature\Dashboard;

use App\Enums\Kanal;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));
        config(['auflow.harga.walk_in' => 6000, 'auflow.harga.cod' => 7000]);
    }

    public function test_grafik_super_admin_menghitung_hanya_transaksi_selesai_dan_mengikuti_periode(): void
    {
        $cabangA = Cabang::factory()->create(['nama' => 'Cabang Alpha', 'is_active' => true]);
        $cabangB = Cabang::factory()->create(['nama' => 'Cabang Beta', 'is_active' => true]);

        // Hari ini (20 Okt): 2 transaksi sah
        Transaksi::factory()->for($cabangA)->create(['jumlah_galon' => 2, 'tanggal' => '2026-10-20']); // walk-in 12.000
        Transaksi::factory()->for($cabangB)->cod()->create(['jumlah_galon' => 1, 'tanggal' => '2026-10-20']); // cod 7.000

        // Tanggal lain bulan ini (5 Okt): 1 canvassing tervalidasi
        Transaksi::factory()->for($cabangA)->canvassing()->create(['jumlah_galon' => 3, 'tanggal' => '2026-10-05']); // 21.000

        // Tidak boleh dihitung: masih berjalan, dibatalkan, menunggu verifikasi, ditolak, dan bulan lalu
        Transaksi::factory()->for($cabangA)->cod(StatusTransaksi::Diproses)->create(['jumlah_galon' => 10, 'tanggal' => '2026-10-20']);
        Transaksi::factory()->for($cabangA)->cod(StatusTransaksi::Diantar)->create(['jumlah_galon' => 10, 'tanggal' => '2026-10-20']);
        Transaksi::factory()->for($cabangA)->cod(StatusTransaksi::Dibatalkan)->create(['jumlah_galon' => 10, 'tanggal' => '2026-10-20']);
        Transaksi::factory()->for($cabangA)->canvassing(StatusTransaksi::MenungguVerifikasi)->create(['jumlah_galon' => 10, 'tanggal' => '2026-10-20']);
        Transaksi::factory()->for($cabangA)->canvassing(StatusTransaksi::Ditolak)->create(['jumlah_galon' => 10, 'tanggal' => '2026-10-20']);
        Transaksi::factory()->for($cabangA)->create(['jumlah_galon' => 5, 'tanggal' => '2026-09-30']);

        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin, 'web');

        // Periode: hari_ini
        $hariIni = Livewire::test('pages::dashboard')->instance()->ringkasan['grafik'];
        $this->assertCount(1, $hariIni['trenHarian']['labels']);
        $this->assertSame([19000], $hariIni['trenHarian']['pendapatan']);
        $this->assertSame([2], $hariIni['trenHarian']['jumlahTransaksi']);
        $this->assertTrue($hariIni['trenHarian']['adaData']);
        $this->assertSame([1, 1, 0], $hariIni['distribusiKanal']['jumlah']);
        $this->assertSame([50, 50, 0], $hariIni['distribusiKanal']['persen']);
        $this->assertSame(['Cabang Alpha', 'Cabang Beta'], $hariIni['perbandinganCabang']['labels']);
        $this->assertSame([12000, 7000], $hariIni['perbandinganCabang']['pendapatan']);

        // Periode: bulan_ini (20 hari kontinu: 1 Okt - 20 Okt)
        $bulanIni = Livewire::test('pages::dashboard')
            ->set('periode', 'bulan_ini')
            ->instance()->ringkasan['grafik'];

        $this->assertCount(20, $bulanIni['trenHarian']['labels']);
        $this->assertSame(40000, array_sum($bulanIni['trenHarian']['pendapatan']));
        $this->assertSame(3, array_sum($bulanIni['trenHarian']['jumlahTransaksi']));
        // Hari ke-5 (index 4) berisi canvassing Rp21.000
        $this->assertSame(21000, $bulanIni['trenHarian']['pendapatan'][4]);
        $this->assertSame(1, $bulanIni['trenHarian']['jumlahTransaksi'][4]);
        // Hari ke-20 (index 19) berisi walk-in + cod Rp19.000
        $this->assertSame(19000, $bulanIni['trenHarian']['pendapatan'][19]);
        $this->assertSame(2, $bulanIni['trenHarian']['jumlahTransaksi'][19]);
        // Hari tanpa transaksi terisi 0
        $this->assertSame(0, $bulanIni['trenHarian']['pendapatan'][0]);
        $this->assertSame([1, 1, 1], $bulanIni['distribusiKanal']['jumlah']);
        $this->assertSame([33, 33, 33], $bulanIni['distribusiKanal']['persen']);
        $this->assertSame([33000, 7000], $bulanIni['perbandinganCabang']['pendapatan']);
    }

    public function test_keempat_grafik_tampil_pada_halaman_dashboard_super_admin(): void
    {
        $cabang = Cabang::factory()->create(['nama' => 'Cabang <script>alert(1)</script>', 'is_active' => true]);
        Transaksi::factory()->for($cabang)->create(['jumlah_galon' => 2]);

        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin, 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-test="grafik-tren-pendapatan"', false)
            ->assertSee('data-test="grafik-jenis-layanan"', false)
            ->assertSee('data-test="grafik-perbandingan-cabang"', false)
            ->assertSee('data-test="grafik-jumlah-transaksi"', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_grafik_admin_cabang_terisolasi_hanya_untuk_cabangnya_sendiri(): void
    {
        $cabangA = Cabang::factory()->create(['nama' => 'Cabang Sendiri', 'is_active' => true]);
        $cabangB = Cabang::factory()->create(['nama' => 'Cabang Lain', 'is_active' => true]);
        $adminA = User::factory()->adminCabang()->for($cabangA)->create();

        // Transaksi cabang sendiri
        Transaksi::factory()->for($cabangA)->create(['jumlah_galon' => 3, 'tanggal' => '2026-10-20']); // walk-in 18.000
        Transaksi::factory()->for($cabangA)->cod()->create(['jumlah_galon' => 2, 'tanggal' => '2026-10-10']); // cod 14.000
        // Transaksi cabang lain (tidak boleh masuk grafik Admin A)
        Transaksi::factory()->for($cabangB)->create(['jumlah_galon' => 20, 'tanggal' => '2026-10-20']); // 120.000
        Transaksi::factory()->for($cabangB)->canvassing()->create(['jumlah_galon' => 20, 'tanggal' => '2026-10-10']); // 140.000

        $this->actingAs($adminA, 'web');

        $hariIni = Livewire::test('pages::dashboard-cabang', ['cabang' => $cabangA])
            ->instance()->ringkasan['grafik'];

        $this->assertSame([18000], $hariIni['trenHarian']['pendapatan']);
        $this->assertSame([1], $hariIni['trenHarian']['jumlahTransaksi']);
        $this->assertSame([1, 0, 0], $hariIni['distribusiKanal']['jumlah']);
        $this->assertSame([100, 0, 0], $hariIni['distribusiKanal']['persen']);

        $bulanIni = Livewire::test('pages::dashboard-cabang', ['cabang' => $cabangA])
            ->set('periode', 'bulan_ini')
            ->instance()->ringkasan['grafik'];

        $this->assertCount(20, $bulanIni['trenHarian']['labels']);
        $this->assertSame(32000, array_sum($bulanIni['trenHarian']['pendapatan']));
        $this->assertSame(2, array_sum($bulanIni['trenHarian']['jumlahTransaksi']));
        $this->assertSame([1, 1, 0], $bulanIni['distribusiKanal']['jumlah']);
        $this->assertSame([50, 50, 0], $bulanIni['distribusiKanal']['persen']);

        // Pastikan HTML hanya memuat 3 grafik cabang (tanpa grafik perbandingan antar cabang)
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-test="grafik-cabang-tren-pendapatan"', false)
            ->assertSee('data-test="grafik-cabang-jenis-layanan"', false)
            ->assertSee('data-test="grafik-cabang-jumlah-transaksi"', false)
            ->assertDontSee('data-test="grafik-perbandingan-cabang"', false)
            ->assertDontSee('120000')
            ->assertDontSee('140000');
    }

    public function test_empty_state_grafik_muncul_saat_tidak_ada_transaksi_selesai(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();

        $this->actingAs($superAdmin, 'web');
        $grafikSa = Livewire::test('pages::dashboard')->instance()->ringkasan['grafik'];
        $this->assertFalse($grafikSa['trenHarian']['adaData']);
        $this->assertFalse($grafikSa['distribusiKanal']['adaData']);
        $this->assertFalse($grafikSa['perbandinganCabang']['adaData']);

        $this->actingAs($admin, 'web');
        $grafikCb = Livewire::test('pages::dashboard-cabang', ['cabang' => $cabang])->instance()->ringkasan['grafik'];
        $this->assertFalse($grafikCb['trenHarian']['adaData']);
        $this->assertFalse($grafikCb['distribusiKanal']['adaData']);

        $this->assertSame(
            [Kanal::WalkIn->label(), Kanal::Cod->label(), Kanal::Canvassing->label()],
            $grafikCb['distribusiKanal']['labels']
        );
    }
}
