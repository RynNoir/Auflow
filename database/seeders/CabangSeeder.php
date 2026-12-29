<?php

namespace Database\Seeders;

use App\Models\Cabang;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk 2 cabang nyata CV. Aufa di Kota Padang (US-03).
 *
 * Dijalankan manual via: php artisan db:seed --class=CabangSeeder
 * Idempotent: menggunakan updateOrCreate dengan kunci nama cabang.
 */
class CabangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = [
            [
                'nama' => 'Cabang Dadok Tunggul Hitam',
                'alamat' => 'Jl. Utama Dadok Tunggul Hitam, Padang',
                // Catatan: Koordinat perkiraan untuk pengujian, perlu diverifikasi PO via Google Maps/OSM.
                'latitude' => -0.8715000,
                'longitude' => 100.3640000,
                'no_telepon' => '081270292712',
                'jam_operasional' => '08:00 - 22:00',
                'is_tutup_sementara' => false,
                'is_active' => true,
            ],
            [
                'nama' => 'Cabang Siteba',
                'alamat' => 'Jl. Siteba, Padang',
                // Catatan: Koordinat perkiraan untuk pengujian, perlu diverifikasi PO via Google Maps/OSM.
                'latitude' => -0.8980000,
                'longitude' => 100.3680000,
                'no_telepon' => '08218434562 / 081270292712',
                'jam_operasional' => '08:00 - 22:00',
                'is_tutup_sementara' => false,
                'is_active' => true,
            ],
        ];

        foreach ($branches as $branch) {
            Cabang::updateOrCreate(
                ['nama' => $branch['nama']],
                [
                    'alamat' => $branch['alamat'],
                    'latitude' => $branch['latitude'],
                    'longitude' => $branch['longitude'],
                    'no_telepon' => $branch['no_telepon'],
                    'jam_operasional' => $branch['jam_operasional'],
                    'is_tutup_sementara' => $branch['is_tutup_sementara'],
                    'is_active' => $branch['is_active'],
                ]
            );
        }
    }
}
