<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRevenueTargetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     */
    public function rules(): array
    {
        return [
            'frekuensi' => ['required', Rule::in(['mingguan', 'bulanan', 'tahunan'])],
            'periode_mulai' => ['required', 'date'],
            'segmen' => ['required', Rule::in(['PLN', 'PUBLIK'])],
            'target_nominal' => ['required', 'numeric', 'between:-9999999999999999.99,9999999999999999.99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'frekuensi' => 'jenis periode',
            'periode_mulai' => 'tanggal awal periode',
            'target_nominal' => 'nilai target RKAP',
        ];
    }
}
