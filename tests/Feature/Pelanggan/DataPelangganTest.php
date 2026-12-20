<?php

namespace Tests\Feature\Pelanggan;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Notifications\PesananBaruNotification;
use App\Notifications\StatusPesananBerubahNotification;
use App\Services\DataPelangganService;
use App\Services\StatusPesananService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * [US-33] Data pelanggan dari COD manual dan akun pelanggan menyatu lewat nomor HP.
 */
class DataPelangganTest extends TestCase
{
    use RefreshDatabase;

    private const NOMOR = '081234567890';

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = User::factory()->kasir()->create();
    }

    // ---------------------------------------------------------------- COD manual

    public function test_new_number_is_saved_and_reused_for_the_next_order(): void
    {
        $this->pesanManual('Bu Siti', 'Jl. Merpati No. 12')->assertHasNoErrors();

        $pelanggan = Pelanggan::query()->sole();
        $this->assertSame(['Bu Siti', '6281234567890', 'Jl. Merpati No. 12', $this->kasir->id], [$pelanggan->nama, $pelanggan->no_hp, $pelanggan->alamat, $pelanggan->disimpan_oleh]);
        $this->assertFalse($pelanggan->punyaAkun());

        // Format nomor lain dan Admin Cabang dari cabang lain tetap menemukan data yang sama.
        Livewire::actingAs(User::factory()->adminCabang()->create())->test('pages::kasir.pesanan-cod')
            ->set('no_hp_pemesan', '+62 812-3456-7890')
            ->assertSet('nama_pemesan', 'Bu Siti')
            ->assertSet('alamat_antar', 'Jl. Merpati No. 12')
            ->assertSeeHtml('data-test="pelanggan-ditemukan"')
            ->set('alamat_antar', 'Jl. Kenari No. 3')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Jl. Kenari No. 3', Pelanggan::query()->sole()->alamat);
        $this->assertSame(2, Transaksi::query()->where('pelanggan_id', $pelanggan->id)->count());
    }

    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function nomorTanpaHasil(): array
    {
        return [
            'nomor baru' => ['089999999999', 'baru'],
            'sebagian nomor' => ['0812345', null],
            'berisi huruf' => ['08123456789a', null],
            'kosong' => ['', null],
        ];
    }

    #[DataProvider('nomorTanpaHasil')]
    public function test_lookup_needs_the_complete_number(string $nomor, ?string $status): void
    {
        Pelanggan::factory()->dariStaf()->create(['nama' => 'Bu Siti', 'no_hp' => '6281234567890']);

        Livewire::actingAs($this->kasir)->test('pages::kasir.pesanan-cod')
            ->set('no_hp_pemesan', $nomor)
            ->assertSet('statusPelanggan', $status)
            ->assertSet('nama_pemesan', '')
            ->assertDontSee('Bu Siti');
    }

    public function test_staff_order_does_not_change_a_registered_account(): void
    {
        $akun = Pelanggan::factory()->create(['nama' => 'Siti', 'no_hp' => '6281234567890', 'alamat' => 'Jl. Asli No. 1']);

        $this->pesanManual('Nama Lain', 'Jl. Kantor No. 9')->assertHasNoErrors();

        $this->assertSame(['Siti', 'Jl. Asli No. 1'], [$akun->fresh()?->nama, $akun->fresh()?->alamat]);
        $pesanan = Transaksi::query()->sole();
        $this->assertSame([$akun->id, 'Nama Lain', 'Jl. Kantor No. 9'], [$pesanan->pelanggan_id, $pesanan->nama_pemesan, $pesanan->alamat_antar]);
    }

    public function test_staff_order_for_saved_customer_is_still_labelled_manual(): void
    {
        $rekan = User::factory()->adminCabang()->for($this->kasir->cabang)->create();
        Notification::fake();

        $this->pesanManual('Bu Siti', 'Jl. Merpati No. 12');

        Notification::assertSentTo($rekan, PesananBaruNotification::class, fn (PesananBaruNotification $notifikasi): bool => $notifikasi->toArray($rekan)['judul'] === 'Pesanan COD baru');
        Livewire::actingAs($this->kasir)->test('pages::cabang.pesanan')->assertSee('Manual')->assertDontSee('Online');
    }

    // ---------------------------------------------------------------- pendaftaran

    public function test_registration_continues_staff_data_but_hides_it_until_confirmed(): void
    {
        $this->pesanManual('Bu Siti', 'Jl. Rahasia No. 12');
        $data = Pelanggan::query()->sole();

        $this->daftar()->assertRedirect(route('home'));

        $akun = Pelanggan::query()->sole();
        $this->assertSame($data->id, $akun->id);
        $this->assertAuthenticatedAs($akun, 'pelanggan');
        $this->assertSame('Pendaftar', $akun->nama);

        foreach (['pelanggan.riwayat', 'pelanggan.pesan'] as $rute) {
            $this->get(route($rute))->assertOk()->assertDontSee('Jl. Rahasia No. 12')->assertDontSee('Bu Siti');
        }

        $this->get(route('pelanggan.riwayat'))->assertSeeHtml('data-test="konfirmasi-nomor"')->assertSee($akun->fresh()?->kode_konfirmasi);
    }

    public function test_number_with_an_account_is_still_rejected(): void
    {
        Pelanggan::factory()->create(['no_hp' => '6281234567890']);

        $this->daftar()->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('pelanggan', 1);
        $this->assertGuest('pelanggan');
    }

    public function test_staff_data_cannot_be_used_to_log_in(): void
    {
        Pelanggan::factory()->dariStaf()->create(['no_hp' => '6281234567890']);

        $this->post(route('customer.login.store'), ['phone' => self::NOMOR, 'password' => 'password'])->assertSessionHasErrors('phone');

        $this->assertGuest('pelanggan');
    }

    public function test_orders_recorded_after_someone_else_registered_stay_hidden(): void
    {
        $this->daftar();
        $akun = Pelanggan::query()->sole();
        $akun->forceFill(['alamat' => 'Alamat palsu'])->save();
        Notification::fake();

        $this->pesanManual('Bu Siti', 'Jl. Rahasia No. 12');
        $pesanan = Transaksi::query()->sole();
        $pesanan->kurir()->associate(User::factory()->kurir()->for($this->kasir->cabang)->create())->save();
        app(StatusPesananService::class)->ubahStatus($pesanan, StatusTransaksi::Dijemput, $this->kasir);

        Livewire::actingAs($akun, 'pelanggan')->test('pages::pelanggan.riwayat')
            ->assertDontSee('Jl. Rahasia No. 12')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertNotFound();
        $this->assertThrows(fn () => app(StatusPesananService::class)->batalkan($pesanan, $akun, 'Coba'), AuthorizationException::class);
        Notification::assertNotSentTo($akun, StatusPesananBerubahNotification::class);

        // Kasir tetap mendapat isian dari catatan depot, bukan dari akun yang belum dikonfirmasi.
        $this->assertSame(['nama' => 'Bu Siti', 'alamat' => 'Jl. Rahasia No. 12'], app(DataPelangganService::class)->isianPesanan($akun));
    }

    public function test_online_orders_are_visible_without_confirmation(): void
    {
        $akun = Pelanggan::factory()->create();
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create(['pelanggan_id' => $akun->id, 'alamat_antar' => 'Jl. Sendiri No. 5']);

        Livewire::actingAs($akun, 'pelanggan')->test('pages::pelanggan.riwayat')
            ->assertSee('Jl. Sendiri No. 5')
            ->assertDontSeeHtml('data-test="konfirmasi-nomor"')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertSet('modalBatal', true);
    }

    // ---------------------------------------------------------------- akun Google

    public function test_google_account_absorbs_staff_data_when_completing_the_number(): void
    {
        $this->pesanManual('Bu Siti', 'Jl. Rahasia No. 12');
        $akun = Pelanggan::factory()->google()->create(['nama' => 'Siti Google']);

        $this->actingAs($akun, 'pelanggan')->post(route('customer.phone.update'), ['phone' => self::NOMOR])->assertRedirect(route('home'));

        $gabungan = Pelanggan::query()->sole();
        $this->assertSame([$akun->id, '6281234567890', 'Siti Google', null], [$gabungan->id, $gabungan->no_hp, $gabungan->nama, $gabungan->alamat]);
        $this->assertSame($akun->id, Transaksi::query()->sole()->pelanggan_id);
        $this->assertTrue(app(DataPelangganService::class)->adaDataTersembunyi($gabungan));
    }

    public function test_google_account_absorbs_staff_data_while_ordering(): void
    {
        $this->pesanManual('Bu Siti', 'Jl. Rahasia No. 12');
        $akun = Pelanggan::factory()->google()->create();

        Livewire::actingAs($akun, 'pelanggan')->test('pages::pelanggan.pesan')
            ->set('phone', self::NOMOR)
            ->set('cabang_id', Cabang::factory()->create()->id)
            ->set('alamat_antar', 'Jl. Baru No. 7')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Jl. Baru No. 7', Pelanggan::query()->sole()->alamat);
        $this->assertSame(2, Transaksi::query()->where('pelanggan_id', $akun->id)->count());
    }

    public function test_changing_the_number_requires_a_new_confirmation(): void
    {
        $akun = Pelanggan::factory()->create();
        $akun->forceFill(['nomor_dikonfirmasi_pada' => now()])->save();

        app(DataPelangganService::class)->pasangNomor($akun, self::NOMOR);

        $this->assertFalse($akun->fresh()?->nomorDikonfirmasi());
    }

    // ---------------------------------------------------------------- konfirmasi staf

    public function test_correct_code_reveals_orders_and_restores_the_address(): void
    {
        $akun = $this->akunDenganDataTersembunyi();
        $kode = app(DataPelangganService::class)->kodeKonfirmasi($akun);

        $this->konfirmasi($kode)->assertHasNoErrors();

        $akun->refresh();
        $this->assertTrue($akun->nomorDikonfirmasi());
        $this->assertNull($akun->kode_konfirmasi);
        $this->assertSame('Jl. Rahasia No. 12', $akun->alamat);
        Livewire::actingAs($akun, 'pelanggan')->test('pages::pelanggan.riwayat')
            ->assertSee('Jl. Rahasia No. 12')
            ->assertDontSeeHtml('data-test="konfirmasi-nomor"');
    }

    public function test_wrong_or_missing_confirmation_is_rejected_and_limited(): void
    {
        $akun = $this->akunDenganDataTersembunyi();
        $service = app(DataPelangganService::class);

        // Pelanggan belum pernah membuka kodenya.
        $this->konfirmasi('')->assertHasErrors('kode');
        $this->konfirmasi('AUF-')->assertHasErrors('kode');

        $kode = $service->kodeKonfirmasi($akun);
        $salah = $kode === 'AUF-000000' ? 'AUF-000001' : 'AUF-000000';
        $this->konfirmasi($kode, pengirimSama: false)->assertHasErrors('pengirimSama');
        $this->konfirmasi($kode, '089999999999')->assertHasErrors('kode');

        foreach (range(1, 3) as $percobaan) {
            $this->konfirmasi($salah)->assertHasErrors('kode');
        }

        // Sudah lima percobaan gagal, jadi kode yang benar pun harus menunggu.
        $this->konfirmasi($kode)->assertHasErrors('kode')->assertSee('Terlalu banyak percobaan');
        $this->assertFalse($akun->fresh()?->nomorDikonfirmasi());
    }

    public function test_only_cashier_and_branch_admin_can_confirm(): void
    {
        $this->get(route('cabang.konfirmasi-nomor'))->assertRedirect(route('login'));

        foreach (['kasir', 'adminCabang'] as $peran) {
            $this->actingAs(User::factory()->{$peran}()->create())->get(route('cabang.konfirmasi-nomor'))->assertOk();
        }

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('cabang.konfirmasi-nomor'))->assertForbidden();
        $this->actingAs(User::factory()->kurir()->create())->get(route('cabang.konfirmasi-nomor'))->assertRedirect(route('akses-ditolak'));
    }

    public function test_inactive_branch_cannot_confirm(): void
    {
        $this->kasir->cabang?->update(['is_active' => false]);

        $this->konfirmasi('AUF-123456')->assertForbidden();
    }

    public function test_password_reset_page_explains_customer_without_account(): void
    {
        Pelanggan::factory()->dariStaf()->create(['no_hp' => '6281234567890']);

        Livewire::actingAs($this->kasir)->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', self::NOMOR)
            ->call('cariPelanggan')
            ->assertSeeHtml('data-test="peringatan-belum-punya-akun"')
            ->assertDontSeeHtml('data-test="peringatan-akun-google"');
    }

    // ---------------------------------------------------------------- API Android

    public function test_api_finds_customer_only_by_complete_number_for_cashier(): void
    {
        $this->getJson('/api/v1/pelanggan?no_hp='.self::NOMOR)->assertUnauthorized();

        Pelanggan::factory()->dariStaf()->create(['nama' => 'Bu Siti', 'no_hp' => '6281234567890', 'alamat' => 'Jl. Merpati No. 12']);
        $token = $this->kasir->createToken('flutter')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/pelanggan?no_hp='.self::NOMOR)->assertOk()->assertExactJson(['data' => ['nama' => 'Bu Siti', 'alamat' => 'Jl. Merpati No. 12']]);
        $this->withToken($token)->getJson('/api/v1/pelanggan?no_hp=089999999999')->assertOk()->assertExactJson(['data' => null]);
        $this->withToken($token)->getJson('/api/v1/pelanggan?no_hp=0812')->assertUnprocessable();
    }

    public function test_api_lookup_is_denied_for_courier(): void
    {
        $token = User::factory()->kurir()->create()->createToken('flutter')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/pelanggan?no_hp='.self::NOMOR)->assertForbidden();
    }

    // ---------------------------------------------------------------- bantuan

    private function pesanManual(string $nama, string $alamat): Testable
    {
        return Livewire::actingAs($this->kasir)->test('pages::kasir.pesanan-cod')
            ->set('no_hp_pemesan', self::NOMOR)
            ->set('nama_pemesan', $nama)
            ->set('alamat_antar', $alamat)
            ->call('simpan');
    }

    private function daftar(): TestResponse
    {
        return $this->post(route('customer.register'), [
            'name' => 'Pendaftar',
            'phone' => self::NOMOR,
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
        ]);
    }

    private function akunDenganDataTersembunyi(): Pelanggan
    {
        $this->pesanManual('Bu Siti', 'Jl. Rahasia No. 12');

        return app(DataPelangganService::class)->daftarkan('Siti', self::NOMOR, 'rahasia-123');
    }

    private function konfirmasi(string $kode, string $noHp = self::NOMOR, bool $pengirimSama = true): Testable
    {
        return Livewire::actingAs($this->kasir)->test('pages::cabang.konfirmasi-nomor')
            ->set('noHp', $noHp)
            ->set('kode', $kode)
            ->set('pengirimSama', $pengirimSama)
            ->call('konfirmasi');
    }
}
