<?php

namespace App\Http\Requests\Api;

use App\Enums\StatusTransaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusTugasRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    StatusTransaksi::Dijemput->value,
                    StatusTransaksi::Diantar->value,
                    StatusTransaksi::Selesai->value,
                ]),
            ],
            'pembayaran_dikonfirmasi' => [
                'required_if:status,'.StatusTransaksi::Selesai->value,
                'boolean',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => __('Status tujuan wajib dipilih.'),
            'status.in' => __('Status tujuan tidak valid untuk kurir.'),
            'pembayaran_dikonfirmasi.required_if' => __('Konfirmasi pembayaran wajib dicentang sebelum menyelesaikan pesanan.'),
            'pembayaran_dikonfirmasi.boolean' => __('Format konfirmasi pembayaran tidak valid.'),
        ];
    }
}
