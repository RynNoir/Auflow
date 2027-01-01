<?php

namespace App\Http\Resources\Api;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaksi
 */
class TransaksiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cabang_id' => $this->cabang_id,
            'pelanggan_id' => $this->pelanggan_id,
            'kurir_id' => $this->kurir_id,
            'jenis_kanal' => $this->jenis_kanal->value,
            'jenis_kanal_label' => $this->jenis_kanal->label(),
            'jenis_item' => $this->jenis_item->value,
            'jenis_item_label' => $this->jenis_item->label(),
            'jumlah_galon' => $this->jumlah_galon,
            'items' => $this->whenLoaded('detail', fn (): array => array_values($this->detail->map(fn (DetailTransaksi $baris): array => [
                'produk' => $baris->produk,
                'nama' => $baris->nama,
                'jumlah' => $baris->jumlah,
                'harga_satuan' => $baris->harga_satuan,
                'subtotal' => $baris->subtotal,
            ])->all())),
            'total_harga' => $this->total_harga,
            'metode_bayar' => $this->metode_bayar->value,
            'metode_bayar_label' => $this->metode_bayar->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'tanggal' => $this->tanggal->toDateString(),
            'nama_pemesan' => $this->nama_pemesan,
            'no_hp_pemesan' => $this->no_hp_pemesan,
            'alamat_antar' => $this->alamat_antar,
            'lokasi_antar' => $this->lokasi_antar,
            'dicatat_oleh' => $this->dicatat_oleh,
            'diverifikasi_oleh' => $this->diverifikasi_oleh,
            'cabang' => $this->whenLoaded('cabang', fn (): ?array => $this->cabang ? [
                'id' => $this->cabang->id,
                'nama' => $this->cabang->nama,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
