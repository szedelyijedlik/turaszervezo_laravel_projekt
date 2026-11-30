<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListToursRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Requests\StoreToursRequest;
use App\Http\Requests\UpdateToursRequest;
use App\Http\Resources\ParticipantResource;
use App\Http\Resources\TourResource;
use App\Models\Tours;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ToursController extends Controller
{
    public function index(ListToursRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Tours::withCount('participants');

        if (isset($filters['search'])) {
            $query->where('destination', 'like', '%'.$filters['search'].'%');
        }
        if (isset($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }
        if (isset($filters['from'])) {
            $query->whereDate('starts_on', '>=', $request->date('from')->toDateString());
        }
        if (isset($filters['max_price'])) {
            $query->where('price_per_person', '<=', $filters['max_price']);
        }
        if (isset($filters['max_days'])) {
            $query->where('days', '<=', $filters['max_days']);
        }
        if ($request->boolean('available')) {
            $query->where('free_places', '>', 0);
        }

        $sort = $filters['sort'] ?? 'starts_on';
        $query->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc');

        return TourResource::collection(
            $query->orderBy('id')->paginate($request->integer('per_page', 15))->withQueryString()
        );
    }

    public function store(StoreToursRequest $request): TourResource
    {
        return TourResource::make(Tours::create($request->validated()));
    }

    public function show(Tours $tour): TourResource
    {
        return TourResource::make($tour->load('participants')->loadCount('participants'));
    }

    public function update(UpdateToursRequest $request, Tours $tour): TourResource
    {
        $tour->update($request->validated());

        return TourResource::make($tour->refresh());
    }

    public function destroy(Tours $tour): Response|JsonResponse
    {
        return DB::transaction(function () use ($tour): Response|JsonResponse {
            $tour = Tours::lockForUpdate()->findOrFail($tour->id);

            if ($tour->participants()->exists()) {
                return response()->json(['message' => 'Cannot delete a tour with active participants.'], 409);
            }

            $tour->delete();

            return response()->noContent();
        });
    }

    public function participants(Tours $tour, PaginationRequest $request): AnonymousResourceCollection
    {
        return ParticipantResource::collection(
            $tour->participants()->latest()->orderByDesc('id')
                ->paginate($request->integer('per_page', 15))->withQueryString()
        );
    }

    public function calculate_revenue(Tours $tour): JsonResponse
    {
        $headcount = $tour->participants()->sum('persons');
        $revenue = $tour->price_per_person * $headcount;

        return response()->json([
            'sum_headcount' => $headcount,
            'calulated_revanue_ft' => $revenue,
            'calulated_revanue_dollar' => round($revenue / 338.755509),
        ]);
    }
}
