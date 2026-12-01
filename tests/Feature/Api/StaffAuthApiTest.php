<?php

namespace Tests\Feature\Api;

use App\Enums\Role;
use App\Models\Cabang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class StaffAuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_aktif_dapat_login_dan_memperoleh_token_sanctum(): void
    {
        $cabang = Cabang::factory()->create(['nama' => 'Cabang Dadok Tunggul Hitam']);
        $kasir = User::factory()->kasir()->for($cabang)->create([
            'name' => 'Kasir Shalwa',
            'email' => 'kasir@auflow.test',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'kasir@auflow.test',
            'password' => 'password',
            'device_name' => 'flutter-kasir',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'role_label',
                    'cabang_id',
                    'is_active',
                    'cabang' => ['id', 'nama', 'alamat', 'is_active'],
                ],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $kasir->id)
            ->assertJsonPath('user.role', Role::Kasir->value)
            ->assertJsonPath('user.cabang_id', $cabang->id)
            ->assertJsonPath('user.cabang.nama', 'Cabang Dadok Tunggul Hitam');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $kasir->id,
            'name' => 'flutter-kasir',
        ]);
    }

    public function test_kurir_aktif_dapat_login_dan_memperoleh_token_sanctum(): void
    {
        $cabang = Cabang::factory()->create(['nama' => 'Cabang Siteba']);
        $kurir = User::factory()->kurir()->for($cabang)->create([
            'email' => 'kurir@auflow.test',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'kurir@auflow.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $kurir->id)
            ->assertJsonPath('user.role', Role::Kurir->value)
            ->assertJsonPath('user.cabang_id', $cabang->id);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $kurir->id,
            'name' => 'flutter-app',
        ]);
    }

    public function test_super_admin_dan_admin_cabang_ditolak_login_api(): void
    {
        $cabang = Cabang::factory()->create();
        User::factory()->superAdmin()->create(['email' => 'super@auflow.test']);
        User::factory()->adminCabang()->for($cabang)->create(['email' => 'admin@auflow.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'super@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_kasir_dan_kurir_nonaktif_ditolak_login_api(): void
    {
        $cabang = Cabang::factory()->create();
        User::factory()->kasir()->for($cabang)->inactive()->create(['email' => 'kasir.off@auflow.test']);
        User::factory()->kurir()->for($cabang)->inactive()->create(['email' => 'kurir.off@auflow.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kasir.off@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kurir.off@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_kasir_dan_kurir_tanpa_cabang_ditolak_login_api(): void
    {
        User::factory()->kasir()->create(['email' => 'kasir.nocabang@auflow.test', 'cabang_id' => null]);
        User::factory()->kurir()->create(['email' => 'kurir.nocabang@auflow.test', 'cabang_id' => null]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kasir.nocabang@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kurir.nocabang@auflow.test',
            'password' => 'password',
        ])->assertForbidden();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_kredensial_salah_ditolak_tanpa_token(): void
    {
        $cabang = Cabang::factory()->create();
        User::factory()->kasir()->for($cabang)->create(['email' => 'kasir@auflow.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kasir@auflow.test',
            'password' => 'password-salah',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'tidakada@auflow.test',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_api_dibatasi_rate_limiting(): void
    {
        $cabang = Cabang::factory()->create();
        User::factory()->kasir()->for($cabang)->create(['email' => 'kasir@auflow.test']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'kasir@auflow.test',
                'password' => 'salah',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kasir@auflow.test',
            'password' => 'password',
        ])->assertStatus(429);

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_endpoint_me_mengembalikan_profil_staf_yang_login(): void
    {
        $cabang = Cabang::factory()->create(['nama' => 'Cabang Siteba']);
        $kurir = User::factory()->kurir()->for($cabang)->create(['name' => 'Kurir Budi']);
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $kurir->id)
            ->assertJsonPath('user.name', 'Kurir Budi')
            ->assertJsonPath('user.role', Role::Kurir->value)
            ->assertJsonPath('user.cabang.nama', 'Cabang Siteba');
    }

    public function test_endpoint_terlindungi_menolak_tanpa_token_atau_token_palsu(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();

        $this->withToken('token-tidak-valid')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_logout_mencabut_token_saat_ini(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_menonaktifkan_staf_oleh_admin_cabang_mencabut_semua_token_sanctum(): void
    {
        $cabang = Cabang::factory()->create();
        $adminCabang = User::factory()->adminCabang()->for($cabang)->create();
        $kurir = User::factory()->kurir()->for($cabang)->create(['is_active' => true]);

        $tokenPertama = $kurir->createToken('hp-kurir-1')->plainTextToken;
        $tokenKedua = $kurir->createToken('hp-kurir-2')->plainTextToken;

        $this->assertSame(2, $kurir->tokens()->count());

        $this->actingAs($adminCabang)
            ->post(route('cabang.staf.toggle-active', $kurir))
            ->assertRedirect(route('cabang.staf.index'));

        $this->assertFalse($kurir->fresh()?->is_active);
        $this->assertSame(0, $kurir->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenPertama)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->withToken($tokenKedua)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_middleware_api_menolak_token_jika_akun_nonaktif_atau_peran_berubah_di_database(): void
    {
        $cabang = Cabang::factory()->create();
        $kasir = User::factory()->kasir()->for($cabang)->create(['is_active' => true]);
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        // Simulasikan perubahan langsung di database tanpa melalui StafController
        $kasir->is_active = false;
        $kasir->save();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();

        // Token ikut dibersihkan oleh middleware saat mendeteksi akun nonaktif
        $this->assertSame(0, PersonalAccessToken::count());
    }
}
