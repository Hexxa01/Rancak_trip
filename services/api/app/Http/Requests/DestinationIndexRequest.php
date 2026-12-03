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
        return ['min_rating' => 'sometimes|numeric|between:1,5', 'search' => ['sometimes', 'nullable', 'string', 'max:120'], 'region_id' => ['sometimes', 'nullable', 'integer', 'exists:regions,id'],
            'category' => ['sometimes', 'nullable', 'string', 'exists:categories,slug'],
            'min_price' => 'sometimes|integer|min:0|max:2147483647', 'max_price' => 'sometimes|integer|min:0|max:2147483647', 'facility' => 'sometimes|string|exists:facilities,slug',
            'status' => ['sometimes', 'nullable', Rule::in(['OPEN', 'TEMPORARILY_CLOSED', 'UNDER_MAINTENANCE'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:50']];
    }
}
