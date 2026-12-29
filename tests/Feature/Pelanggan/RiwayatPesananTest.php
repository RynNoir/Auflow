<?php

namespace Tests\Feature\Pelanggan;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StatusPesananService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * US-13: Pelanggan melihat riwayat, status, dan linimasa pesanan.
 *
 * Sprint 3 — Feature tests mencakup jalur sukses, isolasi data,
 * linimasa/riwayat status, pembatalan pesanan, dan empty state.
 */
class RiwayatPesananTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function pelanggan(): Pelanggan
    {
        return Pelanggan::factory()->create();
    }

    private function cabang(): Cabang
    {
        return Cabang::factory()->create(['is_active' => true]);
    }

    /**
     * Membuat pesanan COD milik pelanggan dengan status tertentu.
     */
    private function pesananCod(
        Pelanggan $pelanggan,
        StatusTransaksi $status = StatusTransaksi::Diproses,
        ?Cabang $cabang = null,
        ?User $kurir = null,
    ): Transaksi {
        $cabang ??= $this->cabang();

        return Transaksi::factory()->create([
            'pelanggan_id' => $pelanggan->id,
            'cabang_id' => $cabang->id,
            'kurir_id' => $kurir?->id,
            'jenis_kanal' => Kanal::Cod,
            'jenis_item' => JenisItem::IsiUlang,
            'jumlah_galon' => 2,
            'total_harga' => 14000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'status' => $status,
            'nama_pemesan' => $pelanggan->nama,
            'no_hp_pemesan' => $pelanggan->no_hp,
            'alamat_antar' => 'Jl. Raya Padang No. 10',
            'tanggal' => now(),
        ]);
    }

    // -------------------------------------------------------------------------
    // 1. Akses halaman & otorisasi
    // -------------------------------------------------------------------------

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('pelanggan.riwayat'))
            ->assertRedirect();
    }

    public function test_staf_tidak_bisa_mengakses_halaman_riwayat_pelanggan(): void
    {
        $staf = User::factory()->create(['role' => Role::Kasir]);

        $this->actingAs($staf)
            ->get(route('pelanggan.riwayat'))
            ->assertRedirect();
    }

    public function test_pelanggan_terautentikasi_dapat_mengakses_halaman_riwayat(): void
    {
        $pelanggan = $this->pelanggan();

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.riwayat'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // 2. Isolasi data: pelanggan hanya melihat pesanan miliknya
    // -------------------------------------------------------------------------

    public function test_pelanggan_hanya_melihat_pesanan_miliknya(): void
    {
        $pelangganA = $this->pelanggan();
        $pelangganB = $this->pelanggan();

        $pesananA = $this->pesananCod($pelangganA);
        $pesananB = $this->pesananCod($pelangganB);

        Livewire::actingAs($pelangganA, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSee('#'.$pesananA->id)
            ->assertDontSee('#'.$pesananB->id);
    }

    public function test_pelanggan_tidak_bisa_membatalkan_pesanan_pelanggan_lain(): void
    {
        $pelangganA = $this->pelanggan();
        $pelangganB = $this->pelanggan();
        $pesananB = $this->pesananCod($pelangganB, StatusTransaksi::Diproses);

        Livewire::actingAs($pelangganA, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesananB->id)
            ->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // 3. Linimasa tahap demi tahap dan info kurir
    // -------------------------------------------------------------------------

    public function test_pesanan_aktif_menampilkan_linimasa_dan_badge_status(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Dijemput);

        // Catat riwayat awal dan dijemput supaya linimasa lengkap
        RiwayatStatus::factory()->create([
            'transaksi_id' => $pesanan->id,
            'status_lama' => null,
            'status_baru' => StatusTransaksi::Diproses,
        ]);
        RiwayatStatus::factory()->create([
            'transaksi_id' => $pesanan->id,
            'status_lama' => StatusTransaksi::Diproses,
            'status_baru' => StatusTransaksi::Dijemput,
        ]);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('data-test="linimasa-pesanan-'.$pesanan->id.'"')
            ->assertSeeHtml('data-test="badge-status-'.$pesanan->id.'"')
            ->assertSee(StatusTransaksi::Dijemput->label());
    }

    public function test_nama_kurir_ditampilkan_jika_sudah_ditugaskan(): void
    {
        $pelanggan = $this->pelanggan();
        $cabang = $this->cabang();
        $kurir = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi Kurir Uji']);

        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Dijemput, $cabang, $kurir);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSee('Budi Kurir Uji');
    }

    public function test_menunggu_penugasan_jika_kurir_belum_ditugaskan(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Diproses);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('data-test="kurir-menunggu-'.$pesanan->id.'"');
    }

    // -------------------------------------------------------------------------
    // 4. Pembatalan pesanan oleh pelanggan (hanya status Diproses)
    // -------------------------------------------------------------------------

    public function test_pelanggan_dapat_membatalkan_pesanan_berstatus_diproses(): void
    {
        $pelanggan = $this->pelanggan();
        $cabang = $this->cabang();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Diproses, $cabang);

        // Catat status awal untuk service
        (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertSet('modalBatal', true)
            ->assertSet('pesananBatalId', $pesanan->id)
            ->set('alasanBatal', 'Salah jumlah galon, ingin pesan ulang')
            ->call('simpanBatal')
            ->assertSet('modalBatal', false);

        $this->assertSame(StatusTransaksi::Dibatalkan, $pesanan->fresh()?->status);

        $riwayatBatal = RiwayatStatus::query()
            ->where('transaksi_id', $pesanan->id)
            ->where('status_baru', StatusTransaksi::Dibatalkan)
            ->first();

        $this->assertNotNull($riwayatBatal);
        $this->assertSame($pelanggan->id, $riwayatBatal->diubah_oleh_pelanggan);
        $this->assertSame('Salah jumlah galon, ingin pesan ulang', $riwayatBatal->catatan);
    }

    public function test_validasi_alasan_wajib_diisi_saat_membatalkan(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Diproses);

        (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->set('alasanBatal', '')
            ->call('simpanBatal')
            ->assertHasErrors(['alasanBatal' => 'required']);

        $this->assertSame(StatusTransaksi::Diproses, $pesanan->fresh()?->status);
    }

    public function test_validasi_alasan_maksimal_500_karakter(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Diproses);

        (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->set('alasanBatal', str_repeat('x', 501))
            ->call('simpanBatal')
            ->assertHasErrors(['alasanBatal' => 'max']);

        $this->assertSame(StatusTransaksi::Diproses, $pesanan->fresh()?->status);
    }

    public function test_tidak_bisa_membatalkan_pesanan_berstatus_dijemput(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Dijemput);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertSet('modalBatal', false);

        $this->assertSame(StatusTransaksi::Dijemput, $pesanan->fresh()?->status);
    }

    public function test_tidak_bisa_membatalkan_pesanan_berstatus_diantar(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Diantar);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertSet('modalBatal', false);

        $this->assertSame(StatusTransaksi::Diantar, $pesanan->fresh()?->status);
    }

    public function test_tidak_bisa_membatalkan_pesanan_berstatus_selesai(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Selesai);

        // Pesanan selesai ada di tab riwayat, bukan aktif — tapi bukaModalBatal tetap ditolak
        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->call('bukaModalBatal', $pesanan->id)
            ->assertSet('modalBatal', false);

        $this->assertSame(StatusTransaksi::Selesai, $pesanan->fresh()?->status);
    }

    // -------------------------------------------------------------------------
    // 5. Tab riwayat: pesanan selesai dan dibatalkan
    // -------------------------------------------------------------------------

    public function test_tab_riwayat_menampilkan_pesanan_selesai_dan_dibatalkan(): void
    {
        $pelanggan = $this->pelanggan();

        $selesai = $this->pesananCod($pelanggan, StatusTransaksi::Selesai);
        $batal = $this->pesananCod($pelanggan, StatusTransaksi::Dibatalkan);
        $aktif = $this->pesananCod($pelanggan, StatusTransaksi::Diproses);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->set('tab', 'riwayat')
            ->assertSee('#'.$selesai->id)
            ->assertSee('#'.$batal->id)
            ->assertDontSee('#'.$aktif->id);
    }

    // -------------------------------------------------------------------------
    // 6. Empty state
    // -------------------------------------------------------------------------

    public function test_empty_state_ditampilkan_jika_belum_ada_pesanan_aktif(): void
    {
        $pelanggan = $this->pelanggan();

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('data-test="empty-pesanan-aktif"')
            ->assertSee('Tidak Ada Pesanan Aktif');
    }

    public function test_empty_state_ditampilkan_jika_belum_ada_riwayat(): void
    {
        $pelanggan = $this->pelanggan();

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->set('tab', 'riwayat')
            ->assertSeeHtml('data-test="empty-riwayat-pesanan"')
            ->assertSee('Belum Ada Riwayat Pesanan');
    }

    // -------------------------------------------------------------------------
    // 7. Polling: hanya aktif jika ada pesanan berjalan
    // -------------------------------------------------------------------------

    public function test_polling_aktif_jika_ada_pesanan_berjalan(): void
    {
        $pelanggan = $this->pelanggan();
        $this->pesananCod($pelanggan, StatusTransaksi::Diantar);

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertSeeHtml('wire:poll.5s');
    }

    public function test_polling_tidak_aktif_jika_tidak_ada_pesanan_aktif(): void
    {
        $pelanggan = $this->pelanggan();

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->assertDontSeeHtml('wire:poll.5s');
    }

    public function test_kartu_riwayat_selesai_menampilkan_jam_pesanan(): void
    {
        $pelanggan = $this->pelanggan();
        $pesanan = $this->pesananCod($pelanggan, StatusTransaksi::Selesai);
        $pesanan->forceFill(['created_at' => CarbonImmutable::parse('2026-12-28 09:42:00')])->save();

        Livewire::actingAs($pelanggan, 'pelanggan')
            ->test('pages::pelanggan.riwayat')
            ->set('tab', 'riwayat')
            ->assertSee('09:42');
    }
}
