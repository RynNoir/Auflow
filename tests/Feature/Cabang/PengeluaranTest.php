<?php

namespace Tests\Feature\Cabang;

use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\Pengeluaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tanggal tetap agar "bulan ini" dan "masa depan" tidak bergantung pada tanggal tes dijalankan.
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00'));
    }

    public function test_admin_cabang_sees_own_branch_expenses_and_monthly_total(): void
    {
        $cabang = Cabang::factory()->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        Pengeluaran::factory()->for($cabang)->create(['jumlah' => 150000, 'keterangan' => 'Token listrik']);
        Pengeluaran::factory()->for($cabang)->create(['jumlah' => 50000, 'kategori' => 'galon_tutup']);
        Pengeluaran::factory()->for(Cabang::factory()->create())->create(['jumlah' => 999000, 'keterangan' => 'Cabang lain']);

        $this->actingAs($admin)->get(route('cabang.pengeluaran'))
            ->assertOk()
            ->assertSee('Pengeluaran Depot')
            ->assertSee('November 2026')
            ->assertSee('Token listrik')
            ->assertSee('Listrik & air')
            ->assertSee('Galon & tutup')
            ->assertSee('Rp200.000')
            ->assertDontSee('Cabang lain')
            ->assertDontSee('Rp999.000');
    }

    public function test_month_filter_includes_first_and_last_day_only(): void
    {
        $cabang = Cabang::factory()->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $awal = Pengeluaran::factory()->for($cabang)->create(['tanggal' => '2026-10-01', 'jumlah' => 10000]);
        $akhir = Pengeluaran::factory()->for($cabang)->create(['tanggal' => '2026-10-31', 'jumlah' => 20000]);
        Pengeluaran::factory()->for($cabang)->create(['tanggal' => '2026-09-30', 'jumlah' => 40000]);
        Pengeluaran::factory()->for($cabang)->create(['tanggal' => '2026-11-01', 'jumlah' => 80000]);
        $this->actingAs($admin);

        $halaman = Livewire::test('pages::cabang.pengeluaran')->set('bulan', '2026-10');

        $this->assertEqualsCanonicalizing([$awal->id, $akhir->id], collect($halaman->instance()->pengeluaranList->items())->pluck('id')->all());
        $this->assertSame(30000, $halaman->instance()->totalBulan);
    }

    public function test_month_navigation_stops_at_current_month(): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->assertSet('bulan', '2026-11')
            ->call('bulanBerikutnya')
            ->assertSet('bulan', '2026-11')
            ->call('bulanSebelumnya')
            ->assertSet('bulan', '2026-10')
            ->call('bulanBerikutnya')
            ->assertSet('bulan', '2026-11');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function bulanTidakSah(): array
    {
        return [
            'format salah' => ['2026/10'],
            'bulan ke-13' => ['2026-13'],
            'bulan depan' => ['2026-12'],
            'teks bebas' => ['<script>'],
        ];
    }

    #[DataProvider('bulanTidakSah')]
    public function test_invalid_month_falls_back_to_current_month(string $bulan): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::withQueryParams(['bulan' => $bulan])
            ->test('pages::cabang.pengeluaran')
            ->assertSet('bulan', '2026-11');
    }

    public function test_empty_month_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->assertSeeHtml('data-test="pengeluaran-kosong"')
            ->assertSee('Belum ada pengeluaran pada bulan ini');
    }

    public function test_expense_is_saved_for_the_logged_in_admin_branch(): void
    {
        $cabang = Cabang::factory()->create();
        $admin = User::factory()->adminCabang()->for($cabang)->create();
        $this->actingAs($admin);

        Livewire::test('pages::cabang.pengeluaran')
            ->call('tambah')
            ->assertSet('modalForm', true)
            ->assertSet('tanggal', '2026-11-20')
            ->set('kategori', 'transportasi')
            ->set('jumlah', '75000')
            ->set('tanggal', '2026-10-15')
            ->set('keterangan', '  Bensin motor antar  ')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('modalForm', false)
            ->assertSet('bulan', '2026-10');

        $pengeluaran = Pengeluaran::query()->sole();
        $this->assertSame($cabang->id, $pengeluaran->cabang_id);
        $this->assertSame($admin->id, $pengeluaran->user_id);
        $this->assertSame('transportasi', $pengeluaran->kategori);
        $this->assertSame(75000, $pengeluaran->jumlah);
        $this->assertSame('2026-10-15', $pengeluaran->tanggal->toDateString());
        $this->assertSame('Bensin motor antar', $pengeluaran->keterangan);
    }

    public function test_empty_form_is_rejected(): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->call('tambah')
            ->set('tanggal', '')
            ->call('simpan')
            ->assertHasErrors(['kategori' => 'required', 'jumlah' => 'required', 'tanggal' => 'required'])
            ->assertSet('modalForm', true);

        $this->assertDatabaseCount('pengeluaran', 0);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'kategori di luar daftar' => [['kategori' => 'hiburan'], 'kategori'],
            'jumlah nol' => [['jumlah' => '0'], 'jumlah'],
            'jumlah di atas batas' => [['jumlah' => '100000001'], 'jumlah'],
            'jumlah desimal' => [['jumlah' => '1500.5'], 'jumlah'],
            'jumlah berisi huruf' => [['jumlah' => 'seratus'], 'jumlah'],
            'tanggal besok' => [['tanggal' => '2026-11-21'], 'tanggal'],
            'tanggal format salah' => [['tanggal' => '20-11-2026'], 'tanggal'],
            'keterangan 501 karakter' => [['keterangan' => str_repeat('a', 501)], 'keterangan'],
            'lain-lain tanpa keterangan' => [['kategori' => 'lain_lain', 'keterangan' => '   '], 'keterangan'],
        ];
    }

    /**
     * @param  array<string, string>  $isian
     */
    #[DataProvider('isianTidakSah')]
    public function test_invalid_input_is_rejected_without_saving(array $isian, string $kolom): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        $this->isiForm($isian)->assertHasErrors([$kolom]);

        $this->assertDatabaseCount('pengeluaran', 0);
    }

    /**
     * @return array<string, array{0: array<string, string>}>
     */
    public static function isianTepatDiBatas(): array
    {
        return [
            'jumlah Rp1' => [['jumlah' => '1']],
            'jumlah Rp100.000.000' => [['jumlah' => '100000000']],
            'tanggal hari ini' => [['tanggal' => '2026-11-20']],
            'keterangan 500 karakter' => [['keterangan' => str_repeat('a', 500)]],
            'lain-lain dengan keterangan' => [['kategori' => 'lain_lain', 'keterangan' => 'Sumbangan RT']],
        ];
    }

    /**
     * @param  array<string, string>  $isian
     */
    #[DataProvider('isianTepatDiBatas')]
    public function test_input_exactly_at_the_limits_is_saved(array $isian): void
    {
        $this->actingAs(User::factory()->adminCabang()->create());

        $this->isiForm($isian)->assertHasNoErrors();

        $this->assertDatabaseCount('pengeluaran', 1);
    }

    public function test_another_admin_of_the_same_branch_can_edit_without_changing_the_original_recorder(): void
    {
        $cabang = Cabang::factory()->create();
        $pencatat = User::factory()->adminCabang()->for($cabang)->create();
        $adminLain = User::factory()->adminCabang()->for($cabang)->create();
        $pengeluaran = Pengeluaran::factory()->for($cabang)->create(['user_id' => $pencatat->id, 'jumlah' => 10000]);
        $this->actingAs($adminLain);

        Livewire::test('pages::cabang.pengeluaran')
            ->call('ubah', $pengeluaran->id)
            ->assertSet('jumlah', '10000')
            ->set('jumlah', '25000')
            ->set('kategori', 'perawatan_mesin')
            ->call('simpan')
            ->assertHasNoErrors();

        $pengeluaran->refresh();
        $this->assertSame(25000, $pengeluaran->jumlah);
        $this->assertSame('perawatan_mesin', $pengeluaran->kategori);
        $this->assertSame($pencatat->id, $pengeluaran->user_id);
        $this->assertSame($cabang->id, $pengeluaran->cabang_id);
    }

    public function test_expense_can_be_deleted_after_confirmation(): void
    {
        $cabang = Cabang::factory()->create();
        $pengeluaran = Pengeluaran::factory()->for($cabang)->create();
        $this->actingAs(User::factory()->adminCabang()->for($cabang)->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->assertSeeHtml('wire:confirm="Hapus pengeluaran ini?')
            ->call('hapus', $pengeluaran->id);

        $this->assertModelMissing($pengeluaran);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function aksiKeCabangLain(): array
    {
        return [
            'ubah' => ['ubah'],
            'hapus' => ['hapus'],
        ];
    }

    #[DataProvider('aksiKeCabangLain')]
    public function test_actions_on_another_branch_expense_return_404(string $aksi): void
    {
        $milikLain = Pengeluaran::factory()->create(['jumlah' => 10000]);
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->call($aksi, $milikLain->id)
            ->assertNotFound();

        $this->assertModelExists($milikLain);
        $this->assertSame(10000, $milikLain->fresh()?->jumlah);
    }

    public function test_tampered_expense_id_in_the_form_cannot_change_another_branch(): void
    {
        $milikLain = Pengeluaran::factory()->create(['jumlah' => 10000]);
        $this->actingAs(User::factory()->adminCabang()->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->set('pengeluaranId', $milikLain->id)
            ->set('kategori', 'listrik_air')
            ->set('jumlah', '1')
            ->set('tanggal', '2026-11-20')
            ->call('simpan')
            ->assertNotFound();

        $this->assertSame(10000, $milikLain->fresh()?->jumlah);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function stafTanpaHak(): array
    {
        return [
            'kasir' => ['kasir'],
            'super admin' => ['superAdmin'],
        ];
    }

    #[DataProvider('stafTanpaHak')]
    public function test_staff_other_than_admin_cabang_are_forbidden(string $peran): void
    {
        $this->actingAs(User::factory()->{$peran}()->create())
            ->get(route('cabang.pengeluaran'))
            ->assertForbidden();
    }

    public function test_courier_customer_and_guest_are_turned_away(): void
    {
        $this->get(route('cabang.pengeluaran'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->kurir()->create())
            ->get(route('cabang.pengeluaran'))
            ->assertRedirect(route('akses-ditolak'));

        auth('web')->logout();

        $this->actingAs(Pelanggan::factory()->create(), 'pelanggan')
            ->get(route('cabang.pengeluaran'))
            ->assertForbidden();
    }

    public function test_later_requests_are_rejected_when_role_no_longer_qualifies(): void
    {
        $admin = User::factory()->adminCabang()->create();
        $this->actingAs($admin);
        $halaman = Livewire::test('pages::cabang.pengeluaran')
            ->call('tambah')
            ->set('kategori', 'listrik_air')
            ->set('jumlah', '10000');

        $admin->forceFill(['role' => 'kasir'])->save();
        $halaman->call('simpan');

        $halaman->assertForbidden();
        $this->assertDatabaseCount('pengeluaran', 0);
    }

    public function test_inactive_branch_shows_safe_message_and_blocks_changes(): void
    {
        $cabang = Cabang::factory()->inactive()->create();
        $pengeluaran = Pengeluaran::factory()->for($cabang)->create();
        $this->actingAs(User::factory()->adminCabang()->for($cabang)->create());

        Livewire::test('pages::cabang.pengeluaran')
            ->assertSeeHtml('data-test="alert-cabang-nonaktif"')
            ->assertDontSeeHtml('data-test="tambah-pengeluaran"')
            ->call('hapus', $pengeluaran->id)
            ->assertForbidden();

        $this->assertModelExists($pengeluaran);
    }

    public function test_list_is_paginated_by_ten(): void
    {
        $cabang = Cabang::factory()->create();
        Pengeluaran::factory()->count(11)->for($cabang)->create();
        $this->actingAs(User::factory()->adminCabang()->for($cabang)->create());

        $halaman = Livewire::test('pages::cabang.pengeluaran');

        $this->assertCount(10, $halaman->instance()->pengeluaranList->items());
        $this->assertSame(11, $halaman->instance()->pengeluaranList->total());
    }

    public function test_user_provided_description_is_escaped(): void
    {
        $cabang = Cabang::factory()->create();
        Pengeluaran::factory()->for($cabang)->create(['keterangan' => "<script>alert('xss')</script>"]);

        $this->actingAs(User::factory()->adminCabang()->for($cabang)->create())
            ->get(route('cabang.pengeluaran'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false);
    }

    public function test_sidebar_link_is_shown_only_to_admin_cabang(): void
    {
        $tautan = 'href="'.route('cabang.pengeluaran').'"';

        $this->actingAs(User::factory()->adminCabang()->create())->get(route('dashboard'))->assertSee($tautan, false);
        $this->actingAs(User::factory()->kasir()->create())->get(route('kasir.transaksi'))->assertDontSee($tautan, false);
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))->assertDontSee($tautan, false);
    }

    /**
     * Form yang sudah diisi data sah, lalu ditimpa isian yang sedang diuji, kemudian disimpan.
     *
     * @param  array<string, string>  $isian
     */
    private function isiForm(array $isian): Testable
    {
        $halaman = Livewire::test('pages::cabang.pengeluaran')->call('tambah');

        foreach (array_merge(['kategori' => 'listrik_air', 'jumlah' => '50000', 'tanggal' => '2026-11-20', 'keterangan' => ''], $isian) as $kolom => $nilai) {
            $halaman->set($kolom, $nilai);
        }

        return $halaman->call('simpan');
    }
}
