<?php

namespace Tests\Feature\Transaksi;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\LokasiAntarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Tautan lokasi Google Maps (opsional) pada pesanan antar untuk memudahkan kurir.
 */
class LokasiAntarTest extends TestCase
{
    use RefreshDatabase;

    private const TAUTAN = 'https://maps.app.goo.gl/AbCdEf123';

    /**
     * @return array<string, array{string, bool}>
     */
    public static function tautanProvider(): array
    {
        return [
            'tautan bagikan aplikasi' => ['https://maps.app.goo.gl/AbCdEf123', true],
            'tombol lokasi saya' => ['https://www.google.com/maps?q=-0.912345,100.354321', true],
            'bagikan lokasi WhatsApp' => ['https://maps.google.com/?q=-0.9,100.35', true],
            'google.co.id/maps' => ['https://www.google.co.id/maps/place/Padang', true],
            'goo.gl/maps lama' => ['https://goo.gl/maps/xyz', true],
            'bukan https' => ['http://maps.app.goo.gl/AbCdEf123', false],
            'domain lain' => ['https://contoh-jahat.com/maps', false],
            'domain menyamar' => ['https://maps.app.goo.gl.contoh-jahat.com/x', false],
            'google bukan peta' => ['https://www.google.com/search?q=galon', false],
            'kredensial di url' => ['https://maps.google.com@contoh-jahat.com/', false],
            'bukan url' => ['Jl. Merpati No. 12', false],
        ];
    }

    #[DataProvider('tautanProvider')]
    public function test_only_https_google_maps_links_are_accepted(string $tautan, bool $sah): void
    {
        $this->assertSame($sah, app(LokasiAntarService::class)->sah($tautan));
    }

    public function test_link_is_taken_from_pasted_share_text(): void
    {
        $service = app(LokasiAntarService::class);

        $this->assertSame(self::TAUTAN, $service->normalisasi("Rumah Bu Siti\n".self::TAUTAN.'.'));
        $this->assertNull($service->normalisasi('   '));
    }

    public function test_customer_order_saves_the_pasted_location_and_shows_it_in_history(): void
    {
        $pelanggan = Pelanggan::factory()->create();

        $this->pesanOnline($pelanggan, 'Lokasi rumah saya '.self::TAUTAN)->assertHasNoErrors();

        $this->assertSame(self::TAUTAN, Transaksi::query()->sole()->lokasi_antar);
        Livewire::actingAs($pelanggan, 'pelanggan')->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('data-test="lokasi-terlampir"');
    }

    public function test_location_is_optional_and_invalid_links_are_rejected(): void
    {
        $pelanggan = Pelanggan::factory()->create();

        $this->pesanOnline($pelanggan, 'https://contoh-jahat.com/maps')->assertHasErrors('lokasi_antar');
        $this->assertDatabaseCount('transaksi', 0);

        $this->pesanOnline($pelanggan, '')->assertHasNoErrors();
        $this->assertNull(Transaksi::query()->sole()->lokasi_antar);
    }

    public function test_staff_order_location_is_shown_to_branch_staff_and_the_assigned_courier_only(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();

        Livewire::actingAs($kasir)->test('pages::kasir.pesanan-cod')
            ->call('pilihModePelanggan', 'baru')
            ->set('no_hp_pemesan', '081234567890')
            ->set('nama_pemesan', 'Bu Siti')
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->set('lokasi_antar', self::TAUTAN)
            ->call('simpan')
            ->assertHasNoErrors();

        $pesanan = Transaksi::query()->sole();
        $this->assertSame(self::TAUTAN, $pesanan->lokasi_antar);

        $this->actingAs($kasir)->get(route('cabang.pesanan'))->assertSee(self::TAUTAN, false);
        $this->actingAs(User::factory()->kasir()->create())->get(route('cabang.pesanan'))->assertDontSee(self::TAUTAN, false);

        $pesanan->forceFill(['kurir_id' => $kurir->id, 'status' => StatusTransaksi::Dijemput])->save();
        $this->actingAs($kurir)->get(route('kurir.tugas'))->assertSee(self::TAUTAN, false);
        $this->actingAs(User::factory()->kurir()->for($cabang)->create())->get(route('kurir.tugas'))->assertDontSee(self::TAUTAN, false);
    }

    public function test_api_saves_the_location_and_returns_it_to_the_courier(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;
        $pesanan = [
            'nama_pemesan' => 'Bu Siti',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Merpati No. 12',
            'jumlah_galon' => 2,
            'metode_bayar' => 'tunai',
        ];

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [...$pesanan, 'lokasi_antar' => 'https://contoh-jahat.com/x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lokasi_antar');

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [...$pesanan, 'lokasi_antar' => 'Share lokasi '.self::TAUTAN])
            ->assertCreated()
            ->assertJsonPath('data.lokasi_antar', self::TAUTAN);

        $kurir = User::factory()->kurir()->for($cabang)->create();
        Transaksi::query()->sole()->forceFill(['kurir_id' => $kurir->id, 'status' => StatusTransaksi::Dijemput])->save();
        $this->app['auth']->forgetGuards();

        $this->withToken($kurir->createToken('flutter-kurir')->plainTextToken)->getJson('/api/v1/kurir/tugas')
            ->assertOk()
            ->assertJsonPath('data.0.lokasi_antar', self::TAUTAN);
    }

    private function pesanOnline(Pelanggan $pelanggan, string $lokasi): Testable
    {
        return Livewire::actingAs($pelanggan, 'pelanggan')->test('pages::pelanggan.pesan')
            ->set('cabang_id', Cabang::factory()->create()->id)
            ->set('alamat_antar', 'Jl. Merpati No. 12')
            ->set('lokasi_antar', $lokasi)
            ->call('simpan');
    }
}
