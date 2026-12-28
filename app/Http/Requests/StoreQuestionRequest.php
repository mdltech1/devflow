<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:15', 'max:255'],
            'body' => ['required', 'string', 'min:30', 'max:30000'],
            'tags' => ['required', 'array', 'min:1', 'max:5'],
            'tags.*' => ['required', 'string', 'max:35', 'regex:/[a-z0-9]/i'],
        ];
    }
}
