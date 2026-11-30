<?php

namespace App\Http\Requests;

use App\Enums\TourDifficulty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreToursRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'destination' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:today'],
            'days' => ['required', 'integer', 'between:1,14'],
            'difficulty' => ['required', Rule::enum(TourDifficulty::class)],
            'price_per_person' => ['required', 'integer', 'min:0'],
            'free_places' => ['integer', 'between:0,60'],
        ];
    }

    public function messages(): array
    {
        return ['starts_on.after' => 'The tour must start after today.'];
    }
}
