<?php

namespace Tests\Feature\Api;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
