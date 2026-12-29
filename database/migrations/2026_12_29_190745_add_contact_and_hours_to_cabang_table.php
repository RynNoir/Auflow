<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cabang', function (Blueprint $table) {
            $table->string('no_telepon', 100)->nullable()->after('longitude');
            $table->string('jam_operasional', 50)->nullable()->after('no_telepon');
            $table->boolean('is_tutup_sementara')->default(false)->after('jam_operasional');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cabang', function (Blueprint $table) {
            $table->dropColumn(['no_telepon', 'jam_operasional', 'is_tutup_sementara']);
        });
    }
};
