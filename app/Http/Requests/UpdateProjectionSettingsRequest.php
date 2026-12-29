<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectionSettingsRequest extends FormRequest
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
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'co_retention_pct' => ['required', 'numeric', 'between:0,100'],
            'nr_probability_pct' => ['required', 'numeric', 'between:0,100'],
            'pipeline_value_column' => ['required', Rule::in(['selisih', 'harga_baru'])],
        ];
    }
}
