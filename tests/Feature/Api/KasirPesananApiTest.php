<?php

namespace Tests\Feature\Api;

use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use App\Notifications\KurirDitugaskanNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KasirPesananApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-27 10:00:00'));
    }

    public function test_kasir_melihat_pesanan_cod_aktif_dan_riwayat_cabangnya(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi Kurir']);

        $diproses = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => null]);
        $diantar = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create(['kurir_id' => $kurir->id]);
        $selesai = Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create(['kurir_id' => $kurir->id]);

        DetailTransaksi::unguarded(function () use ($selesai): void {
            DetailTransaksi::create([
                'transaksi_id' => $selesai->id,
                'produk' => 'isi_ulang',
                'nama' => 'Air isi ulang',
                'jumlah' => 2,
                'harga_satuan' => 7000,
                'subtotal' => 14000,
            ]);
        });

        // Pesanan cabang lain dan canvassing tidak boleh muncul.
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for(Cabang::factory()->create())->create();
        Transaksi::factory()->canvassing(StatusTransaksi::MenungguVerifikasi)->for($cabang)->create(['kurir_id' => $kurir->id]);

        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/kasir/pesanan')
            ->assertOk()
            ->assertJsonPath('meta.tab', 'aktif')
            ->assertJsonPath('meta.jumlah_aktif', 2)
            ->assertJsonPath('meta.jumlah_belum_ada_kurir', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $diantar->id)
            ->assertJsonPath('data.0.kurir.nama', 'Budi Kurir')
            ->assertJsonPath('data.0.bisa_tugaskan_kurir', false)
            ->assertJsonPath('data.1.id', $diproses->id)
            ->assertJsonPath('data.1.kurir', null)
            ->assertJsonPath('data.1.bisa_tugaskan_kurir', true);

        $this->withToken($token)->getJson('/api/v1/kasir/pesanan?tab=riwayat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $selesai->id)
            ->assertJsonPath('data.0.items.0.nama', 'Air isi ulang')
            ->assertJsonPath('data.0.items.0.jumlah', 2)
            ->assertJsonPath('data.0.items.0.subtotal', 14000);
    }

    public function test_pilihan_kurir_hanya_kurir_aktif_cabang_sendiri_beserta_tugas_aktifnya(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $andi = User::factory()->kurir()->for($cabang)->create(['name' => 'Andi']);
        $budi = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi']);
        User::factory()->kurir()->inactive()->for($cabang)->create(['name' => 'Nonaktif']);
        User::factory()->kurir()->for(Cabang::factory()->create())->create(['name' => 'Cabang Lain']);

        Transaksi::factory()->cod(StatusTransaksi::Dijemput)->for($cabang)->create(['kurir_id' => $budi->id]);
        Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => $budi->id]);
        Transaksi::factory()->cod(StatusTransaksi::Selesai)->for($cabang)->create(['kurir_id' => $budi->id]);

        $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->getJson('/api/v1/kasir/kurir')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['id' => $andi->id, 'nama' => 'Andi', 'jumlah_tugas_aktif' => 0],
                ['id' => $budi->id, 'nama' => 'Budi', 'jumlah_tugas_aktif' => 2],
            ]]);
    }

    public function test_kasir_menugaskan_dan_mengganti_kurir_dengan_hasil_yang_sama_seperti_web(): void
    {
        Notification::fake();

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $andi = User::factory()->kurir()->for($cabang)->create(['name' => 'Andi']);
        $budi = User::factory()->kurir()->for($cabang)->create(['name' => 'Budi']);
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => null]);
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/kasir/pesanan/'.$pesanan->id.'/kurir', ['kurir_id' => $andi->id])
            ->assertOk()
            ->assertJsonPath('data.kurir_id', $andi->id)
            ->assertJsonPath('data.kurir.nama', 'Andi')
            ->assertJsonPath('data.status', StatusTransaksi::Diproses->value);

        $this->withToken($token)
            ->postJson('/api/v1/kasir/pesanan/'.$pesanan->id.'/kurir', ['kurir_id' => $budi->id])
            ->assertOk()
            ->assertJsonPath('data.kurir.nama', 'Budi');

        $this->assertSame($budi->id, $pesanan->fresh()?->kurir_id);
        Notification::assertSentTo($andi, KurirDitugaskanNotification::class);
        Notification::assertSentTo($budi, KurirDitugaskanNotification::class);
        // Penugasan bukan perubahan status, jadi tidak menambah riwayat.
        $this->assertDatabaseCount('riwayat_status', 0);
    }

    public function test_penugasan_ditolak_untuk_kurir_tidak_sah_atau_pesanan_bukan_diproses(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $nonaktif = User::factory()->kurir()->inactive()->for($cabang)->create();
        $kurirLain = User::factory()->kurir()->for(Cabang::factory()->create())->create();
        $pesanan = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabang)->create(['kurir_id' => null]);
        $dijemput = Transaksi::factory()->cod(StatusTransaksi::Dijemput)->for($cabang)->create(['kurir_id' => $kurir->id]);
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        foreach ([['kurir_id' => $nonaktif->id], ['kurir_id' => $kurirLain->id], ['kurir_id' => $kasir->id], ['kurir_id' => 999999], []] as $isian) {
            $this->withToken($token)
                ->postJson('/api/v1/kasir/pesanan/'.$pesanan->id.'/kurir', $isian)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('kurir_id');
        }

        $this->withToken($token)
            ->postJson('/api/v1/kasir/pesanan/'.$dijemput->id.'/kurir', ['kurir_id' => $kurir->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertNull($pesanan->fresh()?->kurir_id);
    }

    public function test_pesanan_cabang_lain_tidak_ditemukan_dan_kurir_tidak_boleh_mengakses(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $pesananLain = Transaksi::factory()->cod(StatusTransaksi::Diproses)->for($cabangLain)->create(['kurir_id' => null]);

        $this->withToken($kasir->createToken('flutter-kasir')->plainTextToken)
            ->postJson('/api/v1/kasir/pesanan/'.$pesananLain->id.'/kurir', ['kurir_id' => $kurir->id])
            ->assertNotFound();

        $this->app['auth']->forgetGuards();
        $tokenKurir = $kurir->createToken('flutter-kurir')->plainTextToken;
        $this->withToken($tokenKurir)->getJson('/api/v1/kasir/pesanan')->assertForbidden();
        $this->withToken($tokenKurir)->getJson('/api/v1/kasir/kurir')->assertForbidden();

        $this->assertNull($pesananLain->fresh()?->kurir_id);
    }
}
