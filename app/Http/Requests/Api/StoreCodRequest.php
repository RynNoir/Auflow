<?php

namespace App\Http\Requests\Api;

use App\Enums\MetodePembayaran;
use App\Services\CustomerPhoneService;
use App\Services\KeranjangService;
use App\Services\LokasiAntarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCodRequest extends FormRequest
{
    use MenerimaItems;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ambil tautan dari teks bagikan Google Maps atau WhatsApp yang ditempel kasir.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('lokasi_antar')) {
            $this->merge(['lokasi_antar' => app(LokasiAntarService::class)->normalisasi($this->input('lokasi_antar'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_pemesan' => ['required', 'string', 'min:2', 'max:100'],
            'no_hp_pemesan' => app(CustomerPhoneService::class)->rules(),
            'alamat_antar' => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_antar' => app(LokasiAntarService::class)->rules(),
            'jumlah_galon' => ['required_without:items', 'integer', 'min:1', 'max:'.KeranjangService::MAKSIMAL_STAF],
            ...$this->aturanItems(),
            'metode_bayar' => ['required', 'string', Rule::enum(MetodePembayaran::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pemesan.required' => __('Nama pemesan wajib diisi.'),
            'nama_pemesan.min' => __('Nama pemesan minimal 2 karakter.'),
            'nama_pemesan.max' => __('Nama pemesan maksimal 100 karakter.'),
            'no_hp_pemesan.required' => __('Nomor telepon / WhatsApp pemesan wajib diisi.'),
            'no_hp_pemesan.regex' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
            'alamat_antar.required' => __('Alamat pengantaran wajib diisi.'),
            'alamat_antar.min' => __('Alamat pengantaran minimal 5 karakter.'),
            'alamat_antar.max' => __('Alamat pengantaran maksimal 500 karakter.'),
            'lokasi_antar.max' => __(LokasiAntarService::PESAN_TIDAK_SAH),
            'jumlah_galon.required_without' => __('Jumlah galon wajib diisi.'),
            'jumlah_galon.integer' => __('Jumlah galon harus berupa bilangan bulat.'),
            'jumlah_galon.min' => __('Jumlah galon minimal 1.'),
            'jumlah_galon.max' => __('Jumlah galon maksimal 500 per pesanan.'),
            'metode_bayar.required' => __('Pilih metode pembayaran.'),
            'metode_bayar.Illuminate\Validation\Rules\Enum' => __('Metode pembayaran tidak sah.'),
        ];
    }
}
