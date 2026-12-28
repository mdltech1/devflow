<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListTagsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
