<?php

namespace Tests\Feature\Cabang;

use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PantauKurirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00:00'));
    }

    public function test_admin_cabang_hanya_melihat_kurir_aktif_di_cabangnya_beserta_status_dan_aktivitas(): void
    {
        $cabangA = Cabang::factory()->create(['nama' => 'Cabang Dadok', 'is_active' => true]);
        $cabangB = Cabang::factory()->create(['nama' => 'Cabang Belimbing', 'is_active' => true]);

        $admin = User::factory()->adminCabang()->for($cabangA)->create();
        $kurirBertugas = User::factory()->kurir()->for($cabangA)->create(['name' => 'Andi <script>alert(1)</script>']);
        $kurirBebas = User::factory()->kurir()->for($cabangA)->create(['name' => 'Budi Santoso']);
        $kurirNonaktif = User::factory()->kurir()->inactive()->for($cabangA)->create(['name' => 'Kurir Nonaktif']);
        $kurirCabangB = User::factory()->kurir()->for($cabangB)->create(['name' => 'Kurir Cabang B']);

        $tugas = Transaksi::factory()->cod(StatusTransaksi::Dijemput)->for($cabangA)->create([
            'kurir_id' => $kurirBertugas->id,
            'nama_pemesan' => 'Bu Siti <b>XSS</b>',
            'alamat_antar' => 'Jl. Merpati <img src=x onerror=alert(1)>',
            'jumlah_galon' => 3,
        ]);

        RiwayatStatus::forceCreate([
            'transaksi_id' => $tugas->id,
            'status_lama' => StatusTransaksi::Diproses,
            'status_baru' => StatusTransaksi::Dijemput,
            'diubah_oleh_staff' => $kurirBertugas->id,
            'created_at' => CarbonImmutable::now()->subMinutes(12),
        ]);

        // Tugas cabang lain milik kurir cabang B tidak boleh ikut muncul
        Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabangB)->create([
            'kurir_id' => $kurirCabangB->id,
        ]);

        $response = $this->actingAs($admin, 'web')->get(route('cabang.pantau-kurir'));

        $response->assertOk()
            ->assertSee('Pantau Kurir')
            ->assertSee('Andi &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('Andi <script>alert(1)</script>', false)
            ->assertSee('Bu Siti &lt;b&gt;XSS&lt;/b&gt;', false)
            ->assertDontSee('Bu Siti <b>XSS</b>', false)
            ->assertSee('Jl. Merpati &lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('Jl. Merpati <img src=x onerror=alert(1)>', false)
            ->assertSee('Budi Santoso')
            ->assertDontSee($kurirNonaktif->name)
            ->assertDontSee($kurirCabangB->name)
            ->assertSee('Sedang bertugas')
            ->assertSee('Bebas')
            ->assertSee("#COD-{$tugas->id}");

        Livewire::actingAs($admin, 'web')
            ->test('pages::cabang.pantau-kurir')
            ->assertSee("data-test=\"kurir-card-{$kurirBertugas->id}\"", false)
            ->assertSee("data-test=\"kurir-card-{$kurirBebas->id}\"", false)
            ->assertSee("data-test=\"aktivitas-terakhir-{$kurirBertugas->id}\"", false)
            ->assertSet('ringkasanStat.total_kurir', 2)
            ->assertSet('ringkasanStat.sedang_bertugas', 1)
            ->assertSet('ringkasanStat.bebas', 1)
            ->assertSet('ringkasanStat.total_peringatan', 0);
    }

    public function test_peringatan_lama_hanya_muncul_untuk_status_diantar_ketat_di_atas_batas_menit(): void
    {
        config()->set('auflow.pantau_kurir.batas_diantar_menit', 60);

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();

        // 59 menit: tidak peringatan
        $t59 = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create(['kurir_id' => $kurir->id]);
        RiwayatStatus::forceCreate([
            'transaksi_id' => $t59->id,
            'status_lama' => StatusTransaksi::Dijemput,
            'status_baru' => StatusTransaksi::Diantar,
            'diubah_oleh_staff' => $kurir->id,
            'created_at' => CarbonImmutable::now()->subMinutes(59),
        ]);

        // 60 menit tepat: tidak peringatan
        $t60 = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create(['kurir_id' => $kurir->id]);
        RiwayatStatus::forceCreate([
            'transaksi_id' => $t60->id,
            'status_lama' => StatusTransaksi::Dijemput,
            'status_baru' => StatusTransaksi::Diantar,
            'diubah_oleh_staff' => $kurir->id,
            'created_at' => CarbonImmutable::now()->subMinutes(60),
        ]);

        // 61 menit: peringatan
        $t61 = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create(['kurir_id' => $kurir->id]);
        RiwayatStatus::forceCreate([
            'transaksi_id' => $t61->id,
            'status_lama' => StatusTransaksi::Dijemput,
            'status_baru' => StatusTransaksi::Diantar,
            'diubah_oleh_staff' => $kurir->id,
            'created_at' => CarbonImmutable::now()->subMinutes(61),
        ]);

        // Dijemput 90 menit: bukan Diantar, tidak peringatan
        $tDijemput90 = Transaksi::factory()->cod(StatusTransaksi::Dijemput)->for($cabang)->create(['kurir_id' => $kurir->id]);
        RiwayatStatus::forceCreate([
            'transaksi_id' => $tDijemput90->id,
            'status_lama' => StatusTransaksi::Diproses,
            'status_baru' => StatusTransaksi::Dijemput,
            'diubah_oleh_staff' => $kurir->id,
            'created_at' => CarbonImmutable::now()->subMinutes(90),
        ]);

        Livewire::actingAs($admin, 'web')
            ->test('pages::cabang.pantau-kurir')
            ->assertSet('ringkasanStat.total_peringatan', 1)
            ->assertDontSee("data-test=\"peringatan-lama-{$t59->id}\"", false)
            ->assertDontSee("data-test=\"peringatan-lama-{$t60->id}\"", false)
            ->assertSee("data-test=\"peringatan-lama-{$t61->id}\"", false)
            ->assertDontSee("data-test=\"peringatan-lama-{$tDijemput90->id}\"", false)
            ->assertSee('Lebih dari 60 menit');
    }

    public function test_batas_peringatan_mengikuti_konfigurasi_auflow(): void
    {
        config()->set('auflow.pantau_kurir.batas_diantar_menit', 30);

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();

        $tugas = Transaksi::factory()->cod(StatusTransaksi::Diantar)->for($cabang)->create(['kurir_id' => $kurir->id]);
        RiwayatStatus::forceCreate([
            'transaksi_id' => $tugas->id,
            'status_lama' => StatusTransaksi::Dijemput,
            'status_baru' => StatusTransaksi::Diantar,
            'diubah_oleh_staff' => $kurir->id,
            'created_at' => CarbonImmutable::now()->subMinutes(31),
        ]);

        Livewire::actingAs($admin, 'web')
            ->test('pages::cabang.pantau-kurir')
            ->assertSet('batasDiantarMenit', 30)
            ->assertSet('ringkasanStat.total_peringatan', 1)
            ->assertSee("data-test=\"peringatan-lama-{$tugas->id}\"", false)
            ->assertSee('Lebih dari 30 menit');
    }

    public function test_empty_state_dan_alert_cabang_nonaktif(): void
    {
        $cabangKosong = Cabang::factory()->create(['is_active' => true]);
        $adminKosong = User::factory()->adminCabang()->for($cabangKosong)->create();

        Livewire::actingAs($adminKosong, 'web')
            ->test('pages::cabang.pantau-kurir')
            ->assertSee('data-test="empty-kurir"', false)
            ->assertSee('Belum ada kurir aktif di cabang ini');

        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);
        $adminNonaktif = User::factory()->adminCabang()->for($cabangNonaktif)->create();

        Livewire::actingAs($adminNonaktif, 'web')
            ->test('pages::cabang.pantau-kurir')
            ->assertSee('data-test="alert-cabang-nonaktif"', false)
            ->assertSee('Cabang tidak aktif');
    }

    public function test_otorisasi_dan_tautan_sidebar_pantau_kurir_khusus_admin_cabang(): void
    {
        $this->get(route('cabang.pantau-kurir'))->assertRedirect(route('login'));

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $pelanggan = Pelanggan::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('cabang.pantau-kurir'))
            ->assertOk()
            ->assertSee('href="'.route('cabang.pantau-kurir').'"', false);

        $this->actingAs($kasir, 'web')->get(route('cabang.pantau-kurir'))->assertForbidden();
        $this->actingAs($superAdmin, 'web')->get(route('cabang.pantau-kurir'))->assertForbidden();
        $this->actingAs($kurir, 'web')->get(route('cabang.pantau-kurir'))->assertRedirect(route('akses-ditolak'));
        $this->actingAs($pelanggan, 'pelanggan')->get(route('cabang.pantau-kurir'))->assertRedirect(route('akses-ditolak'));

        $adminNonaktif = User::factory()->inactive()->for($cabang)->create(['role' => Role::AdminCabang]);
        $this->actingAs($adminNonaktif, 'web')->get(route('cabang.pantau-kurir'))->assertRedirect(route('login'));
    }
}
