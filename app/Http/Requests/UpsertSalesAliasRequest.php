<?php

namespace App\Http\Requests;

use App\Support\CanonicalSales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSalesAliasRequest extends FormRequest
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
            'alias' => ['required', 'string', 'max:150'],
            'nama_kanonis' => ['required', 'string', Rule::in(CanonicalSales::all())],
            'pic' => ['nullable', 'string', 'max:150'],
        ];
    }
}
