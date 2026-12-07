<?php

namespace Tests\Feature\Cabang;

use App\Enums\Role;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * US-21: Reset password pelanggan manual oleh Kasir / Admin Cabang.
 */
class ResetPasswordPelangganTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('cabang.reset-password-pelanggan'))
            ->assertRedirect(route('login'));
    }

    public function test_pelanggan_ditolak_dari_halaman_reset_password_pelanggan(): void
    {
        $pelanggan = Pelanggan::factory()->create();

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertForbidden();
    }

    public function test_kurir_diarahkan_ke_akses_ditolak(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();

        $this->actingAs($kurir)
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertRedirect(route('akses-ditolak'));
    }

    public function test_super_admin_ditolak_mengakses_reset_password_pelanggan(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertForbidden();

        Livewire::actingAs($superAdmin)
            ->test('pages::cabang.reset-password-pelanggan')
            ->assertForbidden();
    }

    public function test_staf_tanpa_cabang_atau_cabang_nonaktif_mendapat_penanganan_aman(): void
    {
        $kasirTanpaCabang = User::factory()->kasir()->create(['cabang_id' => null]);

        $this->actingAs($kasirTanpaCabang)
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertRedirect(route('login'));

        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);
        $adminNonaktif = User::factory()->adminCabang()->for($cabangNonaktif)->create();

        $this->actingAs($adminNonaktif)
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertOk()
            ->assertSeeHtml('data-test="pesan-cabang-tidak-aktif"');

        Livewire::actingAs($adminNonaktif)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081234567890')
            ->call('cariPelanggan')
            ->assertForbidden();
    }

    public function test_menu_reset_password_pelanggan_hanya_tampil_untuk_kasir_dan_admin_cabang(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $adminCabang = User::factory()->adminCabang()->for($cabang)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($kasir)
            ->get(route('cabang.reset-password-pelanggan'))
            ->assertOk()
            ->assertSee('Reset Password Pelanggan');

        $this->actingAs($adminCabang)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Reset Password Pelanggan');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Reset Password Pelanggan');
    }

    public function test_kasir_dan_admin_cabang_dapat_mencari_pelanggan_dengan_berbagai_format_nomor_hp(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $pelanggan = Pelanggan::factory()->create([
            'nama' => 'Budi Pelanggan',
            'no_hp' => '6281234567890',
            'alamat' => 'Jl. Adinegoro No. 12',
        ]);

        Transaksi::factory()->cod()->create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
        ]);

        foreach (['081234567890', '+62812-3456-7890', '6281234567890', '81234567890'] as $inputNomor) {
            Livewire::actingAs($kasir)
                ->test('pages::cabang.reset-password-pelanggan')
                ->set('cari_no_hp', $inputNomor)
                ->call('cariPelanggan')
                ->assertHasNoErrors()
                ->assertSee('Budi Pelanggan')
                ->assertSee('6281234567890')
                ->assertSee('1 pesanan');
        }
    }

    public function test_pencarian_nomor_tidak_terdaftar_menampilkan_empty_state(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();

        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '089911223344')
            ->call('cariPelanggan')
            ->assertHasNoErrors()
            ->assertSeeHtml('data-test="empty-pelanggan"')
            ->assertSee('Akun Pelanggan Tidak Ditemukan');
    }

    public function test_kasir_dan_admin_cabang_berhasil_mereset_password_sementara(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $adminCabang = User::factory()->adminCabang()->for($cabang)->create();

        $pelanggan = Pelanggan::factory()->create([
            'nama' => 'Sari Melati',
            'no_hp' => '6281298765432',
            'password' => 'passwordLama123',
            'wajib_ganti_password' => false,
            'remember_token' => 'token-lama-123',
        ]);

        // Kasir membuat password sementara
        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081298765432')
            ->call('cariPelanggan')
            ->set('password_sementara', 'Sementara99')
            ->set('konfirmasi_verifikasi', true)
            ->call('resetPasswordSementara')
            ->assertHasNoErrors()
            ->assertSeeHtml('data-test="kartu-hasil-reset"')
            ->assertSee('Sementara99')
            ->assertSee('wa.me/6281298765432');

        $pelanggan->refresh();
        $this->assertTrue($pelanggan->wajib_ganti_password);
        $this->assertTrue(Hash::check('Sementara99', (string) $pelanggan->password));
        $this->assertNotSame('token-lama-123', $pelanggan->remember_token);

        // Admin Cabang juga dapat membuat password acak & mereset
        $component = Livewire::actingAs($adminCabang)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081298765432')
            ->call('cariPelanggan')
            ->call('buatPasswordAcak');

        $randomPassword = $component->get('password_sementara');
        $this->assertGreaterThanOrEqual(8, strlen($randomPassword));

        $component
            ->set('konfirmasi_verifikasi', true)
            ->call('resetPasswordSementara')
            ->assertHasNoErrors();

        $pelanggan->refresh();
        $this->assertTrue($pelanggan->wajib_ganti_password);
        $this->assertTrue(Hash::check($randomPassword, (string) $pelanggan->password));
    }

    public function test_reset_ditolak_jika_belum_verifikasi_identitas_atau_password_kurang_dari_8_karakter(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $pelanggan = Pelanggan::factory()->create([
            'no_hp' => '6281311223344',
            'password' => 'passwordAwal123',
            'wajib_ganti_password' => false,
        ]);

        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081311223344')
            ->call('cariPelanggan')
            ->set('password_sementara', 'short')
            ->set('konfirmasi_verifikasi', false)
            ->call('resetPasswordSementara')
            ->assertHasErrors(['password_sementara', 'konfirmasi_verifikasi']);

        $pelanggan->refresh();
        $this->assertFalse($pelanggan->wajib_ganti_password);
        $this->assertTrue(Hash::check('passwordAwal123', (string) $pelanggan->password));
    }

    public function test_akun_google_tanpa_password_tidak_bisa_direset_passwordnya_oleh_staf(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();

        $pelangganGoogle = Pelanggan::factory()->google()->create([
            'nama' => 'Akun Google',
            'no_hp' => '6281277889900',
            'password' => null,
        ]);

        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081277889900')
            ->call('cariPelanggan')
            ->assertSeeHtml('data-test="peringatan-akun-google"')
            ->set('password_sementara', 'Password123')
            ->set('konfirmasi_verifikasi', true)
            ->call('resetPasswordSementara')
            ->assertHasErrors(['password_sementara']);

        $pelangganGoogle->refresh();
        $this->assertNull($pelangganGoogle->password);
        $this->assertFalse($pelangganGoogle->wajib_ganti_password);
    }

    public function test_nama_dan_alamat_pelanggan_ter_escape_aman_di_halaman_reset_password(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();

        Pelanggan::factory()->create([
            'nama' => '<script>alert("xss")</script>',
            'no_hp' => '6281255667788',
            'alamat' => '<img src=x onerror=alert(1)>',
        ]);

        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('cari_no_hp', '081255667788')
            ->call('cariPelanggan')
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_pelanggan_id_dikunci_tidak_bisa_dimanipulasi_dari_payload_livewire(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->create(['role' => Role::Kasir, 'cabang_id' => $cabang->id]);
        $pelangganLain = Pelanggan::factory()->create(['no_hp' => '6281200112233']);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($kasir)
            ->test('pages::cabang.reset-password-pelanggan')
            ->set('pelangganId', $pelangganLain->id);
    }
}
