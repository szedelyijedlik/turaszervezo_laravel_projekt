<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginationRequest;
use App\Http\Requests\StoreParticipantRequest;
use App\Http\Requests\UpdateParticipantRequest;
use App\Http\Resources\ParticipantResource;
use App\Models\Participant;
use App\Models\Tours;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantController extends Controller
{
    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        $participants = Participant::with('tour')->latest()->orderByDesc('id')
            ->paginate($request->integer('per_page', 15))->withQueryString();

        return ParticipantResource::collection($participants);
    }

    public function store(StoreParticipantRequest $request): ParticipantResource
    {
        $data = $request->validated();
        $persons = (int) ($data['persons'] ?? 1);

        $participant = DB::transaction(function () use ($data, $persons): Participant {
            $tour = Tours::lockForUpdate()->find($data['tour_id']);

            if (! $tour) {
                throw ValidationException::withMessages(['tour_id' => 'The selected tour is invalid.']);
            }

            if ($tour->starts_on->lessThanOrEqualTo(today())) {
                throw ValidationException::withMessages(['tour_id' => 'This tour has already started.']);
            }

            if ($tour->free_places < $persons) {
                throw ValidationException::withMessages([
                    'persons' => "Not enough free places (available: {$tour->free_places}).",
                ]);
            }

            $tour->decrement('free_places', $persons);

            return $tour->participants()->create(array_merge($data, ['persons' => $persons]));
        });

        return ParticipantResource::make($participant);
    }

    public function show(Participant $participant): ParticipantResource
    {
        return ParticipantResource::make($participant->load('tour'));
    }

    public function update(UpdateParticipantRequest $request, Participant $participant): ParticipantResource
    {
        $participant->update($request->validated());

        return ParticipantResource::make($participant->load('tour'));
    }

    public function destroy(Participant $participant): Response
    {
        DB::transaction(function () use ($participant): void {
            $booking = Participant::lockForUpdate()->findOrFail($participant->id);
            $booking->tour()->increment('free_places', $booking->persons);
            $booking->delete();
        });

        return response()->noContent();
    }
}
