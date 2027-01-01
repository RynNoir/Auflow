<?php

namespace Tests\Feature\Kurir;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menu QRIS: kurir dan kasir menunjukkan QRIS cabangnya kepada pelanggan.
 */
class QrisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_courier_sees_own_branch_qr_on_the_qris_page(): void
    {
        $kurir = User::factory()->kurir()->create();
        Storage::disk('public')->put('qr/cabang-'.$kurir->cabang_id.'.png', 'isi');
        $kurirLain = User::factory()->kurir()->create();
        Storage::disk('public')->put('qr/cabang-'.$kurirLain->cabang_id.'.png', 'isi');

        $this->actingAs($kurir)->get(route('kurir.qris'))
            ->assertOk()
            ->assertSee((string) $kurir->cabang?->nama)
            ->assertSee('qr/cabang-'.$kurir->cabang_id.'.png', false)
            ->assertDontSee('qr/cabang-'.$kurirLain->cabang_id.'.png', false);
    }

    public function test_missing_qr_shows_a_message(): void
    {
        $kurir = User::factory()->kurir()->create();

        Livewire::actingAs($kurir)->test('pages::kurir.qris')->assertSeeHtml('data-test="qr-kosong"');
    }

    public function test_qris_menu_sits_between_tasks_and_canvassing_for_couriers_only(): void
    {
        $this->actingAs(User::factory()->kurir()->create())->get(route('kurir.tugas'))
            ->assertSeeInOrder([route('kurir.tugas'), route('kurir.qris'), route('kurir.canvassing')]);

        $this->actingAs(User::factory()->kasir()->create())->get(route('kasir.transaksi'))->assertDontSee(route('kurir.qris'));
        $this->actingAs(User::factory()->kasir()->create())->get(route('kurir.qris'))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('kurir.qris'))->assertRedirect(route('login'));
    }

    public function test_cashier_sees_branch_qr_only_when_qris_payment_is_chosen(): void
    {
        $kasir = User::factory()->kasir()->create();
        Storage::disk('public')->put('qr/cabang-'.$kasir->cabang_id.'.png', 'isi');

        Livewire::actingAs($kasir)->test('pages::kasir.transaksi')
            ->assertDontSeeHtml('data-test="qris-walkin"')
            ->call('pilihMetode', 'qr')
            ->assertSeeHtml('data-test="qris-walkin"')
            ->assertSeeHtml('qr/cabang-'.$kasir->cabang_id.'.png')
            ->call('pilihMetode', 'tunai')
            ->assertDontSeeHtml('data-test="qris-walkin"');
    }
}
