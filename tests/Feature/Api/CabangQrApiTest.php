<?php

namespace Tests\Feature\Api;

use App\Models\Cabang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CabangQrApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_png_transparan_dikirim_ke_android_dengan_latar_putih(): void
    {
        Storage::fake('public');

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();

        $gambar = imagecreatetruecolor(20, 20);
        imagesavealpha($gambar, true);
        $transparan = imagecolorallocatealpha($gambar, 0, 0, 0, 127);
        $this->assertNotFalse($transparan);
        imagefill($gambar, 0, 0, $transparan);
        ob_start();
        imagepng($gambar);
        Storage::disk('public')->put('qr/cabang-'.$cabang->id.'.png', (string) ob_get_clean());

        Sanctum::actingAs($kurir);

        $response = $this->getJson('/api/v1/cabang/qr')
            ->assertOk()
            ->assertJsonPath('data.mime', 'image/jpeg');

        $hasil = imagecreatefromstring((string) base64_decode((string) $response->json('data.base64')));
        $this->assertNotFalse($hasil);

        $warna = imagecolorsforindex($hasil, (int) imagecolorat($hasil, 0, 0));
        $this->assertGreaterThan(240, $warna['red']);
        $this->assertGreaterThan(240, $warna['green']);
        $this->assertGreaterThan(240, $warna['blue']);
    }

    public function test_cabang_tanpa_qr_mengembalikan_404(): void
    {
        Storage::fake('public');

        $kurir = User::factory()->kurir()->for(Cabang::factory()->create(['is_active' => true]))->create();
        Sanctum::actingAs($kurir);

        $this->getJson('/api/v1/cabang/qr')
            ->assertNotFound()
            ->assertJsonPath('message', 'QRIS cabang belum diunggah.');
    }
}
