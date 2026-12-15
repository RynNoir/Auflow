<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Cabang;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Urutan: 2 cabang pilot (CabangSeeder), lalu akun uji staf untuk pengembangan lokal.
     */
    public function run(): void
    {
        $this->call(CabangSeeder::class);

        if (app()->isProduction()) {
            $this->command->warn('Environment production: akun default tidak dibuat.');

            return;
        }

        $this->seedAkunDefault();
    }

    /**
     * Akun uji per cabang: 1 Admin Cabang, 1 Kasir, dan 2 Kurir.
     * Email cabang Dadok Tunggul Hitam tetap seperti sebelumnya agar akun lama dan dokumen pengujian tetap berlaku.
     *
     * @var array<string, array{kode: string, admin: string, kasir: string, kurir: list<string>}>
     */
    private const AKUN_PER_CABANG = [
        'Cabang Dadok Tunggul Hitam' => [
            'kode' => 'Dadok',
            'admin' => 'admin.cabang@auflow.test',
            'kasir' => 'kasir@auflow.test',
            'kurir' => ['kurir@auflow.test', 'kurir2@auflow.test'],
        ],
        'Cabang Siteba' => [
            'kode' => 'Siteba',
            'admin' => 'admin.siteba@auflow.test',
            'kasir' => 'kasir.siteba@auflow.test',
            'kurir' => ['kurir.siteba@auflow.test', 'kurir2.siteba@auflow.test'],
        ],
    ];

    private function seedAkunDefault(): void
    {
        $akun = [
            ['email' => (string) (config('auflow.seed.superadmin_email') ?: 'superadmin@auflow.test'), 'name' => 'Super Admin (dev)', 'role' => Role::SuperAdmin, 'cabang' => null],
        ];

        foreach (self::AKUN_PER_CABANG as $namaCabang => $data) {
            $cabang = Cabang::query()->where('nama', $namaCabang)->first();

            if ($cabang === null) {
                $this->command->warn("{$namaCabang} belum ada; akun cabangnya dilewati.");

                continue;
            }

            $akun[] = ['email' => $data['admin'], 'name' => "Admin {$data['kode']} (dev)", 'role' => Role::AdminCabang, 'cabang' => $cabang];
            $akun[] = ['email' => $data['kasir'], 'name' => "Kasir {$data['kode']} (dev)", 'role' => Role::Kasir, 'cabang' => $cabang];

            foreach ($data['kurir'] as $urutan => $email) {
                $akun[] = ['email' => $email, 'name' => 'Kurir '.$data['kode'].' '.($urutan + 1).' (dev)', 'role' => Role::Kurir, 'cabang' => $cabang];
            }
        }

        $password = config('auflow.seed.default_password');
        $generated = blank($password);

        if ($generated) {
            $password = Str::password(16);
        }

        $dibuat = [];

        foreach ($akun as $data) {
            if (User::where('email', $data['email'])->exists()) {
                $this->command->info("Akun {$data['email']} sudah ada; dilewati.");

                continue;
            }

            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $password,
            ]);
            $user->role = $data['role'];
            $user->cabang_id = $data['cabang']?->id;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();

            $dibuat[] = [$data['role']->label(), $data['email'], $data['cabang'] !== null ? $data['cabang']->nama : '-'];
        }

        if ($dibuat === []) {
            return;
        }

        $this->command->table(['Peran', 'Email', 'Cabang'], $dibuat);

        if ($generated) {
            $this->command->warn("Password acak untuk akun di atas (simpan sekarang, tidak ditampilkan lagi): {$password}");
        } else {
            $this->command->info('Password akun di atas memakai SEED_DEFAULT_PASSWORD dari .env.');
        }
    }
}
