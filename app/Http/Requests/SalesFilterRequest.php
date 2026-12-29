<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'minggu' => ['nullable', 'integer', 'between:1,53'],
            'frekuensi' => ['nullable', Rule::in(['mingguan', 'bulanan', 'tahunan'])],
            'segmen' => ['nullable', Rule::in(['SEMUA', 'PLN', 'PUBLIK'])],
            'sales' => ['nullable', 'string', 'max:150'],
            'scenario' => ['nullable', Rule::in(['as_is', 'most_likely', 'optimism'])],
        ];
    }
}
