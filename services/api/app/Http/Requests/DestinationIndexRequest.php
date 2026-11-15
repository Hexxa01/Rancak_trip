<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestinationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['search' => ['sometimes', 'nullable', 'string', 'max:120'], 'region_id' => ['sometimes', 'nullable', 'integer', 'exists:regions,id'],
            'category' => ['sometimes', 'nullable', 'string', 'exists:categories,slug'],
            'status' => ['sometimes', 'nullable', Rule::in(['OPEN', 'TEMPORARILY_CLOSED', 'UNDER_MAINTENANCE'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:50']];
    }
}
