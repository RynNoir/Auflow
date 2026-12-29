<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Mengisi data kontak & jam operasional yang masih kosong (NULL / '')
     * pada dua cabang resmi CV. Aufa tanpa menimpa data yang sudah diubah Admin.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cabang')) {
            return;
        }

        $hasTelepon = Schema::hasColumn('cabang', 'no_telepon');
        $hasJam = Schema::hasColumn('cabang', 'jam_operasional');

        if (! $hasTelepon && ! $hasJam) {
            return;
        }

        $defaults = [
            'Cabang Dadok Tunggul Hitam' => [
                'no_telepon' => '081270292712',
                'jam_operasional' => '08:00 - 22:00',
            ],
            'Cabang Siteba' => [
                'no_telepon' => '08218434562 / 081270292712',
                'jam_operasional' => '08:00 - 22:00',
            ],
        ];

        foreach ($defaults as $nama => $data) {
            if ($hasTelepon) {
                DB::table('cabang')
                    ->where('nama', $nama)
                    ->where(function ($query) {
                        $query->whereNull('no_telepon')->orWhere('no_telepon', '');
                    })
                    ->update(['no_telepon' => $data['no_telepon']]);
            }

            if ($hasJam) {
                DB::table('cabang')
                    ->where('nama', $nama)
                    ->where(function ($query) {
                        $query->whereNull('jam_operasional')->orWhere('jam_operasional', '');
                    })
                    ->update(['jam_operasional' => $data['jam_operasional']]);
            }
        }
    }

    /**
     * Reverse the migrations.
     * Tidak menghapus data operasional cabang yang mungkin sudah aktif di production.
     */
    public function down(): void
    {
        //
    }
};
