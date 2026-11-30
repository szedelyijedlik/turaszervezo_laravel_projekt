<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaginationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'per_page' => 'sometimes|required|integer|between:1,100',
            'page' => 'sometimes|required|integer|min:1',
        ];
    }
}
