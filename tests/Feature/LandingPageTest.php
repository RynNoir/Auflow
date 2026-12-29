<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CabangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_access_landing_page(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewIs('welcome');
        $response->assertSee('Auflow');
        $response->assertSee('Depot Air Minum CV. Aufa');
    }

    public function test_landing_page_displays_official_prices(): void
    {
        config(['auflow.harga.walk_in' => 6000]);
        config(['auflow.harga.cod' => 7000]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Rp6.000');
        $response->assertSee('Rp7.000');
        $response->assertSee('Walk-in');
        $response->assertSee('COD');
    }

    public function test_landing_page_hides_galon_baru_card_when_unconfigured(): void
    {
        config(['auflow.galon_baru' => []]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('data-test="card-galon-baru"', false);
    }

    public function test_landing_page_shows_galon_baru_card_when_configured(): void
    {

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-test="card-galon-baru"', false);
        $response->assertSeeInOrder(['Rp45.000', 'Rp50.000', 'Rp50.000', 'Rp55.000']);
        $response->assertSee('Galon baru dengan keran + air');
    }

    public function test_landing_page_includes_active_branches_in_map_data(): void
    {
        $activeBranch1 = Cabang::factory()->create([
            'nama' => 'Cabang Test A',
            'alamat' => 'Jl. Test No. 1, Padang',
            'latitude' => -0.8715000,
            'longitude' => 100.3640000,
            'is_active' => true,
        ]);

        $activeBranch2 = Cabang::factory()->create([
            'nama' => 'Cabang Test B',
            'alamat' => 'Jl. Test No. 2, Padang',
            'latitude' => -0.8980000,
            'longitude' => 100.3680000,
            'is_active' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Cabang Test A');
        $response->assertSee('Jl. Test No. 1, Padang');
        $response->assertSee('Cabang Test B');
        $response->assertSee('Jl. Test No. 2, Padang');
        $response->assertSee('-0.8715');
        $response->assertSee('100.364');
    }

    public function test_landing_page_excludes_inactive_branches(): void
    {
        $inactiveBranch = Cabang::factory()->inactive()->create([
            'nama' => 'Cabang Nonaktif Rahasia',
            'alamat' => 'Jl. Tidak Boleh Muncul, Padang',
            'latitude' => -0.9000000,
            'longitude' => 100.3700000,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee($inactiveBranch->nama);
        $response->assertDontSee($inactiveBranch->alamat);
    }

    public function test_landing_page_excludes_branches_without_coordinates_from_map(): void
    {
        $branchWithoutCoords = Cabang::factory()->create([
            'nama' => 'Cabang Tanpa Koordinat',
            'alamat' => 'Jl. Belum Ada Titik, Padang',
            'latitude' => null,
            'longitude' => null,
            'is_active' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Cabang Tanpa Koordinat');
    }

    public function test_landing_page_handles_empty_branches_gracefully(): void
    {
        Cabang::query()->delete();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Belum ada cabang aktif yang terdaftar');
        $response->assertSee('0 Cabang');
    }

    public function test_landing_page_includes_mandatory_openstreetmap_attribution(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('OpenStreetMap');
        $response->assertSee('https://www.openstreetmap.org/copyright', false);
    }

    public function test_landing_page_contains_whatsapp_contact_with_configured_number(): void
    {
        config(['services.admin_whatsapp_number' => '6281234567890']);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_authenticated_customer_can_access_landing_page_and_sees_profile_in_navbar(): void
    {
        $customer = Pelanggan::factory()->create(['nama' => 'Budi Santoso']);

        $response = $this->actingAs($customer, 'pelanggan')->get(route('home'));

        $response->assertOk();
        $response->assertSee('Budi Santoso');
        $response->assertSee('data-test="customer-logout-button"', false);
        $response->assertDontSee('data-test="customer-login-link"', false);
    }

    public function test_branch_name_and_address_are_escaped_on_landing_page(): void
    {
        Cabang::factory()->create([
            'nama' => "Cabang <script>alert('xss')</script>",
            'alamat' => 'Jl. <img src=x onerror=alert(1)>',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_authenticated_staff_sees_staff_dashboard_link_in_navbar(): void
    {
        $cabang = Cabang::factory()->create();
        $staff = User::factory()->create([
            'name' => 'Admin Cabang 1',
            'role' => Role::AdminCabang,
            'cabang_id' => $cabang->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff)->get(route('home'));

        $response->assertOk();
        $response->assertSee('Dasbor Staf');
        $response->assertSee(route('dashboard'), false);
    }

    public function test_cabang_seeder_is_idempotent_and_seeds_expected_branches(): void
    {
        $this->seed(CabangSeeder::class);

        $this->assertDatabaseCount('cabang', 2);
        $this->assertDatabaseHas('cabang', [
            'nama' => 'Cabang Dadok Tunggul Hitam',
            'alamat' => 'Jl. Utama Dadok Tunggul Hitam, Padang',
            'no_telepon' => '081270292712',
            'jam_operasional' => '08:00 - 22:00',
            'is_tutup_sementara' => false,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('cabang', [
            'nama' => 'Cabang Siteba',
            'alamat' => 'Jl. Siteba, Padang',
            'no_telepon' => '08218434562 / 081270292712',
            'jam_operasional' => '08:00 - 22:00',
            'is_tutup_sementara' => false,
            'is_active' => true,
        ]);

        // Re-run to verify idempotency
        $this->seed(CabangSeeder::class);
        $this->assertDatabaseCount('cabang', 2);
    }

    public function test_landing_page_exposes_per_branch_contact_hours_and_wa_links(): void
    {
        $this->seed(CabangSeeder::class);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('081270292712');
        $response->assertSee('08218434562');
        $response->assertSee('6281270292712');
        $response->assertSee('628218434562');
        $response->assertSee('08.00 – 22.00 WIB');
        $response->assertSee('Lihat Detail');
        $response->assertSee('id="branch-detail-modal"', false);
        $response->assertDontSee('branch-modal-maps', false);
        $response->assertDontSee('Petunjuk Arah');

        $branches = collect($response->viewData('branches'))->keyBy('nama');
        $dadok = $branches->get('Cabang Dadok Tunggul Hitam');
        $siteba = $branches->get('Cabang Siteba');

        $this->assertNotNull($dadok);
        $this->assertNotNull($siteba);
        $this->assertSame('08.00 – 22.00 WIB', $dadok['jam_operasional_ringkas']);
        $this->assertSame('08.00 – 22.00 WIB', $siteba['jam_operasional_ringkas']);
        $this->assertCount(1, $dadok['whatsapp_links']);
        $this->assertCount(2, $siteba['whatsapp_links']);
        $this->assertStringContainsString('https://wa.me/6281270292712', $dadok['whatsapp_url']);
        $this->assertStringContainsString('https://wa.me/628218434562', $siteba['whatsapp_links'][0]['url']);
        $this->assertStringContainsString('https://wa.me/6281270292712', $siteba['whatsapp_links'][1]['url']);
    }

    public function test_branch_without_contact_or_hours_displays_unavailable_label(): void
    {
        $cabang = Cabang::factory()->create([
            'nama' => 'Cabang Baru Kosong',
            'alamat' => 'Jl. Baru, Padang',
            'latitude' => -0.9100000,
            'longitude' => 100.3700000,
            'no_telepon' => null,
            'jam_operasional' => null,
            'is_active' => true,
        ]);

        $this->assertSame('Belum tersedia', $cabang->statusOperasionalLabel());
        $this->assertSame('Belum tersedia', $cabang->jamOperasionalLabel());
        $this->assertNull($cabang->whatsappUrl());

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Cabang Baru Kosong');
        $response->assertSee('Belum tersedia');
    }

    public function test_branch_open_closed_status_respects_asia_jakarta_timezone_and_temporary_close(): void
    {
        $cabang = Cabang::factory()->create([
            'jam_operasional' => '08:00 - 22:00',
            'is_tutup_sementara' => false,
        ]);

        $waktuBuka = CarbonImmutable::create(2026, 12, 29, 10, 0, 0, 'Asia/Jakarta');
        $waktuTutup = CarbonImmutable::create(2026, 12, 29, 22, 30, 0, 'Asia/Jakarta');

        $this->assertTrue($cabang->isSedangBuka($waktuBuka));
        $this->assertSame('Buka', $cabang->statusOperasionalLabel($waktuBuka));

        $this->assertFalse($cabang->isSedangBuka($waktuTutup));
        $this->assertSame('Tutup', $cabang->statusOperasionalLabel($waktuTutup));

        $cabang->is_tutup_sementara = true;
        $this->assertFalse($cabang->isSedangBuka($waktuBuka));
        $this->assertSame('Tutup', $cabang->statusOperasionalLabel($waktuBuka));
    }

    public function test_landing_page_navbar_has_section_anchors_and_initial_active_state_on_beranda(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        // Verifikasi tautan navigasi seksi dengan atribut data-nav-section
        $response->assertSee('data-nav-section="hero"', false);
        $response->assertSee('data-nav-section="harga"', false);
        $response->assertSee('data-nav-section="cara-pesan"', false);
        $response->assertSee('data-nav-section="lokasi-cabang"', false);

        // Verifikasi seksi awal (Beranda) memiliki aria-current="page"
        $response->assertSee('aria-current="page"', false);

        // Verifikasi tombol non-seksi tidak memiliki data-nav-section
        $response->assertDontSee('data-nav-section="whatsapp"', false);
        $response->assertDontSee('data-nav-section="pesan"', false);
        $response->assertDontSee('data-nav-section="login"', false);
    }

    public function test_landing_page_sections_have_scroll_margin_offsets_for_navbar_clearance(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        // Pastikan masing-masing seksi memiliki ID dan class scroll-mt untuk clearance navbar sticky
        $response->assertSee('id="hero"', false);
        $response->assertSee('id="harga"', false);
        $response->assertSee('id="cara-pesan"', false);
        $response->assertSee('id="lokasi-cabang"', false);
        $response->assertSee('scroll-mt-20', false);
    }

    public function test_customer_navbar_component_renders_independently_without_error(): void
    {
        $view = $this->blade('<x-customer-navbar />');

        $view->assertSee('Auflow');
        $view->assertSee('data-nav-section="hero"', false);
        $view->assertSee('data-nav-section="lokasi-cabang"', false);
    }

    public function test_cara_pesan_cards_link_to_correct_routes_for_guests(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-test="cara-pesan-step-1"', false);
        $response->assertSee('href="'.route('customer.login').'"', false);
        $response->assertSee('data-test="cara-pesan-step-2"', false);
        $response->assertSee('href="'.route('pelanggan.pesan').'"', false);
        $response->assertSee('data-test="cara-pesan-step-3"', false);
        $response->assertSee('href="'.route('pelanggan.riwayat').'"', false);

        // Guest yang membuka Langkah 02 atau 03 diarahkan ke halaman login terlebih dahulu
        $this->get(route('pelanggan.pesan'))->assertRedirect(route('customer.login'));
        $this->get(route('pelanggan.riwayat'))->assertRedirect(route('customer.login'));
    }

    public function test_cara_pesan_step_1_links_directly_to_order_page_for_authenticated_customer(): void
    {
        $customer = Pelanggan::factory()->create();

        $response = $this->actingAs($customer, 'pelanggan')->get(route('home'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'href="'.route('pelanggan.pesan').'"',
            'data-test="cara-pesan-step-1"',
            'href="'.route('pelanggan.pesan').'"',
            'data-test="cara-pesan-step-2"',
            'href="'.route('pelanggan.riwayat').'"',
            'data-test="cara-pesan-step-3"',
        ], false);
    }
}
