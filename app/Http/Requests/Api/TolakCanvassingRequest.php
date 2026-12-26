<?php

namespace App\Http\Requests\Api;

use App\Services\VerifikasiCanvassingService;
use Illuminate\Foundation\Http\FormRequest;

class TolakCanvassingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'alasan' => [
                'required',
                'string',
                'min:'.VerifikasiCanvassingService::PANJANG_MINIMAL_ALASAN,
                'max:'.VerifikasiCanvassingService::PANJANG_MAKSIMAL_ALASAN,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan.required' => __('Keterangan wajib diisi.'),
            'alasan.string' => __('Keterangan tidak valid.'),
            'alasan.min' => __('Keterangan minimal :min karakter.'),
            'alasan.max' => __('Keterangan maksimal :max karakter.'),
        ];
    }

    /**
     * Rapikan spasi agar alasan yang hanya berisi spasi tidak lolos batas minimal.
     */
    protected function prepareForValidation(): void
    {
        $alasan = $this->input('alasan');

        if (is_string($alasan)) {
            $this->merge(['alasan' => trim($alasan)]);
        }
    }
}
