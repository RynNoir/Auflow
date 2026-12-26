<?php

namespace Tests\Feature\Api;

use App\Enums\Kanal;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirCanvassingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-27 10:00:00'));
    }

    public function test_kasir_melihat_catatan_canvassing_cabangnya_per_tab_beserta_ringkasan(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi Kurir']);

        $menungguLama = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create([
            'kurir_id' => $kurir->id, 'jumlah_galon' => 3, 'total_harga' => 21000,
        ]);
        $menungguBaru = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create([
            'kurir_id' => $kurir->id, 'jumlah_galon' => 2, 'total_harga' => 14000,
        ]);
        Transaksi::factory()->canvassing(StatusTransaksi::Tervalidasi)->for($cabang)->create(['kurir_id' => $kurir->id]);
        Transaksi::factory()->canvassing(StatusTransaksi::Ditolak)->for($cabang)->create(['kurir_id' => $kurir->id]);

        // Cabang lain dan kanal lain tidak boleh ikut terhitung.
        Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabangLain)->create([
            'kurir_id' => User::factory()->kurir()->for($cabangLain)->create()->id,
        ]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create();

        $response = $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->getJson('/api/v1/kasir/canvassing');

        $response->assertOk()
            ->assertJsonPath('meta.tab', 'menunggu')
            ->assertJsonPath('meta.jumlah_per_tab', ['menunggu' => 2, 'tervalidasi' => 1, 'ditolak' => 1, 'semua' => 4])
            ->assertJsonPath('meta.menunggu_galon', 5)
            ->assertJsonPath('meta.menunggu_setoran', 35000)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $menungguLama->id)
            ->assertJsonPath('data.1.id', $menungguBaru->id)
            ->assertJsonPath('data.0.kurir.nama', 'Budi Kurir')
            ->assertJsonPath('data.0.catatan_verifikasi', null);

        $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->getJson('/api/v1/kasir/canvassing?tab=semua')
            ->assertOk()
            ->assertJsonCount(4, 'data');

        $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->getJson('/api/v1/kasir/canvassing?tab=tidak-dikenal')
            ->assertOk()
            ->assertJsonPath('meta.tab', 'menunggu');
    }

    public function test_kasir_menerima_catatan_dengan_hasil_yang_sama_seperti_web(): void
    {
        [$kasir, $catatan] = $this->catatanMenunggu();

        $response = $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/terima', ['catatan' => '  Uang tunai pas  ']);

        $response->assertOk()
            ->assertJsonPath('data.status', StatusTransaksi::Tervalidasi->value)
            ->assertJsonPath('data.diverifikasi_oleh', $kasir->id)
            ->assertJsonPath('data.verifikator.nama', $kasir->name)
            ->assertJsonPath('data.catatan_verifikasi', 'Uang tunai pas');

        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $catatan->id,
            'status_lama' => StatusTransaksi::MenungguVerifikasi->value,
            'status_baru' => StatusTransaksi::Tervalidasi->value,
            'diubah_oleh_staff' => $kasir->id,
            'catatan' => 'Uang tunai pas',
        ]);
    }

    public function test_kasir_menolak_catatan_dengan_alasan_wajib(): void
    {
        [$kasir, $catatan] = $this->catatanMenunggu();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/tolak', ['alasan' => '    '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan');

        $this->withToken($token)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/tolak', ['alasan' => 'kur'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan');

        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatan->fresh()?->status);

        $this->withToken($token)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/tolak', ['alasan' => 'Nominal QR kurang Rp7.000'])
            ->assertOk()
            ->assertJsonPath('data.status', StatusTransaksi::Ditolak->value)
            ->assertJsonPath('data.catatan_verifikasi', 'Nominal QR kurang Rp7.000');

        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $catatan->id,
            'status_baru' => StatusTransaksi::Ditolak->value,
            'catatan' => 'Nominal QR kurang Rp7.000',
        ]);

        // Kurir melihat alasan yang sama di daftar canvassing miliknya (US-28).
        $this->app['auth']->forgetGuards();
        $this->withToken(User::query()->findOrFail($catatan->kurir_id)->createToken('flutter-kurir')->plainTextToken)
            ->getJson('/api/v1/kurir/canvassing')
            ->assertOk()
            ->assertJsonPath('data.0.alasan_tolak', 'Nominal QR kurang Rp7.000');
    }

    public function test_catatan_yang_sudah_diverifikasi_tidak_bisa_diverifikasi_lagi(): void
    {
        [$kasir, $catatan] = $this->catatanMenunggu();
        $catatan->forceFill(['status' => StatusTransaksi::Tervalidasi])->save();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/tolak', ['alasan' => 'Nominal kurang'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->withToken($token)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/terima')
            ->assertUnprocessable();

        $this->assertDatabaseCount('riwayat_status', 0);
    }

    public function test_catatan_cabang_lain_atau_bukan_canvassing_tidak_ditemukan(): void
    {
        [$kasir] = $this->catatanMenunggu();
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $catatanLain = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabangLain)->create([
            'kurir_id' => User::factory()->kurir()->for($cabangLain)->create()->id,
        ]);
        $walkIn = Transaksi::factory()->for($kasir->cabang)->create(['jenis_kanal' => Kanal::WalkIn]);
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/kasir/canvassing/'.$catatanLain->id.'/terima')->assertNotFound();
        $this->withToken($token)->postJson('/api/v1/kasir/canvassing/'.$walkIn->id.'/terima')->assertNotFound();

        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatanLain->fresh()?->status);
    }

    public function test_hanya_kasir_aktif_di_cabang_aktif_yang_boleh_mengakses(): void
    {
        [$kasir, $catatan] = $this->catatanMenunggu();
        $kurir = User::query()->findOrFail($catatan->kurir_id);

        $this->getJson('/api/v1/kasir/canvassing')->assertUnauthorized();

        $this->withToken($kurir->createToken('flutter-kurir')->plainTextToken)
            ->getJson('/api/v1/kasir/canvassing')
            ->assertForbidden();

        $this->withToken($kurir->createToken('flutter-kurir')->plainTextToken)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/terima')
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $tokenKasir = $kasir->createToken('flutter-kasir')->plainTextToken;
        $kasir->cabang?->update(['is_active' => false]);

        $this->withToken($tokenKasir)
            ->postJson('/api/v1/kasir/canvassing/'.$catatan->id.'/terima')
            ->assertForbidden();

        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatan->fresh()?->status);
    }

    /**
     * @return array{0: User, 1: Transaksi}
     */
    private function catatanMenunggu(): array
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();

        $catatan = Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create([
            'kurir_id' => $kurir->id,
            'diverifikasi_oleh' => null,
        ]);

        return [$kasir, $catatan];
    }
}
