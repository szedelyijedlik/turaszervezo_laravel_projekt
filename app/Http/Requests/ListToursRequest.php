<?php

namespace App\Http\Requests;

use App\Enums\TourDifficulty;
use Illuminate\Validation\Rule;

class ListToursRequest extends PaginationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => 'sometimes|required|string|max:100',
            'difficulty' => ['sometimes', 'required', Rule::enum(TourDifficulty::class)],
            'from' => 'sometimes|required|date',
            'max_price' => 'sometimes|required|integer|min:0',
            'max_days' => 'sometimes|required|integer|min:1',
            'available' => 'sometimes|required|boolean',
            'sort' => ['sometimes', 'required', Rule::in([
                'id', '-id', 'starts_on', '-starts_on', 'days', '-days',
                'price_per_person', '-price_per_person',
            ])],
        ];
    }
}
