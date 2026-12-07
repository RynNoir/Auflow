<?php

namespace Tests\Feature\Notifikasi;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Notifications\PesananBaruNotification;
use App\Notifications\PesananDibatalkanPelangganNotification;
use App\Notifications\StatusPesananBerubahNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * [US-30] Lonceng dan daftar notifikasi di website untuk staf dan pelanggan.
 */
class LoncengNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_sees_only_their_own_notifications_and_unread_count(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasirLain = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasir->notify(new PesananBaruNotification($pesanan));
        $kasir->notify(new PesananBaruNotification($pesanan));
        $kasir->notifications()->first()?->markAsRead();
        $kasirLain->notify(new PesananDibatalkanPelangganNotification($pesanan, 'Milik kasir lain'));

        $komponen = Livewire::actingAs($kasir)->test('notifikasi', ['guard' => 'web']);

        $komponen->assertSeeHtml('data-test="notifikasi-badge"')
            ->assertSee('Notifikasi, 1 belum dibaca')
            ->assertSee('Pesanan #'.$pesanan->id)
            ->assertDontSee('Milik kasir lain');
        $this->assertSame(2, substr_count($komponen->html(), 'data-test="notifikasi-item"'));
    }

    public function test_empty_state_is_shown_without_a_badge(): void
    {
        $admin = User::factory()->adminCabang()->create();

        Livewire::actingAs($admin)->test('notifikasi', ['guard' => 'web'])
            ->assertSeeHtml('data-test="notifikasi-kosong"')
            ->assertSee('Belum ada notifikasi.')
            ->assertDontSeeHtml('data-test="notifikasi-badge"');
    }

    public function test_opening_a_staff_notification_marks_it_read_and_goes_to_the_order_list(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasir->notify(new PesananBaruNotification($pesanan));
        $notifikasi = $kasir->notifications()->sole();

        Livewire::actingAs($kasir)->test('notifikasi', ['guard' => 'web'])
            ->call('buka', $notifikasi->id)
            ->assertRedirect(route('cabang.pesanan'));

        $this->assertNotNull($notifikasi->fresh()?->read_at);
    }

    public function test_notification_of_another_account_cannot_be_opened_or_marked_read(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasirLain = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasirLain->notify(new PesananBaruNotification($pesanan));
        $milikLain = $kasirLain->notifications()->sole();

        Livewire::actingAs($kasir)->test('notifikasi', ['guard' => 'web'])
            ->call('buka', $milikLain->id)
            ->assertNoRedirect()
            ->call('tandaiSemuaDibaca');

        $this->assertNull($milikLain->fresh()?->read_at);
    }

    public function test_mark_all_read_clears_the_badge_for_own_notifications(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $admin = User::factory()->adminCabang()->for($pesanan->cabang)->create();
        $admin->notify(new PesananBaruNotification($pesanan));
        $admin->notify(new PesananBaruNotification($pesanan));

        Livewire::actingAs($admin)->test('notifikasi', ['guard' => 'web'])
            ->call('tandaiSemuaDibaca')
            ->assertDontSeeHtml('data-test="notifikasi-badge"')
            ->assertDontSeeHtml('data-test="notifikasi-tandai-semua"');

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_customer_sees_own_notifications_and_opens_order_history(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $staf = User::factory()->kasir()->create();
        $this->assertSame($pelanggan->id, $staf->id, 'Prasyarat: id pelanggan dan staf sama agar isolasi tipe teruji.');
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Dijemput)->create(['pelanggan_id' => $pelanggan->id]);
        $pelanggan->notify(new StatusPesananBerubahNotification($pesanan));
        $staf->notify(new PesananDibatalkanPelangganNotification($pesanan, 'Catatan untuk staf'));
        $notifikasi = $pelanggan->notifications()->sole();

        Livewire::actingAs($pelanggan, 'pelanggan')->test('notifikasi', ['guard' => 'pelanggan'])
            ->assertSee('kini berstatus Dijemput')
            ->assertDontSee('Catatan untuk staf')
            ->call('buka', $notifikasi->id)
            ->assertRedirect(route('pelanggan.riwayat'));

        $this->assertNotNull($notifikasi->fresh()?->read_at);
        $this->assertNull(DatabaseNotification::query()->where('notifiable_type', User::class)->sole()->read_at);
    }

    public function test_component_refuses_a_guest_or_an_unknown_guard(): void
    {
        $kasir = User::factory()->kasir()->create();

        Livewire::test('notifikasi', ['guard' => 'pelanggan'])->assertForbidden();
        Livewire::actingAs($kasir)->test('notifikasi', ['guard' => 'admin'])->assertForbidden();
    }

    public function test_cancellation_reason_is_escaped_in_the_list(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kasir->notify(new PesananDibatalkanPelangganNotification($pesanan, '<script>alert(1)</script>'));

        Livewire::actingAs($kasir)->test('notifikasi', ['guard' => 'web'])
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->assertDontSeeHtml('<script>alert(1)</script>');
    }

    public function test_bell_appears_in_staff_header_and_customer_navbar_but_not_for_guests(): void
    {
        $admin = User::factory()->adminCabang()->for(Cabang::factory())->create();
        $pelanggan = Pelanggan::factory()->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeHtml('data-test="notifikasi-tombol"');

        $this->actingAs($pelanggan, 'pelanggan')->get(route('pelanggan.riwayat'))
            ->assertOk()
            ->assertSeeHtml('data-test="notifikasi-tombol"');
    }

    public function test_guest_landing_page_has_no_notification_bell(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeHtml('data-test="notifikasi-tombol"');
    }
}
