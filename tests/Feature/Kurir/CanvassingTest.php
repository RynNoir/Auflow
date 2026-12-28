<?php

namespace Tests\Feature\Kurir;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CanvassingService;
use App\Services\VerifikasiCanvassingService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Canvassing untuk Kurir di website dan CanvassingService.
 */
class CanvassingTest extends TestCase
{
    use RefreshDatabase;

    public function test_courier_records_a_sale_waiting_for_verification(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $kurir = User::factory()->kurir()->create();

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->set('jumlah', '4')
            ->assertSee('Rp28.000')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('jumlah', '1');

        $catatan = Transaksi::query()->sole();
        $this->assertSame(Kanal::Canvassing, $catatan->jenis_kanal);
        $this->assertSame(JenisItem::IsiUlang, $catatan->jenis_item);
        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatan->status);
        $this->assertSame(MetodePembayaran::Tunai, $catatan->metode_bayar);
        $this->assertSame(4, $catatan->jumlah_galon);
        $this->assertSame(28000, $catatan->total_harga);
        $this->assertSame('2026-12-10', $catatan->tanggal->toDateString());
        $this->assertSame([$kurir->cabang_id, $kurir->id, $kurir->id], [$catatan->cabang_id, $catatan->kurir_id, $catatan->dicatat_oleh]);
        $this->assertSame([null, null, null, null], [$catatan->pelanggan_id, $catatan->nama_pemesan, $catatan->no_hp_pemesan, $catatan->alamat_antar]);

        $riwayat = $catatan->riwayatStatus()->sole();
        $this->assertNull($riwayat->status_lama);
        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $riwayat->status_baru);
        $this->assertSame($kurir->id, $riwayat->diubah_oleh_staff);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'kosong' => ['', 'tunai', 'jumlah'],
            'nol' => ['0', 'tunai', 'jumlah'],
            'negatif' => ['-1', 'tunai', 'jumlah'],
            'di atas batas' => ['501', 'tunai', 'jumlah'],
            'desimal' => ['1.5', 'tunai', 'jumlah'],
            'huruf' => ['dua', 'tunai', 'jumlah'],
            'metode tidak dikenal' => ['1', 'utang', 'metode'],
            'qr tanpa konfirmasi' => ['1', 'qr', 'qrDikonfirmasi'],
        ];
    }

    #[DataProvider('isianTidakSah')]
    public function test_invalid_input_is_not_saved(string $jumlah, string $metode, string $kolomSalah): void
    {
        Livewire::actingAs(User::factory()->kurir()->create())->test('pages::kurir.canvassing')
            ->set('jumlah', $jumlah)
            ->set('metode', $metode)
            ->call('simpan')
            ->assertHasErrors($kolomSalah);

        $this->assertDatabaseCount('transaksi', 0);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function jumlahTepatDiBatas(): array
    {
        return ['satu' => ['1'], 'lima ratus' => ['500']];
    }

    #[DataProvider('jumlahTepatDiBatas')]
    public function test_quantity_at_the_limits_is_saved_with_confirmed_qr(string $jumlah): void
    {
        Livewire::actingAs(User::factory()->kurir()->create())->test('pages::kurir.canvassing')
            ->set('jumlah', $jumlah)
            ->set('metode', 'qr')
            ->set('qrDikonfirmasi', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $catatan = Transaksi::query()->sole();
        $this->assertSame((int) $jumlah, $catatan->jumlah_galon);
        $this->assertSame(MetodePembayaran::Qr, $catatan->metode_bayar);
    }

    public function test_courier_sees_only_own_records(): void
    {
        $kurir = User::factory()->kurir()->create();
        $milikSendiri = $this->catatan($kurir, StatusTransaksi::Tervalidasi);
        $milikRekan = $this->catatan(User::factory()->kurir()->for($kurir->cabang)->create(), StatusTransaksi::Ditolak);

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->assertSeeHtml('data-test="catatan-'.$milikSendiri->id.'"')
            ->assertDontSeeHtml('data-test="catatan-'.$milikRekan->id.'"')
            ->assertDontSeeHtml('data-test="perbaiki-'.$milikSendiri->id.'"');
    }

    public function test_rejected_record_is_fixed_then_accepted_by_cashier(): void
    {
        $this->travelTo('2026-12-09 09:00:00');
        $kurir = User::factory()->kurir()->create();
        $kasir = User::factory()->kasir()->for($kurir->cabang)->create();
        $catatan = $this->catatan($kurir, StatusTransaksi::MenungguVerifikasi, ['jumlah_galon' => 5]);
        app(VerifikasiCanvassingService::class)->tolak($catatan, $kasir, 'Jumlah <b>tidak cocok</b>');
        $this->travelTo('2026-12-10 09:00:00');

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->assertSeeHtml('Jumlah &lt;b&gt;tidak cocok&lt;/b&gt;')
            ->call('bukaPerbaiki', $catatan->id)
            ->assertSet('jumlahPerbaikan', '5')
            ->set('jumlahPerbaikan', '4')
            ->call('simpanPerbaikan')
            ->assertHasNoErrors()
            ->assertSet('modalPerbaiki', false);

        $catatan->refresh();
        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatan->status);
        $this->assertSame(4, $catatan->jumlah_galon);
        $this->assertSame(28000, $catatan->total_harga);
        $this->assertNull($catatan->diverifikasi_oleh);
        $this->assertSame('2026-12-09', $catatan->tanggal->toDateString());
        $riwayat = $catatan->riwayatStatus()->get()->last();
        $this->assertSame(StatusTransaksi::Ditolak, $riwayat?->status_lama);
        $this->assertSame('Diperbaiki kurir dari 5 galon (Tunai) menjadi 4 galon (Tunai).', $riwayat?->catatan);

        $hasil = app(VerifikasiCanvassingService::class)->terima($catatan, $kasir);
        $this->assertSame(StatusTransaksi::Tervalidasi, $hasil->status);
        $this->assertDatabaseCount('transaksi', 1);
    }

    /**
     * @return array<string, array{0: StatusTransaksi}>
     */
    public static function statusTidakBisaDiperbaiki(): array
    {
        return [
            'menunggu verifikasi' => [StatusTransaksi::MenungguVerifikasi],
            'tervalidasi' => [StatusTransaksi::Tervalidasi],
        ];
    }

    #[DataProvider('statusTidakBisaDiperbaiki')]
    public function test_only_rejected_records_can_be_fixed(StatusTransaksi $status): void
    {
        $kurir = User::factory()->kurir()->create();
        $catatan = $this->catatan($kurir, $status, ['jumlah_galon' => 5]);

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->call('bukaPerbaiki', $catatan->id)
            ->set('jumlahPerbaikan', '9')
            ->call('simpanPerbaikan')
            ->assertHasErrors('status');

        $this->assertSame(5, $catatan->fresh()?->jumlah_galon);
        $this->assertSame($status, $catatan->fresh()?->status);
    }

    public function test_record_of_another_courier_cannot_be_fixed(): void
    {
        $kurir = User::factory()->kurir()->create();
        $milikRekan = $this->catatan(User::factory()->kurir()->for($kurir->cabang)->create(), StatusTransaksi::Ditolak, ['jumlah_galon' => 5]);

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->set('perbaikiId', $milikRekan->id)
            ->set('jumlahPerbaikan', '9')
            ->call('simpanPerbaikan')
            ->assertNotFound();

        $this->assertThrows(
            fn () => app(CanvassingService::class)->perbaiki($milikRekan, $kurir, 9, MetodePembayaran::Tunai),
            AuthorizationException::class,
        );

        $this->assertSame(5, $milikRekan->fresh()?->jumlah_galon);
    }

    public function test_service_rejects_other_roles_inactive_branch_and_invalid_quantity(): void
    {
        $service = app(CanvassingService::class);
        $kurirCabangNonaktif = User::factory()->kurir()->for(Cabang::factory()->state(['is_active' => false]))->create();

        foreach ([User::factory()->kasir()->create(), User::factory()->kurir()->inactive()->create(), $kurirCabangNonaktif] as $staf) {
            $this->assertThrows(fn () => $service->catat($staf, 1, MetodePembayaran::Tunai), AuthorizationException::class);
        }

        $this->assertThrows(fn () => $service->catat(User::factory()->kurir()->create(), 501, MetodePembayaran::Tunai), ValidationException::class);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_courier_with_inactive_branch_cannot_record(): void
    {
        $kurir = User::factory()->kurir()->for(Cabang::factory()->state(['is_active' => false]))->create();

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->assertSeeHtml('data-test="alert-cabang-nonaktif"')
            ->call('simpan')
            ->assertForbidden();

        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_catatan_card_displays_recorded_time(): void
    {
        $kurir = User::factory()->kurir()->create();
        $catatan = $this->catatan($kurir, StatusTransaksi::MenungguVerifikasi);
        $catatan->forceFill(['created_at' => CarbonImmutable::parse('2026-12-28 17:08:00')])->save();

        Livewire::actingAs($kurir)->test('pages::kurir.canvassing')
            ->assertSee('17:08');
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function catatan(User $kurir, StatusTransaksi $status, array $atribut = []): Transaksi
    {
        return Transaksi::factory()->canvassing($status)->create(['cabang_id' => $kurir->cabang_id, 'kurir_id' => $kurir->id, ...$atribut]);
    }
}
