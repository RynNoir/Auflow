<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konfirmasi nomor HP lewat WhatsApp dihapus: pesanan yang dicatat staf tidak pernah ditampilkan ke akun pelanggan
 * (US-33, keputusan Reyhan, disetujui PO Fikri, 29 Des 2026).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['nomor_dikonfirmasi_pada', 'kode_konfirmasi']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->timestamp('nomor_dikonfirmasi_pada')->nullable();
            $table->string('kode_konfirmasi', 10)->nullable();
        });
    }
};
