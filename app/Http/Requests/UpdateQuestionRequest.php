<?php

namespace App\Http\Requests;

class UpdateQuestionRequest extends StoreQuestionRequest
{
    /** Mêmes règles qu'à la création, mais chaque champ est facultatif. */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach (['title', 'body', 'tags'] as $field) {
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }
}
