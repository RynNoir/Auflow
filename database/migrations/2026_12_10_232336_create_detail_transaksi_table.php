<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Isi transaksi per produk, agar satu transaksi bisa memuat beberapa produk.
 * Canvassing tidak memakai tabel ini karena selalu isi ulang.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi')->cascadeOnDelete();
            // Kode produk di config/auflow.php; nama dan harga disalin agar histori tidak berubah.
            $table->string('produk', 50);
            $table->string('nama', 100);
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga_satuan');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();

            $table->unique(['transaksi_id', 'produk']);
        });

        $this->pindahkanTransaksiLama();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }

    /**
     * Transaksi sebelum fitur keranjang selalu berisi satu produk.
     */
    private function pindahkanTransaksiLama(): void
    {
        DB::table('transaksi')
            ->whereIn('jenis_kanal', ['walk_in', 'cod'])
            ->orderBy('id')
            ->chunkById(500, function ($daftar): void {
                DB::table('detail_transaksi')->insert($daftar->map(fn (object $transaksi): array => [
                    'transaksi_id' => $transaksi->id,
                    'produk' => $transaksi->jenis_item,
                    'nama' => $transaksi->jenis_item === 'galon_baru' ? 'Galon kosong baru' : 'Air isi ulang',
                    'jumlah' => $transaksi->jumlah_galon,
                    'harga_satuan' => intdiv((int) $transaksi->total_harga, max(1, (int) $transaksi->jumlah_galon)),
                    'subtotal' => $transaksi->total_harga,
                    'created_at' => $transaksi->created_at,
                    'updated_at' => $transaksi->updated_at,
                ])->all());
            });
    }
};
