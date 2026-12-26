<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TugaskanKurirRequest extends FormRequest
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
            'kurir_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kurir_id.required' => __('Pilih kurir yang akan ditugaskan.'),
            'kurir_id.integer' => __('Pilih kurir aktif dari cabang yang sama dengan pesanan.'),
        ];
    }
}
