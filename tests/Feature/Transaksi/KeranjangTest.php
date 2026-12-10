<?php

namespace Tests\Feature\Transaksi;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\DetailTransaksi;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\KeranjangService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Katalog galon baru dan keranjang beberapa produk di walk-in, COD manual, dan pesanan online.
 */
class KeranjangTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_has_partner_prices_and_only_refill_differs_per_channel(): void
    {
        $service = app(KeranjangService::class);
        $galonBaru = ['galon_tanpa_keran' => 145000, 'galon_tanpa_keran_air' => 150000, 'galon_keran' => 150000, 'galon_keran_air' => 155000];

        $this->assertSame(['isi_ulang' => 6000, ...$galonBaru], array_map(fn (array $produk): int => $produk['harga'], $service->katalog(Kanal::WalkIn)));
        $this->assertSame(['isi_ulang' => 7000, ...$galonBaru], array_map(fn (array $produk): int => $produk['harga'], $service->katalog(Kanal::Cod)));
    }

    public function test_walk_in_with_several_products_is_saved_with_details(): void
    {
        $admin = User::factory()->adminCabang()->create();

        Livewire::actingAs($admin)->test('pages::kasir.transaksi')
            ->set('keranjang.isi_ulang', '2')
            ->set('keranjang.galon_keran_air', '1')
            ->assertSeeHtml('data-test="ringkasan-galon_keran_air"')
            ->assertSee('Rp167.000')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('1× Galon baru dengan keran + air');

        $transaksi = Transaksi::query()->sole();
        $this->assertSame(JenisItem::Campuran, $transaksi->jenis_item);
        $this->assertSame(3, $transaksi->jumlah_galon);
        $this->assertSame(167000, $transaksi->total_harga);
        $this->assertSame($admin->id, $transaksi->dicatat_oleh);
        $this->assertSame($admin->cabang_id, $transaksi->cabang_id);
        $this->assertSame(
            [
                ['isi_ulang', 'Air isi ulang', 2, 6000, 12000],
                ['galon_keran_air', 'Galon baru dengan keran + air', 1, 155000, 155000],
            ],
            $transaksi->detail->map(fn (DetailTransaksi $baris): array => [$baris->produk, $baris->nama, $baris->jumlah, $baris->harga_satuan, $baris->subtotal])->all(),
        );
    }

    public function test_branch_admin_records_manual_cod_with_delivery_prices(): void
    {
        $admin = User::factory()->adminCabang()->create();

        Livewire::actingAs($admin)->test('pages::kasir.pesanan-cod')
            ->set('nama_pemesan', 'Bu Siti')
            ->set('no_hp_pemesan', '081234567890')
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->set('keranjang.isi_ulang', 2)
            ->set('keranjang.galon_tanpa_keran', 1)
            ->call('simpan')
            ->assertHasNoErrors();

        $pesanan = Transaksi::query()->sole();
        $this->assertSame(159000, $pesanan->total_harga);
        $this->assertSame(StatusTransaksi::Diproses, $pesanan->status);
        $this->assertSame($admin->id, $pesanan->dicatat_oleh);
        $this->assertSame(2, $pesanan->detail()->count());
    }

    public function test_customer_orders_new_gallon_without_swap_reminder(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $cabang = Cabang::factory()->create();

        Livewire::actingAs($pelanggan, 'pelanggan')->test('pages::pelanggan.pesan')
            ->assertSeeHtml('data-test="pengingat-galon-kosong"')
            ->set('keranjang.isi_ulang', 0)
            ->set('keranjang.galon_keran', 2)
            ->assertDontSeeHtml('data-test="pengingat-galon-kosong"')
            ->set('cabang_id', $cabang->id)
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('2× Galon baru dengan keran, tanpa air');

        $pesanan = Transaksi::query()->sole();
        $this->assertSame(JenisItem::GalonBaru, $pesanan->jenis_item);
        $this->assertSame(300000, $pesanan->total_harga);
        $this->assertSame($pelanggan->id, $pesanan->pelanggan_id);
    }

    public function test_online_limit_counts_all_products_together(): void
    {
        $komponen = Livewire::actingAs(Pelanggan::factory()->create(), 'pelanggan')->test('pages::pelanggan.pesan')
            ->set('cabang_id', Cabang::factory()->create()->id)
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->set('keranjang.isi_ulang', 20)
            ->set('keranjang.galon_keran', 1)
            ->call('simpan')
            ->assertHasErrors('keranjang')
            ->assertSee('Jumlah galon maksimal 20 per transaksi.');
        $this->assertDatabaseCount('transaksi', 0);

        $komponen->set('keranjang.isi_ulang', 19)->call('simpan')->assertHasNoErrors();
        $this->assertSame(20, Transaksi::query()->sole()->jumlah_galon);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function keranjangTidakSah(): array
    {
        return [
            'kosong' => [[]],
            'semua nol' => [['isi_ulang' => 0, 'galon_keran' => '']],
            'negatif' => [['isi_ulang' => 2, 'galon_keran' => -1]],
            'desimal' => [['isi_ulang' => '1.5']],
            'huruf' => [['isi_ulang' => 'dua']],
            'bersarang' => [['isi_ulang' => ['1']]],
            'boolean' => [['isi_ulang' => true]],
            'produk tidak ada' => [['isi_ulang' => 1, 'kopi' => 1]],
            'di atas batas' => [['isi_ulang' => 501]],
            'angka raksasa' => [['galon_keran' => '9223372036854775807']],
        ];
    }

    /**
     * @param  array<string, mixed>  $keranjang
     */
    #[DataProvider('keranjangTidakSah')]
    public function test_invalid_cart_is_not_saved(array $keranjang): void
    {
        Livewire::actingAs(User::factory()->kasir()->create())->test('pages::kasir.transaksi')
            ->set('keranjang', $keranjang)
            ->call('simpan')
            ->assertHasErrors('keranjang');

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
    }

    public function test_cart_error_is_shown_together_with_other_errors(): void
    {
        Livewire::actingAs(User::factory()->kasir()->create())->test('pages::kasir.pesanan-cod')
            ->set('keranjang.isi_ulang', 0)
            ->call('simpan')
            ->assertHasErrors(['keranjang', 'nama_pemesan', 'alamat_antar']);
    }

    public function test_order_and_details_are_rolled_back_when_history_fails(): void
    {
        RiwayatStatus::creating(function (): never {
            throw new RuntimeException('Riwayat gagal disimpan');
        });

        $this->assertThrows(fn () => Livewire::actingAs(User::factory()->kasir()->create())->test('pages::kasir.pesanan-cod')
            ->set('nama_pemesan', 'Bu Siti')
            ->set('no_hp_pemesan', '081234567890')
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->call('simpan'), RuntimeException::class);

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
    }

    public function test_price_change_does_not_alter_saved_order(): void
    {
        $transaksi = $this->pesanan(['galon_keran' => 1]);

        config(['auflow.galon_baru.galon_keran' => ['nama' => 'Nama baru', 'harga' => 999999]]);

        $detail = $transaksi->fresh()?->detail->sole();
        $this->assertSame(150000, $detail?->harga_satuan);
        $this->assertSame('Galon baru dengan keran, tanpa air', $detail?->nama);
    }

    public function test_order_contents_are_shown_on_every_order_page(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $cabang = Cabang::factory()->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $this->pesanan(['isi_ulang' => 2, 'galon_keran_air' => 1], ['cabang_id' => $cabang->id, 'pelanggan_id' => $pelanggan->id, 'kurir_id' => $kurir->id]);
        $isi = ['2× Air isi ulang', '1× Galon baru dengan keran + air'];
        $kasir = User::factory()->kasir()->for($cabang)->create();

        Livewire::actingAs($kasir)->test('pages::cabang.pesanan')->assertSeeInOrder($isi);
        Livewire::actingAs($kasir)->test('pages::cabang.transaksi')->assertSeeInOrder($isi);
        Livewire::actingAs($kurir)->test('pages::kurir.tugas')->assertSeeInOrder($isi);
        Livewire::actingAs($pelanggan, 'pelanggan')->test('pages::pelanggan.riwayat')->assertSeeInOrder($isi);
    }

    public function test_canvassing_without_details_still_shows_its_item(): void
    {
        $catatan = Transaksi::factory()->canvassing()->create(['jumlah_galon' => 4]);

        $this->assertSame([['nama' => 'Air isi ulang', 'jumlah' => 4]], $catatan->rincianItem());
    }

    public function test_migration_moves_old_transactions_into_details(): void
    {
        $isiUlang = Transaksi::factory()->cod()->create(['jumlah_galon' => 3]);
        $galonBaru = Transaksi::factory()->create(['jenis_item' => JenisItem::GalonBaru, 'jumlah_galon' => 2, 'total_harga' => 90000]);
        Transaksi::factory()->canvassing()->create();
        Schema::drop('detail_transaksi');

        (require database_path('migrations/2026_12_10_232336_create_detail_transaksi_table.php'))->up();

        $this->assertSame(
            [
                [$isiUlang->id, 'isi_ulang', 'Air isi ulang', 3, 7000, 21000],
                [$galonBaru->id, 'galon_baru', 'Galon kosong baru', 2, 45000, 90000],
            ],
            DetailTransaksi::query()->orderBy('id')->get()
                ->map(fn (DetailTransaksi $baris): array => [$baris->transaksi_id, $baris->produk, $baris->nama, $baris->jumlah, $baris->harga_satuan, $baris->subtotal])
                ->all(),
        );
        $this->assertSame(2, DB::table('detail_transaksi')->count());
    }

    public function test_service_rejects_cart_for_unknown_product(): void
    {
        $this->assertThrows(
            fn () => app(KeranjangService::class)->hitung(['kopi' => 1], Kanal::Cod, 20),
            ValidationException::class,
        );
    }

    /**
     * @param  array<string, int>  $keranjang
     * @param  array<string, mixed>  $atribut
     */
    private function pesanan(array $keranjang, array $atribut = []): Transaksi
    {
        $pesanan = new Transaksi;
        $pesanan->forceFill([
            'cabang_id' => Cabang::factory()->create()->id,
            'jenis_kanal' => Kanal::Cod,
            'metode_bayar' => MetodePembayaran::Tunai,
            'status' => StatusTransaksi::Diproses,
            'tanggal' => CarbonImmutable::today(),
            'nama_pemesan' => 'Bu Siti',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Merpati No. 12',
            ...$atribut,
        ]);

        return app(KeranjangService::class)->simpan($pesanan, $keranjang, KeranjangService::MAKSIMAL_STAF);
    }
}
