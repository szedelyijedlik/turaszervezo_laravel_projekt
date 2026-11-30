<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['destination', 'description', 'starts_on', 'days', 'difficulty', 'price_per_person', 'free_places'])]
class Tours extends Model
{
    use HasFactory;

    protected $attributes = ['free_places' => 0];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'days' => 'integer',
            'price_per_person' => 'integer',
            'free_places' => 'integer',
        ];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class, 'tour_id')->chaperone('tour');
    }
}
