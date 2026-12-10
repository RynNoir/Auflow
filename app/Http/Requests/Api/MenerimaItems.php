<?php

namespace App\Http\Requests\Api;

use App\Services\KeranjangService;

/**
 * Isi transaksi lewat `items` (beberapa produk) atau `jumlah_galon` saja (isi ulang, format lama).
 */
trait MenerimaItems
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function aturanItems(): array
    {
        return [
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.produk' => ['required', 'string', 'distinct'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:'.KeranjangService::MAKSIMAL_STAF],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function keranjang(): array
    {
        if (! $this->has('items')) {
            return [KeranjangService::ISI_ULANG => $this->integer('jumlah_galon')];
        }

        $keranjang = [];

        foreach ($this->validated('items') as $item) {
            $keranjang[(string) $item['produk']] = (int) $item['jumlah'];
        }

        return $keranjang;
    }
}
