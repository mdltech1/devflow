<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListQuestionsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'tag' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
