<?php

namespace Tests\Feature\Cabang;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\KeranjangService;
use App\Services\LaporanPenjualanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Isi ulang dan galon baru dibedakan di dasbor, laporan, dan teks pesanan.
 */
class ProdukTerjualTest extends TestCase
{
    use RefreshDatabase;

    private Cabang $cabang;

    private User $kurir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 10:00:00');
        $this->cabang = Cabang::factory()->create();
        $this->kurir = User::factory()->kurir()->for($this->cabang)->create();
    }

    public function test_report_separates_new_gallons_without_changing_totals(): void
    {
        $this->isiPenjualan();

        $laporan = app(LaporanPenjualanService::class)->buatLaporan(CarbonImmutable::today(), CarbonImmutable::today(), $this->cabang->id);

        $this->assertSame(13, $laporan['ringkasan']['totalGalon']);
        $this->assertSame(2, $laporan['ringkasan']['totalGalonBaru']);
        $this->assertSame(372000, $laporan['ringkasan']['totalPendapatan']);
        $this->assertSame(
            [
                ['produk' => 'isi_ulang', 'nama' => 'Air isi ulang', 'jumlah' => 11, 'pendapatan' => 72000],
                ['produk' => 'galon_keran', 'nama' => 'Galon baru dengan keran, tanpa air', 'jumlah' => 2, 'pendapatan' => 300000],
            ],
            $laporan['perProduk'],
        );
        $this->assertSame(
            ['walk_in' => [6, 1], 'cod' => [3, 1], 'canvassing' => [4, 0]],
            collect($laporan['perKanal'])->mapWithKeys(fn (array $baris): array => [$baris['kanal']->value => [$baris['jumlahGalon'], $baris['jumlahGalonBaru']]])->all(),
        );
        $this->assertSame([13, 2], [$laporan['rekapHarian'][0]['jumlahGalon'], $laporan['rekapHarian'][0]['jumlahGalonBaru']]);

        $rekapKurir = collect($laporan['rekapKurir'])->firstWhere('kurirId', $this->kurir->id);
        $this->assertSame([3, 1], [$rekapKurir['galonTerantar'], $rekapKurir['galonBaruTerantar']]);
    }

    public function test_dashboards_and_report_name_the_new_gallons(): void
    {
        $this->isiPenjualan();
        $admin = User::factory()->adminCabang()->for($this->cabang)->create();

        Livewire::actingAs($admin)->test('pages::dashboard-cabang', ['cabang' => $this->cabang])
            ->assertSee('5 isi ulang + 1 galon baru')
            ->assertSeeHtml('data-test="produk-terjual-galon_keran"');
        Livewire::actingAs($admin)->test('pages::cabang.laporan')
            ->assertSee('11 isi ulang + 2 galon baru')
            ->assertSeeHtml('data-test="produk-terjual-galon_keran"');
        Livewire::actingAs(User::factory()->superAdmin()->create())->test('pages::dashboard')
            ->assertSee('5 isi ulang + 1 galon baru')
            ->assertSeeHtml('data-test="produk-terjual-galon_keran"');
    }

    public function test_other_branches_and_unfinished_orders_are_not_counted(): void
    {
        $this->penjualan(['galon_keran' => 1], Kanal::WalkIn, StatusTransaksi::Selesai, Cabang::factory()->create());
        $this->penjualan(['galon_keran' => 1], Kanal::Cod, StatusTransaksi::Diproses);
        $this->penjualan(['galon_keran' => 1], Kanal::Cod, StatusTransaksi::Dibatalkan);

        Livewire::actingAs(User::factory()->adminCabang()->for($this->cabang)->create())
            ->test('pages::dashboard-cabang', ['cabang' => $this->cabang])
            ->assertSeeHtml('data-test="produk-terjual-kosong"')
            ->assertDontSee('galon baru');
    }

    public function test_old_new_gallon_sale_without_details_is_still_counted_as_new(): void
    {
        Transaksi::factory()->for($this->cabang)->create(['jenis_item' => JenisItem::GalonBaru, 'jumlah_galon' => 2, 'total_harga' => 90000]);

        $laporan = app(LaporanPenjualanService::class)->buatLaporan(CarbonImmutable::today(), CarbonImmutable::today(), $this->cabang->id);

        $this->assertSame(2, $laporan['ringkasan']['totalGalonBaru']);
        $this->assertSame(2, $laporan['rekapHarian'][0]['jumlahGalonBaru']);
        $this->assertSame('Galon baru (jenis lama)', $laporan['perProduk'][0]['nama']);
    }

    /**
     * @return array<string, array{0: array<string, int>, 1: string}>
     */
    public static function isiPesanan(): array
    {
        return [
            'isi ulang saja' => [['isi_ulang' => 3], '3 galon'],
            'galon baru saja' => [['galon_keran' => 1, 'galon_keran_air' => 1], '2 galon baru'],
            'campuran' => [['isi_ulang' => 2, 'galon_keran' => 1], '2 isi ulang + 1 galon baru'],
        ];
    }

    /**
     * @param  array<string, int>  $keranjang
     */
    #[DataProvider('isiPesanan')]
    public function test_order_text_names_the_gallon_type(array $keranjang, string $harapan): void
    {
        $this->assertSame($harapan, $this->penjualan($keranjang, Kanal::Cod, StatusTransaksi::Diproses)->ringkasanGalon());
    }

    /**
     * Walk-in 5 isi ulang + 1 baru, COD 2 isi ulang + 1 baru, canvassing 4 isi ulang.
     */
    private function isiPenjualan(): void
    {
        $this->penjualan(['isi_ulang' => 5, 'galon_keran' => 1], Kanal::WalkIn, StatusTransaksi::Selesai);
        $this->penjualan(['isi_ulang' => 2, 'galon_keran' => 1], Kanal::Cod, StatusTransaksi::Selesai);
        Transaksi::factory()->canvassing()->for($this->cabang)->create(['jumlah_galon' => 4, 'kurir_id' => $this->kurir->id]);
    }

    /**
     * @param  array<string, int>  $keranjang
     */
    private function penjualan(array $keranjang, Kanal $kanal, StatusTransaksi $status, ?Cabang $cabang = null): Transaksi
    {
        $transaksi = new Transaksi;
        $transaksi->cabang_id = ($cabang ?? $this->cabang)->id;
        $transaksi->kurir_id = $kanal === Kanal::Cod ? $this->kurir->id : null;
        $transaksi->jenis_kanal = $kanal;
        $transaksi->metode_bayar = MetodePembayaran::Tunai;
        $transaksi->status = $status;
        $transaksi->tanggal = CarbonImmutable::today();

        return app(KeranjangService::class)->simpan($transaksi, $keranjang, KeranjangService::MAKSIMAL_STAF);
    }
}
