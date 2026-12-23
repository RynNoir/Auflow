<?php

namespace Tests\Feature\Api;

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KurirCanvassingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00:00'));
    }

    public function test_kurir_melihat_catatan_canvassing_miliknya_dengan_ditolak_di_atas_dan_qr_cabang(): void
    {
        Storage::fake('public');

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        Storage::disk('public')->put('qr/cabang-'.$cabang->id.'.png', 'fake-png');

        $kurir = User::factory()->kurir()->for($cabang)->create();
        $rekan = User::factory()->kurir()->for($cabang)->create();
        $kurirLain = User::factory()->kurir()->for($cabangLain)->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();

        $catatanMenunggu = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 3,
            'total_harga' => 21000,
            'metode_bayar' => MetodePembayaran::Tunai,
        ]);

        $catatanDitolak = Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 5,
            'total_harga' => 35000,
            'metode_bayar' => MetodePembayaran::Qr,
            'diverifikasi_oleh' => $kasir->id,
        ]);

        $riwayatTolak = new RiwayatStatus;
        $riwayatTolak->transaksi_id = $catatanDitolak->id;
        $riwayatTolak->status_lama = StatusTransaksi::MenungguVerifikasi;
        $riwayatTolak->status_baru = StatusTransaksi::Ditolak;
        $riwayatTolak->diubah_oleh_staff = $kasir->id;
        $riwayatTolak->diubah_oleh_pelanggan = null;
        $riwayatTolak->catatan = 'Nominal QR kurang Rp7.000 <script>alert(1)</script>';
        $riwayatTolak->save();

        $catatanTervalidasi = Transaksi::factory()->canvassing(StatusTransaksi::Tervalidasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 2,
            'total_harga' => 14000,
            'metode_bayar' => MetodePembayaran::Tunai,
            'diverifikasi_oleh' => $kasir->id,
        ]);

        // Data milik kurir lain, cabang lain, COD, dan walk-in tidak boleh muncul
        Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabang)->create(['kurir_id' => $rekan->id]);
        Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabangLain)->create(['kurir_id' => $kurirLain->id]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => $kurir->id]);
        Transaksi::factory()->for($cabang)->create(['jenis_kanal' => Kanal::WalkIn, 'kurir_id' => null]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/kurir/canvassing');

        $response->assertOk()
            ->assertJsonPath('meta.jumlah_ditolak', 1)
            ->assertJsonPath('meta.harga_satuan', (int) config('auflow.harga.cod', 7000))
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $catatanDitolak->id)
            ->assertJsonPath('data.0.status', StatusTransaksi::Ditolak->value)
            ->assertJsonPath('data.0.alasan_tolak', 'Nominal QR kurang Rp7.000 <script>alert(1)</script>')
            ->assertJsonPath('data.1.id', $catatanTervalidasi->id)
            ->assertJsonPath('data.1.alasan_tolak', null)
            ->assertJsonPath('data.2.id', $catatanMenunggu->id)
            ->assertJsonPath('data.2.alasan_tolak', null);

        $this->assertStringContainsString('qr/cabang-'.$cabang->id.'.png', (string) $response->json('meta.qr_url'));
    }

    public function test_kurir_dapat_memperbaiki_catatan_ditolak_dan_kembali_menunggu_verifikasi(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();

        $catatan = Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'jumlah_galon' => 5,
            'total_harga' => 35000,
            'metode_bayar' => MetodePembayaran::Qr,
            'diverifikasi_oleh' => $kasir->id,
            'tanggal' => '2026-12-20',
        ]);

        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/kurir/canvassing/'.$catatan->id.'/perbaiki', [
            'jumlah_galon' => 4,
            'metode_bayar' => 'tunai',
            'cabang_id' => 999,
            'total_harga' => 1000,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $catatan->id)
            ->assertJsonPath('data.status', StatusTransaksi::MenungguVerifikasi->value)
            ->assertJsonPath('data.jumlah_galon', 4)
            ->assertJsonPath('data.total_harga', 4 * (int) config('auflow.harga.cod', 7000))
            ->assertJsonPath('data.metode_bayar', 'tunai')
            ->assertJsonPath('data.diverifikasi_oleh', null)
            ->assertJsonPath('data.tanggal', '2026-12-20')
            ->assertJsonPath('data.alasan_tolak', null);

        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $catatan->id,
            'status_lama' => StatusTransaksi::Ditolak->value,
            'status_baru' => StatusTransaksi::MenungguVerifikasi->value,
            'diubah_oleh_staff' => $kurir->id,
        ]);
    }

    public function test_perbaikan_ditolak_jika_status_bukan_ditolak_atau_input_tidak_valid(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $menunggu = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
        ]);
        $tervalidasi = Transaksi::factory()->canvassing(StatusTransaksi::Tervalidasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/kurir/canvassing/'.$menunggu->id.'/perbaiki', [
                'jumlah_galon' => 2,
                'metode_bayar' => 'tunai',
            ])
            ->assertUnprocessable();

        $this->withToken($token)
            ->postJson('/api/v1/kurir/canvassing/'.$tervalidasi->id.'/perbaiki', [
                'jumlah_galon' => 2,
                'metode_bayar' => 'tunai',
            ])
            ->assertUnprocessable();

        $this->withToken($token)
            ->postJson('/api/v1/kurir/canvassing/'.$menunggu->id.'/perbaiki', [
                'jumlah_galon' => 0,
                'metode_bayar' => 'crypto',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah_galon', 'metode_bayar']);
    }

    public function test_otorisasi_dan_isolasi_cabang_pada_endpoint_canvassing_kurir(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);

        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $rekan = User::factory()->kurir()->for($cabang)->create();
        $kurirNonaktifCabang = User::factory()->kurir()->for($cabangNonaktif)->create();

        $milikRekan = Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabang)->create([
            'kurir_id' => $rekan->id,
        ]);
        $cabangLainCatatan = Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabangLain)->create([
            'kurir_id' => $kurir->id,
        ]);
        $bukanCanvassing = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create([
            'kurir_id' => $kurir->id,
        ]);

        // Tanpa token
        $this->getJson('/api/v1/kurir/canvassing')->assertUnauthorized();

        // Kasir ditolak
        $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->getJson('/api/v1/kurir/canvassing')
            ->assertForbidden();

        // Cabang nonaktif ditolak
        $this->withToken($kurirNonaktifCabang->createToken('flutter-kurir')->plainTextToken)
            ->getJson('/api/v1/kurir/canvassing')
            ->assertForbidden();

        $kurirToken = $kurir->createToken('flutter-kurir')->plainTextToken;

        // Tidak boleh memperbaiki milik rekan, cabang lain, atau transaksi non-canvassing
        $this->withToken($kurirToken)
            ->postJson('/api/v1/kurir/canvassing/'.$milikRekan->id.'/perbaiki', [
                'jumlah_galon' => 2,
                'metode_bayar' => 'tunai',
            ])
            ->assertForbidden();

        $this->withToken($kurirToken)
            ->postJson('/api/v1/kurir/canvassing/'.$cabangLainCatatan->id.'/perbaiki', [
                'jumlah_galon' => 2,
                'metode_bayar' => 'tunai',
            ])
            ->assertForbidden();

        $this->withToken($kurirToken)
            ->postJson('/api/v1/kurir/canvassing/'.$bukanCanvassing->id.'/perbaiki', [
                'jumlah_galon' => 2,
                'metode_bayar' => 'tunai',
            ])
            ->assertForbidden();
    }
}
