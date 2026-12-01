<?php

namespace App\Http\Requests\Api;

use App\Enums\JenisItem;
use App\Enums\MetodePembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'jenis_item' => ['required', 'string', Rule::enum(JenisItem::class)],
            'jumlah_galon' => ['required', 'integer', 'min:1', 'max:500'],
            'metode_bayar' => ['required', 'string', Rule::enum(MetodePembayaran::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_item.required' => __('Pilih jenis item transaksi.'),
            'jenis_item.Illuminate\Validation\Rules\Enum' => __('Jenis item tidak sah.'),
            'jumlah_galon.required' => __('Jumlah galon wajib diisi.'),
            'jumlah_galon.integer' => __('Jumlah galon harus berupa bilangan bulat.'),
            'jumlah_galon.min' => __('Jumlah galon minimal 1.'),
            'jumlah_galon.max' => __('Jumlah galon maksimal 500 per transaksi walk-in.'),
            'metode_bayar.required' => __('Pilih metode pembayaran.'),
            'metode_bayar.Illuminate\Validation\Rules\Enum' => __('Metode pembayaran tidak sah.'),
        ];
    }
}
