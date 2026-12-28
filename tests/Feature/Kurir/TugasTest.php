<?php

namespace Tests\Feature\Kurir;

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Notifications\KurirDitugaskanNotification;
use App\Notifications\StatusPesananBerubahNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Tugas Saya untuk Kurir di website.
 */
class TugasTest extends TestCase
{
    use RefreshDatabase;

    public function test_courier_sees_only_own_tasks(): void
    {
        $kurir = User::factory()->kurir()->create();
        $rekan = User::factory()->kurir()->for($kurir->cabang)->create();
        $milikSendiri = $this->tugas($kurir, StatusTransaksi::Diproses, ['nama_pemesan' => 'Bu Siti', 'alamat_antar' => 'Jalan Merpati 12', 'jumlah_galon' => 3]);
        $milikRekan = $this->tugas($rekan, StatusTransaksi::Diproses);
        $canvassing = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($kurir->cabang)->create(['kurir_id' => $kurir->id]);

        $this->actingAs($kurir)->get(route('kurir.tugas'))
            ->assertOk()
            ->assertSee('Bu Siti')
            ->assertSee('Jalan Merpati 12')
            ->assertSee('3 galon')
            ->assertSee('Rp21.000')
            ->assertSeeHtml('data-test="tugas-'.$milikSendiri->id.'"')
            ->assertDontSeeHtml('data-test="tugas-'.$milikRekan->id.'"')
            ->assertDontSeeHtml('data-test="tugas-'.$canvassing->id.'"');
    }

    public function test_tabs_separate_active_tasks_from_history(): void
    {
        $kurir = User::factory()->kurir()->create();
        $aktif = $this->tugas($kurir, StatusTransaksi::Diantar);
        $selesai = $this->tugas($kurir, StatusTransaksi::Selesai);
        $dibatalkan = $this->tugas($kurir, StatusTransaksi::Dibatalkan);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->assertSeeHtml('data-test="tugas-'.$aktif->id.'"')
            ->assertDontSeeHtml('data-test="tugas-'.$selesai->id.'"')
            ->set('tab', 'riwayat')
            ->assertDontSeeHtml('data-test="tugas-'.$aktif->id.'"')
            ->assertSeeHtml('data-test="tugas-'.$selesai->id.'"')
            ->assertSeeHtml('data-test="tugas-'.$dibatalkan->id.'"')
            ->set('tab', 'ngawur')
            ->assertSet('tab', 'aktif');
    }

    public function test_empty_state_is_shown_without_tasks(): void
    {
        Livewire::actingAs(User::factory()->kurir()->create())->test('pages::kurir.tugas')
            ->assertSeeHtml('data-test="tugas-kosong"');
    }

    public function test_active_tasks_are_ordered_from_newest(): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugasLama = $this->tugas($kurir, StatusTransaksi::Diproses);
        $tugasBaru = $this->tugas($kurir, StatusTransaksi::Diproses);

        $halaman = Livewire::actingAs($kurir)->test('pages::kurir.tugas');

        $this->assertSame(
            [$tugasBaru->id, $tugasLama->id],
            collect($halaman->instance()->tugasList->items())->pluck('id')->all()
        );
    }

    public function test_courier_advances_task_and_customer_is_notified(): void
    {
        $kurir = User::factory()->kurir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Diproses, ['pelanggan_id' => $pelanggan->id]);
        Notification::fake();

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('tandai', $tugas->id, 'dijemput')
            ->assertHasNoErrors()
            ->call('tandai', $tugas->id, 'diantar')
            ->assertHasNoErrors();

        $this->assertSame(StatusTransaksi::Diantar, $tugas->fresh()?->status);
        $this->assertSame([$kurir->id, $kurir->id], $tugas->riwayatStatus()->pluck('diubah_oleh_staff')->all());
        Notification::assertSentToTimes($pelanggan, StatusPesananBerubahNotification::class, 2);
    }

    /**
     * @return array<string, array{0: StatusTransaksi, 1: string}>
     */
    public static function langkahTidakSah(): array
    {
        return [
            'lompat ke diantar' => [StatusTransaksi::Diproses, 'diantar'],
            'mundur ke dijemput' => [StatusTransaksi::Diantar, 'dijemput'],
            'selesai tanpa konfirmasi bayar' => [StatusTransaksi::Diantar, 'selesai'],
            'membatalkan' => [StatusTransaksi::Diproses, 'dibatalkan'],
            'status tidak dikenal' => [StatusTransaksi::Diproses, 'terbang'],
        ];
    }

    #[DataProvider('langkahTidakSah')]
    public function test_invalid_step_is_rejected(StatusTransaksi $awal, string $tujuan): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugas = $this->tugas($kurir, $awal);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('tandai', $tugas->id, $tujuan)
            ->assertHasErrors('status');

        $this->assertSame($awal, $tugas->fresh()?->status);
        $this->assertDatabaseCount('riwayat_status', 0);
    }

    public function test_task_cannot_be_finished_without_payment_confirmation(): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Diantar);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('bukaSelesai', $tugas->id)
            ->assertSet('modalSelesai', true)
            ->call('selesaikan')
            ->assertHasErrors(['pembayaranDikonfirmasi' => 'accepted'])
            ->assertSee('Konfirmasi pembayaran dulu sebelum menyelesaikan pesanan.');

        $this->assertSame(StatusTransaksi::Diantar, $tugas->fresh()?->status);
    }

    /**
     * @return array<string, array{0: MetodePembayaran, 1: string}>
     */
    public static function konfirmasiBayar(): array
    {
        return [
            'tunai' => [MetodePembayaran::Tunai, 'Pembayaran tunai diterima kurir.'],
            'qr' => [MetodePembayaran::Qr, 'Bukti pembayaran QR dikonfirmasi kurir.'],
        ];
    }

    #[DataProvider('konfirmasiBayar')]
    public function test_finishing_task_records_payment_confirmation(MetodePembayaran $metode, string $catatan): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Diantar, ['metode_bayar' => $metode]);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('bukaSelesai', $tugas->id)
            ->set('pembayaranDikonfirmasi', true)
            ->call('selesaikan')
            ->assertHasNoErrors()
            ->assertSet('modalSelesai', false);

        $this->assertSame(StatusTransaksi::Selesai, $tugas->fresh()?->status);
        $riwayat = $tugas->riwayatStatus()->sole();
        $this->assertSame($catatan, $riwayat->catatan);
        $this->assertSame($kurir->id, $riwayat->diubah_oleh_staff);
    }

    public function test_finishing_does_not_skip_steps(): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Dijemput);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('bukaSelesai', $tugas->id)
            ->set('pembayaranDikonfirmasi', true)
            ->call('selesaikan')
            ->assertHasErrors('status');

        $this->assertSame(StatusTransaksi::Dijemput, $tugas->fresh()?->status);
    }

    public function test_qr_of_own_branch_is_shown_only_for_qr_payment(): void
    {
        Storage::fake('public');
        $kurir = User::factory()->kurir()->create();
        Storage::disk('public')->put('qr/cabang-'.$kurir->cabang_id.'.png', 'isi');
        $qr = $this->tugas($kurir, StatusTransaksi::Diantar, ['metode_bayar' => MetodePembayaran::Qr]);
        $tunai = $this->tugas($kurir, StatusTransaksi::Diantar);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('bukaSelesai', $qr->id)
            ->assertSeeHtml('qr/cabang-'.$kurir->cabang_id.'.png')
            ->call('bukaSelesai', $tunai->id)
            ->assertDontSeeHtml('qr/cabang-'.$kurir->cabang_id.'.png');
    }

    public function test_missing_qr_shows_a_message(): void
    {
        Storage::fake('public');
        $kurir = User::factory()->kurir()->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Diantar, ['metode_bayar' => MetodePembayaran::Qr]);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('bukaSelesai', $tugas->id)
            ->assertSeeHtml('data-test="qr-kosong"');
    }

    public function test_task_of_another_courier_cannot_be_changed(): void
    {
        $kurir = User::factory()->kurir()->create();
        $tugasLain = $this->tugas(User::factory()->kurir()->for($kurir->cabang)->create(), StatusTransaksi::Diantar);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->call('tandai', $tugasLain->id, 'dijemput')
            ->assertHasErrors('status')
            ->set('selesaiId', $tugasLain->id)
            ->set('pembayaranDikonfirmasi', true)
            ->call('selesaikan')
            ->assertHasErrors('status');

        $this->assertSame(StatusTransaksi::Diantar, $tugasLain->fresh()?->status);
    }

    public function test_courier_with_inactive_branch_cannot_change_tasks(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => false]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $tugas = $this->tugas($kurir, StatusTransaksi::Diproses, ['nama_pemesan' => 'Bu Siti']);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->assertSeeHtml('data-test="alert-cabang-nonaktif"')
            ->assertDontSee('Bu Siti')
            ->call('tandai', $tugas->id, 'dijemput')
            ->assertForbidden();

        $this->assertSame(StatusTransaksi::Diproses, $tugas->fresh()?->status);
    }

    public function test_other_roles_and_guests_cannot_open_courier_pages(): void
    {
        foreach (['kurir.tugas', 'kurir.canvassing'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('login'));
        }

        foreach (['superAdmin', 'adminCabang', 'kasir'] as $peran) {
            $this->actingAs(User::factory()->{$peran}()->create());

            foreach (['kurir.tugas', 'kurir.canvassing'] as $rute) {
                $this->get(route($rute))->assertForbidden();
            }
        }
    }

    public function test_customer_cannot_open_courier_pages(): void
    {
        $this->actingAs(Pelanggan::factory()->create(), 'pelanggan');

        $this->get(route('kurir.tugas'))->assertForbidden();
        $this->get(route('kurir.canvassing'))->assertForbidden();
    }

    public function test_sidebar_shows_only_courier_menu(): void
    {
        $this->actingAs(User::factory()->kurir()->create())->get(route('kurir.tugas'))
            ->assertSeeHtml('href="'.route('kurir.tugas').'"')
            ->assertSeeHtml('href="'.route('kurir.canvassing').'"')
            ->assertDontSeeHtml('href="'.route('dashboard').'"')
            ->assertDontSeeHtml('href="'.route('cabang.pesanan').'"');
    }

    public function test_assignment_notification_opens_courier_tasks(): void
    {
        $kurir = User::factory()->kurir()->create();
        $kurir->notify(new KurirDitugaskanNotification($this->tugas($kurir, StatusTransaksi::Diproses)));

        Livewire::actingAs($kurir)->test('notifikasi', ['guard' => 'web'])
            ->call('buka', $kurir->notifications()->sole()->id)
            ->assertRedirect(route('kurir.tugas'));
    }

    public function test_customer_data_is_escaped(): void
    {
        $kurir = User::factory()->kurir()->create();
        $this->tugas($kurir, StatusTransaksi::Diproses, ['nama_pemesan' => '<script>nama</script>', 'alamat_antar' => '<script>alamat</script>']);

        Livewire::actingAs($kurir)->test('pages::kurir.tugas')
            ->assertDontSeeHtml('<script>nama</script>')
            ->assertDontSeeHtml('<script>alamat</script>')
            ->assertSeeHtml('&lt;script&gt;nama&lt;/script&gt;');
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function tugas(User $kurir, StatusTransaksi $status, array $atribut = []): Transaksi
    {
        return Transaksi::factory()->cod($status)->create(['cabang_id' => $kurir->cabang_id, 'kurir_id' => $kurir->id, ...$atribut]);
    }
}
