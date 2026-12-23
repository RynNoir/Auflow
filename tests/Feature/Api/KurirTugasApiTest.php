<?php

namespace Tests\Feature\Api;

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
use App\Notifications\StatusPesananBerubahNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KurirTugasApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00:00'));
    }

    public function test_kurir_melihat_hanya_tugas_pengiriman_miliknya_beserta_rincian_lengkap(): void
    {
        $cabang = Cabang::factory()->create(['nama' => 'Cabang Dadok', 'is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);

        $kurir = User::factory()->kurir()->for($cabang)->create();
        $rekan = User::factory()->kurir()->for($cabang)->create();
        $kurirCabangLain = User::factory()->kurir()->for($cabangLain)->create();

        $tugasSatu = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'nama_pemesan' => 'Bu Siti <script>alert(1)</script>',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Merpati No. 12 Padang',
            'jenis_item' => JenisItem::Campuran,
            'jumlah_galon' => 3,
            'total_harga' => 164000,
            'metode_bayar' => MetodePembayaran::Qr,
        ]);

        DetailTransaksi::unguarded(function () use ($tugasSatu): void {
            DetailTransaksi::create([
                'transaksi_id' => $tugasSatu->id,
                'produk' => 'isi_ulang',
                'nama' => 'Air isi ulang',
                'jumlah' => 2,
                'harga_satuan' => 7000,
                'subtotal' => 14000,
            ]);
            DetailTransaksi::create([
                'transaksi_id' => $tugasSatu->id,
                'produk' => 'galon_tanpa_keran_air',
                'nama' => 'Galon baru tanpa keran + air',
                'jumlah' => 1,
                'harga_satuan' => 150000,
                'subtotal' => 150000,
            ]);
        });

        $tugasDua = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 2,
            'total_harga' => 14000,
            'metode_bayar' => MetodePembayaran::Tunai,
        ]);

        // Tugas yang tidak boleh tampil: milik rekan, belum ada kurir, cabang lain, canvassing, walk-in, dan riwayat
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => $rekan->id]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => null]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangLain)->create(['kurir_id' => $kurirCabangLain->id]);
        Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create(['kurir_id' => $kurir->id]);
        Transaksi::factory()->for($cabang)->create(['jenis_kanal' => Kanal::WalkIn, 'kurir_id' => null]);
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create(['kurir_id' => $kurir->id]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/kurir/tugas');

        $response->assertOk()
            ->assertJsonPath('meta.tab', 'aktif')
            ->assertJsonPath('meta.jumlah_aktif', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $tugasSatu->id)
            ->assertJsonPath('data.0.nama_pemesan', 'Bu Siti <script>alert(1)</script>')
            ->assertJsonPath('data.0.alamat_antar', 'Jl. Merpati No. 12 Padang')
            ->assertJsonPath('data.0.jumlah_galon', 3)
            ->assertJsonPath('data.0.total_harga', 164000)
            ->assertJsonPath('data.0.metode_bayar', 'qr')
            ->assertJsonPath('data.0.metode_bayar_label', 'QR statis')
            ->assertJsonPath('data.0.status', 'diproses')
            ->assertJsonPath('data.0.status_label', 'Diproses')
            ->assertJsonPath('data.0.items.0.produk', 'isi_ulang')
            ->assertJsonPath('data.0.items.1.produk', 'galon_tanpa_keran_air')
            ->assertJsonPath('data.1.id', $tugasDua->id)
            ->assertJsonPath('data.1.status', 'diantar');
    }

    public function test_tab_riwayat_memisahkan_tugas_selesai_dan_dibatalkan_serta_menormalkan_tab_tidak_sah(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();

        $aktif = Transaksi::factory()->cod(StatusTransaksi::Dijemput)->for($cabang)->create(['kurir_id' => $kurir->id]);
        $selesai = Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create(['kurir_id' => $kurir->id]);
        $batal = Transaksi::factory()->cod(StatusTransaksi::Dibatalkan)->for($cabang)->create(['kurir_id' => $kurir->id]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/kurir/tugas?tab=riwayat')
            ->assertOk()
            ->assertJsonPath('meta.tab', 'riwayat')
            ->assertJsonPath('meta.jumlah_aktif', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $batal->id)
            ->assertJsonPath('data.1.id', $selesai->id);

        // Nilai tab tidak sah dinormalkan menjadi `aktif`
        $this->withToken($token)->getJson('/api/v1/kurir/tugas?tab=sembarang')
            ->assertOk()
            ->assertJsonPath('meta.tab', 'aktif')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $aktif->id);
    }

    public function test_isolasi_cabang_menolak_tugas_yang_cabang_id_berbeda_meski_kurir_id_sama(): void
    {
        $cabangA = Cabang::factory()->create(['is_active' => true]);
        $cabangB = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabangA)->create();

        $tugasCabangA = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangA)->create(['kurir_id' => $kurir->id]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangB)->create(['kurir_id' => $kurir->id]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/kurir/tugas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tugasCabangA->id);
    }

    public function test_hanya_kurir_aktif_pada_cabang_aktif_yang_boleh_mengakses_daftar_tugas(): void
    {
        $this->getJson('/api/v1/kurir/tugas')->assertUnauthorized();

        $cabangAktif = Cabang::factory()->create(['is_active' => true]);
        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);

        $kasir = User::factory()->kasir()->for($cabangAktif)->create();
        $adminCabang = User::factory()->adminCabang()->for($cabangAktif)->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $kurirNonaktif = User::factory()->kurir()->inactive()->for($cabangAktif)->create();
        $kurirCabangMati = User::factory()->kurir()->for($cabangNonaktif)->create();

        foreach ([$kasir, $adminCabang, $superAdmin, $kurirNonaktif, $kurirCabangMati] as $pengguna) {
            $this->app['auth']->forgetGuards();

            $this->withToken($pengguna->createToken('app')->plainTextToken)
                ->getJson('/api/v1/kurir/tugas')
                ->assertForbidden();
        }
    }

    public function test_daftar_tugas_mengembalikan_qr_url_cabang_atau_null(): void
    {
        Storage::fake('public');

        $cabangTanpaQr = Cabang::factory()->create(['is_active' => true]);
        $kurirTanpaQr = User::factory()->kurir()->for($cabangTanpaQr)->create();

        $this->withToken($kurirTanpaQr->createToken('app')->plainTextToken)
            ->getJson('/api/v1/kurir/tugas')
            ->assertOk()
            ->assertJsonPath('meta.qr_url', null);

        $cabangDenganQr = Cabang::factory()->create(['is_active' => true]);
        $qrPath = "qr/cabang-{$cabangDenganQr->id}.png";
        Storage::disk('public')->put($qrPath, 'fake-png');
        $kurirDenganQr = User::factory()->kurir()->for($cabangDenganQr)->create();

        $this->app['auth']->forgetGuards();

        $response = $this->withToken($kurirDenganQr->createToken('app')->plainTextToken)
            ->getJson('/api/v1/kurir/tugas')
            ->assertOk();

        $this->assertNotNull($response->json('meta.qr_url'));
        $this->assertStringContainsString($qrPath, (string) $response->json('meta.qr_url'));
    }

    public function test_transisi_berurutan_tunai_mencatat_riwayat_notifikasi_dan_tampil_di_riwayat_pelanggan(): void
    {
        Notification::fake();

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $pelanggan = Pelanggan::factory()->create();

        $transaksi = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'pelanggan_id' => $pelanggan->id,
            'metode_bayar' => MetodePembayaran::Tunai,
        ]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'dijemput'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dijemput')
            ->assertJsonPath('message', "Pesanan #COD-{$transaksi->id} kini berstatus Dijemput.");

        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'diantar'])
            ->assertOk()
            ->assertJsonPath('data.status', 'diantar')
            ->assertJsonPath('message', "Pesanan #COD-{$transaksi->id} kini berstatus Diantar.");

        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('message', "Pesanan #COD-{$transaksi->id} selesai.");

        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $transaksi->id,
            'status_lama' => StatusTransaksi::Diproses->value,
            'status_baru' => StatusTransaksi::Dijemput->value,
            'diubah_oleh_staff' => $kurir->id,
        ]);
        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $transaksi->id,
            'status_lama' => StatusTransaksi::Dijemput->value,
            'status_baru' => StatusTransaksi::Diantar->value,
            'diubah_oleh_staff' => $kurir->id,
        ]);
        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $transaksi->id,
            'status_lama' => StatusTransaksi::Diantar->value,
            'status_baru' => StatusTransaksi::Selesai->value,
            'diubah_oleh_staff' => $kurir->id,
            'catatan' => 'Pembayaran tunai diterima kurir.',
        ]);

        Notification::assertSentToTimes($pelanggan, StatusPesananBerubahNotification::class, 3);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.riwayat', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee("Pesanan #{$transaksi->id}");
    }

    public function test_penyelesaian_qr_tanpa_qr_cabang_tetap_berhasil_dan_mencatat_catatan_qr(): void
    {
        Storage::fake('public');

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $transaksi = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'metode_bayar' => MetodePembayaran::Qr,
        ]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $transaksi->id,
            'status_baru' => StatusTransaksi::Selesai->value,
            'catatan' => 'Bukti pembayaran QR dikonfirmasi kurir.',
        ]);
    }

    public function test_kirim_ulang_status_yang_sama_ditolak_tanpa_lompat_status_atau_riwayat_ganda(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $transaksi = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'metode_bayar' => MetodePembayaran::Tunai,
        ]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        // Pertama kali berhasil: diproses -> dijemput
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'dijemput'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dijemput');

        // Kirim ulang status yang sama (klik ganda / retry): ditolak 422, tidak membuat riwayat ganda
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'dijemput'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(StatusTransaksi::Dijemput, $transaksi->fresh()->status);
        $this->assertSame(1, RiwayatStatus::query()->where('transaksi_id', $transaksi->id)->count());

        // Maju ke diantar lalu kirim ulang diantar
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'diantar'])
            ->assertOk();
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", ['status' => 'diantar'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(StatusTransaksi::Diantar, $transaksi->fresh()->status);
        $this->assertSame(2, RiwayatStatus::query()->where('transaksi_id', $transaksi->id)->count());

        // Selesaikan lalu kirim ulang selesai
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => true,
            ])
            ->assertOk();
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$transaksi->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(StatusTransaksi::Selesai, $transaksi->fresh()->status);
        $this->assertSame(3, RiwayatStatus::query()->where('transaksi_id', $transaksi->id)->count());
    }

    public function test_menolak_lompat_status_selesai_tanpa_konfirmasi_bayar_dan_pembatalan_oleh_kurir(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $diproses = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'kurir_id' => $kurir->id,
        ]);

        // Lompat langsung diproses -> selesai ditolak
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$diproses->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // Kurir tidak boleh membatalkan pesanan melalui endpoint ini
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$diproses->id}/status", [
                'status' => 'dibatalkan',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $diantar = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create([
            'kurir_id' => $kurir->id,
        ]);

        // Selesai tanpa field pembayaran_dikonfirmasi ditolak
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$diantar->id}/status", [
                'status' => 'selesai',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_dikonfirmasi']);

        // Selesai dengan pembayaran_dikonfirmasi = false ditolak
        $this->withToken($token)
            ->postJson("/api/v1/kurir/tugas/{$diantar->id}/status", [
                'status' => 'selesai',
                'pembayaran_dikonfirmasi' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_dikonfirmasi']);

        $this->assertSame(StatusTransaksi::Diantar, $diantar->fresh()->status);
    }

    public function test_otorisasi_dan_isolasi_cabang_pada_endpoint_update_status(): void
    {
        $cabangA = Cabang::factory()->create(['is_active' => true]);
        $cabangB = Cabang::factory()->create(['is_active' => true]);
        $cabangMati = Cabang::factory()->create(['is_active' => false]);

        $kurir = User::factory()->kurir()->for($cabangA)->create();
        $rekan = User::factory()->kurir()->for($cabangA)->create();
        $kasir = User::factory()->kasir()->for($cabangA)->create();
        $admin = User::factory()->adminCabang()->for($cabangA)->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $kurirNonaktif = User::factory()->kurir()->inactive()->for($cabangA)->create();
        $kurirCabangMati = User::factory()->kurir()->for($cabangMati)->create();

        $tugasRekan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangA)->create(['kurir_id' => $rekan->id]);
        $tugasCabangLain = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangB)->create(['kurir_id' => $kurir->id]);
        $tugasNonCod = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabangA)->create(['kurir_id' => $kurir->id]);
        $tugasCabangMati = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangMati)->create(['kurir_id' => $kurirCabangMati->id]);

        $this->postJson("/api/v1/kurir/tugas/{$tugasRekan->id}/status", ['status' => 'dijemput'])
            ->assertUnauthorized();

        foreach ([$kasir, $admin, $superAdmin, $kurirNonaktif] as $pengguna) {
            $this->app['auth']->forgetGuards();
            $this->withToken($pengguna->createToken('app')->plainTextToken)
                ->postJson("/api/v1/kurir/tugas/{$tugasRekan->id}/status", ['status' => 'dijemput'])
                ->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->withToken($kurirCabangMati->createToken('app')->plainTextToken)
            ->postJson("/api/v1/kurir/tugas/{$tugasCabangMati->id}/status", ['status' => 'dijemput'])
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $tokenKurir = $kurir->createToken('app')->plainTextToken;
        foreach ([$tugasRekan, $tugasCabangLain, $tugasNonCod] as $terlarang) {
            $this->withToken($tokenKurir)
                ->postJson("/api/v1/kurir/tugas/{$terlarang->id}/status", ['status' => 'dijemput'])
                ->assertForbidden();
        }
    }
}
