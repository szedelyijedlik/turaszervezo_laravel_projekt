<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParticipantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tour_id' => $this->tour_id,
            'destination' => $this->tour->destination,
            'name' => $this->name,
            'phone' => $this->phone,
            'persons' => $this->persons,
            'total_price' => $this->tour->price_per_person * $this->persons,
            'registered_at' => $this->created_at->format('Y-m-d H:i'),
        ];
    }
}
