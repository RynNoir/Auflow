<?php

namespace App\Concerns;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Services\KeranjangService;
use Closure;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;

/**
 * Keranjang produk di halaman Livewire walk-in, COD manual, dan pesanan online.
 */
trait MengelolaKeranjang
{
    /**
     * Kode produk => jumlah. Nilai dari browser; selalu diperiksa ulang oleh KeranjangService.
     *
     * @var array<array-key, mixed>
     */
    public array $keranjang = [];

    abstract protected function kanalKeranjang(): Kanal;

    abstract protected function batasKeranjang(): int;

    public function mountMengelolaKeranjang(): void
    {
        $this->kosongkanKeranjang();
    }

    /**
     * Keadaan awal: satu isi ulang, produk yang paling sering dibeli.
     */
    protected function kosongkanKeranjang(): void
    {
        $this->keranjang = array_fill_keys(array_keys($this->katalog()), 0);
        $this->keranjang[KeranjangService::ISI_ULANG] = 1;
    }

    /**
     * @return array<string, array{nama: string, jenis: JenisItem, harga: int}>
     */
    #[Computed]
    public function katalog(): array
    {
        return app(KeranjangService::class)->katalog($this->kanalKeranjang());
    }

    /**
     * Isi keranjang untuk ditampilkan di ringkasan; kosong bila isinya belum sah.
     *
     * @return list<array{produk: string, nama: string, jenis: JenisItem, jumlah: int, harga_satuan: int, subtotal: int}>
     */
    #[Computed]
    public function rincianKeranjang(): array
    {
        try {
            return app(KeranjangService::class)->hitung($this->keranjang, $this->kanalKeranjang(), $this->batasKeranjang());
        } catch (ValidationException) {
            return [];
        }
    }

    #[Computed]
    public function totalHarga(): int
    {
        return array_sum(array_column($this->rincianKeranjang(), 'subtotal'));
    }

    #[Computed]
    public function jumlahTotal(): int
    {
        return array_sum(array_column($this->rincianKeranjang(), 'jumlah'));
    }

    public function ubahJumlah(string $kode, int $perubahan): void
    {
        if (! array_key_exists($kode, $this->katalog())) {
            return;
        }

        $nilai = $this->keranjang[$kode] ?? 0;
        $jumlah = (is_numeric($nilai) ? (int) $nilai : 0) + $perubahan;

        $this->keranjang[$kode] = max(0, min($this->batasKeranjang(), $jumlah));
    }

    /**
     * Aturan validasi Livewire untuk `keranjang`, agar pesannya muncul bersama kolom lain.
     *
     * @return list<mixed>
     */
    protected function aturanKeranjang(): array
    {
        return [
            'required',
            'array',
            function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    app(KeranjangService::class)->hitung((array) $value, $this->kanalKeranjang(), $this->batasKeranjang());
                } catch (ValidationException $e) {
                    $fail($e->validator->errors()->first());
                }
            },
        ];
    }
}
