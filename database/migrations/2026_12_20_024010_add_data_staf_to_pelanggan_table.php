<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data pelanggan yang disimpan staf dari COD manual dan konfirmasi pemilik nomor HP (US-33).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->foreignId('disimpan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('nomor_dikonfirmasi_pada')->nullable();
            $table->string('kode_konfirmasi', 10)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disimpan_oleh');
            $table->dropColumn(['nomor_dikonfirmasi_pada', 'kode_konfirmasi']);
        });
    }
};
