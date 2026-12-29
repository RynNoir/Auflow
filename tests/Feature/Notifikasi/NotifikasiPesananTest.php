<?php

namespace Tests\Feature\Notifikasi;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Notifications\KurirDitugaskanNotification;
use App\Notifications\PesananBaruNotification;
use App\Notifications\PesananDibatalkanPelangganNotification;
use App\Notifications\StatusPesananBerubahNotification;
use App\Services\StatusPesananService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

/**
 * [US-30] Pemicu notifikasi dalam aplikasi pada StatusPesananService.
 */
class NotifikasiPesananTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_online_order_notifies_only_active_cashiers_and_admins_of_its_branch(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kasirNonaktif = User::factory()->kasir()->inactive()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $kasirCabangLain = User::factory()->kasir()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        [$pesanan, $pelanggan] = $this->pesananOnline($cabang);
        Notification::fake();

        (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

        Notification::assertSentTo(
            [$kasir, $admin],
            PesananBaruNotification::class,
            fn (PesananBaruNotification $notifikasi, array $channels, object $penerima): bool => $channels === ['database']
                && $notifikasi->toArray($penerima) === [
                    'transaksi_id' => $pesanan->id,
                    'jumlah_galon' => 3,
                    'status' => 'diproses',
                    'judul' => 'Pesanan online baru',
                    'pesan' => 'Pesanan #'.$pesanan->id.' (3 galon) menunggu diproses dan ditugaskan ke kurir.',
                ],
        );
        Notification::assertSentTimes(PesananBaruNotification::class, 2);
        Notification::assertNothingSentTo([$kasirNonaktif, $kurir, $kasirCabangLain, $superAdmin, $pelanggan]);
    }

    public function test_order_recorded_by_a_cashier_notifies_other_staff_but_not_that_cashier(): void
    {
        $cabang = Cabang::factory()->create();
        $pencatat = User::factory()->kasir()->for($cabang)->create();
        $kasirLain = User::factory()->kasir()->for($cabang)->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'dicatat_oleh' => $pencatat->id,
            'kurir_id' => null,
        ]);
        Notification::fake();

        (new StatusPesananService)->catatStatusAwal($pesanan, $pencatat);

        Notification::assertSentTo(
            [$kasirLain, $admin],
            PesananBaruNotification::class,
            fn (PesananBaruNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima)['judul'] === 'Pesanan COD Telepon/WA baru',
        );
        Notification::assertNotSentTo($pencatat, PesananBaruNotification::class);
    }

    public function test_assigning_a_courier_notifies_that_courier_once(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create(['kurir_id' => null]);
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kurir = User::factory()->kurir()->for($pesanan->cabang)->create();
        $kurirLain = User::factory()->kurir()->for($pesanan->cabang)->create();
        $service = new StatusPesananService;
        Notification::fake();

        $service->tugaskanKurir($pesanan, $kurir, $kasir);
        $service->tugaskanKurir($pesanan, $kurir, $kasir);

        Notification::assertSentToTimes($kurir, KurirDitugaskanNotification::class, 1);
        Notification::assertSentTo(
            $kurir,
            KurirDitugaskanNotification::class,
            fn (KurirDitugaskanNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima)['pesan']
                === 'Anda ditugaskan mengantar pesanan #'.$pesanan->id.' ('.$pesanan->jumlah_galon.' galon).',
        );
        Notification::assertNothingSentTo([$kurirLain, $kasir]);
    }

    public function test_reassigning_to_another_courier_notifies_the_new_courier(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $kurirBaru = User::factory()->kurir()->for($pesanan->cabang)->create();
        Notification::fake();

        (new StatusPesananService)->tugaskanKurir($pesanan, $kurirBaru, $kasir);

        Notification::assertSentTo($kurirBaru, KurirDitugaskanNotification::class);
        Notification::assertNotSentTo($pesanan->kurir, KurirDitugaskanNotification::class);
    }

    public function test_status_change_notifies_the_customer_who_owns_the_order(): void
    {
        [$pesanan, $pelanggan] = $this->pesananOnline(Cabang::factory()->create(), StatusTransaksi::Diproses, kurir: true);
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        Notification::fake();

        (new StatusPesananService)->ubahStatus($pesanan, StatusTransaksi::Dijemput, $kasir);

        Notification::assertSentTo(
            $pelanggan,
            StatusPesananBerubahNotification::class,
            fn (StatusPesananBerubahNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima) === [
                'transaksi_id' => $pesanan->id,
                'jumlah_galon' => 3,
                'status' => 'dijemput',
                'judul' => 'Status pesanan diperbarui',
                'pesan' => 'Pesanan #'.$pesanan->id.' (3 galon) kini berstatus Dijemput.',
            ],
        );
        Notification::assertSentTimes(StatusPesananBerubahNotification::class, 1);
        Notification::assertNothingSentTo($kasir);
    }

    public function test_status_change_by_the_assigned_courier_also_notifies_the_customer(): void
    {
        [$pesanan, $pelanggan] = $this->pesananOnline(Cabang::factory()->create(), StatusTransaksi::Diantar, kurir: true);
        Notification::fake();

        (new StatusPesananService)->ubahStatus($pesanan, StatusTransaksi::Selesai, $pesanan->kurir);

        Notification::assertSentTo(
            $pelanggan,
            StatusPesananBerubahNotification::class,
            fn (StatusPesananBerubahNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima)['status'] === 'selesai',
        );
    }

    public function test_status_change_of_a_manual_cod_order_sends_no_notification(): void
    {
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        Notification::fake();

        (new StatusPesananService)->ubahStatus($pesanan, StatusTransaksi::Dijemput, $kasir);

        Notification::assertNothingSent();
    }

    public function test_cancellation_by_staff_notifies_the_customer_with_the_reason(): void
    {
        [$pesanan, $pelanggan] = $this->pesananOnline(Cabang::factory()->create());
        $admin = User::factory()->adminCabang()->for($pesanan->cabang)->create();
        Notification::fake();

        (new StatusPesananService)->batalkan($pesanan, $admin, '  Stok galon habis  ');

        Notification::assertSentTo(
            $pelanggan,
            StatusPesananBerubahNotification::class,
            fn (StatusPesananBerubahNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima) === [
                'transaksi_id' => $pesanan->id,
                'jumlah_galon' => 3,
                'status' => 'dibatalkan',
                'judul' => 'Pesanan dibatalkan',
                'pesan' => 'Pesanan #'.$pesanan->id.' dibatalkan oleh depot. Alasan: Stok galon habis',
            ],
        );
        Notification::assertNotSentTo($admin, PesananDibatalkanPelangganNotification::class);
    }

    public function test_cancellation_by_the_customer_notifies_branch_staff_but_not_the_customer(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kasirCabangLain = User::factory()->kasir()->create();
        [$pesanan, $pelanggan] = $this->pesananOnline($cabang);
        Notification::fake();

        (new StatusPesananService)->batalkan($pesanan, $pelanggan, 'Salah alamat');

        Notification::assertSentTo(
            [$kasir, $admin],
            PesananDibatalkanPelangganNotification::class,
            fn (PesananDibatalkanPelangganNotification $notifikasi, array $channels, object $penerima): bool => $notifikasi->toArray($penerima)['pesan']
                === 'Pesanan #'.$pesanan->id.' (3 galon) dibatalkan oleh pelanggan. Alasan: Salah alamat',
        );
        Notification::assertNothingSentTo([$pelanggan, $kasirCabangLain]);
    }

    public function test_rejected_change_sends_no_notification(): void
    {
        [$pesanan] = $this->pesananOnline(Cabang::factory()->create(), StatusTransaksi::Diproses, kurir: true);
        $kasirCabangLain = User::factory()->kasir()->create();
        $kasir = User::factory()->kasir()->for($pesanan->cabang)->create();
        $service = new StatusPesananService;
        Notification::fake();

        $this->assertThrows(fn () => $service->ubahStatus($pesanan, StatusTransaksi::Selesai, $kasir), ValidationException::class);
        $this->assertThrows(fn () => $service->batalkan($pesanan, $kasirCabangLain, 'Coba'), AuthorizationException::class);

        Notification::assertNothingSent();
    }

    public function test_stored_notification_holds_no_customer_contact_data(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        [$pesanan, $pelanggan] = $this->pesananOnline($cabang);

        (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

        $notifikasi = $kasir->notifications()->sole();
        $this->assertSame(PesananBaruNotification::class, $notifikasi->type);
        $this->assertNull($notifikasi->read_at);
        $this->assertSame(['transaksi_id', 'jumlah_galon', 'status', 'judul', 'pesan'], array_keys($notifikasi->data));
        $disimpan = json_encode($notifikasi->data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString((string) $pesanan->nama_pemesan, $disimpan);
        $this->assertStringNotContainsString((string) $pesanan->no_hp_pemesan, $disimpan);
        $this->assertStringNotContainsString((string) $pesanan->alamat_antar, $disimpan);
    }

    public function test_notification_is_discarded_when_the_surrounding_order_transaction_fails(): void
    {
        $cabang = Cabang::factory()->create();
        User::factory()->kasir()->for($cabang)->create();
        [$pesanan, $pelanggan] = $this->pesananOnline($cabang);

        $this->assertThrows(fn () => DB::transaction(function () use ($pesanan, $pelanggan): never {
            (new StatusPesananService)->catatStatusAwal($pesanan, $pelanggan);

            throw new RuntimeException('Penyimpanan pesanan gagal');
        }), RuntimeException::class);

        $this->assertDatabaseCount('notifications', 0);
    }

    /**
     * Pesanan online 3 galon milik pelanggan baru, tanpa pencatat staf.
     *
     * @return array{0: Transaksi, 1: Pelanggan}
     */
    private function pesananOnline(Cabang $cabang, StatusTransaksi $status = StatusTransaksi::Diproses, bool $kurir = false): array
    {
        $pelanggan = Pelanggan::factory()->create();
        $pesanan = Transaksi::factory()->cod($status)->for($cabang)->create([
            'pelanggan_id' => $pelanggan->id,
            'dicatat_oleh' => null,
            'jumlah_galon' => 3,
            'kurir_id' => $kurir ? User::factory()->kurir()->for($cabang)->create()->id : null,
        ]);

        return [$pesanan, $pelanggan];
    }
}
