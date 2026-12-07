<?php

namespace Tests\Feature\Pelanggan;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * US-21: Pelanggan wajib ganti password sementara, ubah password mandiri, dan tautan wa.me.
 */
class UbahPasswordPelangganTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dan_staf_tidak_dapat_mengakses_halaman_ubah_password_pelanggan(): void
    {
        $this->get(route('pelanggan.password.edit'))
            ->assertRedirect(route('customer.login'));

        $staf = User::factory()->kasir()->create();

        $this->actingAs($staf)
            ->get(route('pelanggan.password.edit'))
            ->assertRedirect(route('customer.login'));

        Livewire::actingAs($staf)
            ->test('pages::pelanggan.ubah-password')
            ->assertForbidden();
    }

    public function test_pelanggan_login_dengan_password_sementara_diarahkan_ke_halaman_wajib_ganti_password(): void
    {
        $pelanggan = Pelanggan::factory()->wajibGantiPassword()->create([
            'no_hp' => '6281234567890',
            'password' => 'Sementara123',
        ]);

        $this->post(route('customer.login.store'), [
            'phone' => '081234567890',
            'password' => 'Sementara123',
        ])->assertRedirect(route('pelanggan.password.edit'));

        $this->assertAuthenticatedAs($pelanggan, 'pelanggan');
    }

    public function test_pelanggan_wajib_ganti_password_diblokir_dari_rute_lain_sampai_password_diganti(): void
    {
        $pelanggan = Pelanggan::factory()->wajibGantiPassword()->create([
            'no_hp' => '6281234567891',
            'password' => 'Sementara123',
        ]);

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('home'))
            ->assertRedirect(route('pelanggan.password.edit'));

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.pesan'))
            ->assertRedirect(route('pelanggan.password.edit'));

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.riwayat'))
            ->assertRedirect(route('pelanggan.password.edit'));

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.password.edit'))
            ->assertOk()
            ->assertSeeHtml('data-test="banner-wajib-ganti"');

        // Pelanggan tetap diperbolehkan keluar
        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('customer.logout'))
            ->assertRedirect(route('home'));
    }

    public function test_pelanggan_mengganti_password_sementara_membuka_kembali_akses_portal(): void
    {
        $pelanggan = Pelanggan::factory()->wajibGantiPassword()->create([
            'no_hp' => '6281234567892',
            'password' => 'Sementara123',
        ]);

        // Tidak boleh memasukkan password sementara yang sama
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('password', 'Sementara123')
            ->set('password_confirmation', 'Sementara123')
            ->call('simpanPassword')
            ->assertHasErrors(['password']);

        // Mengganti dengan password baru yang berbeda
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('password', 'PasswordBaru99')
            ->set('password_confirmation', 'PasswordBaru99')
            ->call('simpanPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('pelanggan.pesan'));

        $pelanggan->refresh();
        $this->assertFalse($pelanggan->wajib_ganti_password);
        $this->assertTrue(Hash::check('PasswordBaru99', (string) $pelanggan->password));

        // Setelah diganti, halaman pemesanan & riwayat bisa diakses kembali
        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.pesan'))
            ->assertOk();

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.riwayat'))
            ->assertOk();
    }

    public function test_pelanggan_reguler_dapat_mengubah_password_sendiri_dengan_validasi_password_lama(): void
    {
        $pelanggan = Pelanggan::factory()->create([
            'no_hp' => '6281234567893',
            'password' => 'PasswordAwal123',
            'wajib_ganti_password' => false,
        ]);

        // Kata sandi saat ini salah ditolak
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('current_password', 'PasswordSalah')
            ->set('password', 'PasswordBaru88')
            ->set('password_confirmation', 'PasswordBaru88')
            ->call('simpanPassword')
            ->assertHasErrors(['current_password']);

        // Konfirmasi tidak cocok ditolak
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('current_password', 'PasswordAwal123')
            ->set('password', 'PasswordBaru88')
            ->set('password_confirmation', 'TidakCocok88')
            ->call('simpanPassword')
            ->assertHasErrors(['password']);

        // Berhasil ubah password mandiri
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('current_password', 'PasswordAwal123')
            ->set('password', 'PasswordBaru88')
            ->set('password_confirmation', 'PasswordBaru88')
            ->call('simpanPassword')
            ->assertHasNoErrors()
            ->assertSeeHtml('data-test="alert-ubah-password-sukses"');

        $pelanggan->refresh();
        $this->assertTrue(Hash::check('PasswordBaru88', (string) $pelanggan->password));
        $this->assertFalse($pelanggan->wajib_ganti_password);
    }

    public function test_menu_ubah_password_hanya_untuk_pelanggan_berpassword_dan_akun_google_ditolak(): void
    {
        $pelangganHp = Pelanggan::factory()->create();
        $pelangganGoogle = Pelanggan::factory()->google()->create();

        $this->actingAs($pelangganHp, 'pelanggan')
            ->get(route('home'))
            ->assertOk()
            ->assertSeeHtml('data-test="customer-password-link"');

        $this->actingAs($pelangganGoogle, 'pelanggan')
            ->get(route('home'))
            ->assertOk()
            ->assertDontSeeHtml('data-test="customer-password-link"');

        $this->actingAs($pelangganGoogle, 'pelanggan')
            ->get(route('pelanggan.password.edit'))
            ->assertOk()
            ->assertSeeHtml('data-test="info-akun-google"');

        Livewire::actingAs($pelangganGoogle, 'pelanggan')
            ->test('pages::pelanggan.ubah-password')
            ->set('password', 'PasswordBaru88')
            ->set('password_confirmation', 'PasswordBaru88')
            ->call('simpanPassword')
            ->assertForbidden();
    }

    public function test_tautan_wa_me_tersedia_di_halaman_lupa_password_dan_detail_pesanan(): void
    {
        config(['services.admin_whatsapp_number' => '6281200009999']);

        // 1. Halaman lupa password (login pelanggan)
        $this->get(route('customer.login'))
            ->assertOk()
            ->assertSeeHtml('data-test="lupa-password-wa-link"')
            ->assertSee('https://wa.me/6281200009999?text=', false)
            ->assertDontSee('Pesan terkirim');

        // 2. Halaman detail / riwayat pesanan (aktif & selesai)
        $cabang = Cabang::factory()->create(['nama' => 'Cabang Dadok Tunggul Hitam']);
        $pelanggan = Pelanggan::factory()->create();

        $pesananAktif = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'jumlah_galon' => 3,
        ]);

        $pesananSelesai = Transaksi::factory()->cod(StatusTransaksi::Selesai)->create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'jumlah_galon' => 2,
        ]);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('data-test="btn-wa-pesanan-'.$pesananAktif->id.'"')
            ->assertSee('https://wa.me/6281200009999?text='.rawurlencode("Halo Admin Auflow (Cabang Dadok Tunggul Hitam), saya ingin menanyakan Pesanan #{$pesananAktif->id} (3 galon - Diproses)."), false)
            ->assertSee('Hubungi Depot via WhatsApp')
            ->set('tab', 'riwayat')
            ->assertSeeHtml('data-test="btn-wa-riwayat-'.$pesananSelesai->id.'"')
            ->assertSee('https://wa.me/6281200009999?text='.rawurlencode("Halo Admin Auflow (Cabang Dadok Tunggul Hitam), saya ingin menanyakan Pesanan #{$pesananSelesai->id} (2 galon - Selesai)."), false)
            ->assertDontSee('WhatsApp terkirim');
    }
}
