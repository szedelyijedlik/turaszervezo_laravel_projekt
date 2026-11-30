<?php

use App\Models\Participant;
use App\Models\Tours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('books, updates and cancels a registration with its tour', function () {
    $tour = Tours::factory()->create(['days' => 1, 'free_places' => 3, 'price_per_person' => 7900]);
    $input = ['tour_id' => $tour->id, 'name' => 'Kiss Anna', 'phone' => '+36 30 123 4567'];
    $id = $this->postJson('/api/participants', $input)->assertCreated()
        ->assertJsonPath('data.persons', 1)->assertJsonPath('data.total_price', 7900)
        ->assertJsonPath('data.destination', $tour->destination)->json('data.id');

    $this->postJson('/api/participants', $input + ['persons' => 3])->assertUnprocessable()
        ->assertJsonPath('errors.persons.0', 'Not enough free places (available: 2).');
    $this->assertDatabaseCount('participants', 1);
    expect($tour->refresh()->free_places)->toBe(2);

    $this->patchJson("/api/participants/$id", ['name' => 'Kiss Éva', 'persons' => 5, 'tour_id' => 999])
        ->assertOk()->assertJsonPath('data.name', 'Kiss Éva')->assertJsonPath('data.persons', 1)
        ->assertJsonPath('data.tour_id', $tour->id);
    $this->getJson("/api/participants/$id")->assertOk()->assertJsonPath('data.total_price', 7900);
    $this->getJson('/api/participants')->assertOk()->assertJsonPath('data.0.id', $id);
    $this->getJson("/api/tours/$tour->id/participants")->assertOk()->assertJsonPath('data.0.id', $id);
    $this->getJson("/api/tours/$tour->id")->assertOk()->assertJsonPath('data.participants_count', 1)
        ->assertJsonPath('data.participants.0.id', $id)->assertJsonPath('data.ends_on', $tour->starts_on->toDateString());
    $this->getJson("/api/tours/$tour->id/revenue")->assertOk()->assertJsonPath('sum_headcount', 1)
        ->assertJsonPath('calulated_revanue_ft', 7900);
    $this->deleteJson("/api/tours/$tour->id")->assertConflict();

    $this->deleteJson("/api/participants/$id")->assertNoContent();
    $this->deleteJson("/api/participants/$id")->assertNotFound();
    expect($tour->refresh()->free_places)->toBe(3);
    $this->deleteJson("/api/tours/$tour->id")->assertNoContent();
});

it('rejects bookings on the start date and afterwards', function (int $daysAgo) {
    $tour = Tours::factory()->create(['starts_on' => today()->subDays($daysAgo), 'free_places' => 3]);
    $this->postJson('/api/participants', ['tour_id' => $tour->id, 'name' => 'Kiss Anna', 'phone' => '123'])
        ->assertUnprocessable()->assertJsonValidationErrors('tour_id');
    expect($tour->refresh()->free_places)->toBe(3);
    $this->assertDatabaseCount('participants', 0);
})->with([0, 1]);

it('applies tour defaults and preserves zero-price filters across pages', function () {
    $input = [
        'destination' => 'Pilis', 'starts_on' => today()->addDay()->toDateString(), 'days' => 2,
        'difficulty' => 'medium', 'price_per_person' => 0,
    ];
    $id = $this->postJson('/api/tours', $input)->assertCreated()->assertJsonPath('data.full', true)
        ->assertJsonPath('data.free_places', 0)->assertJsonPath('data.difficulty_level', 2)
        ->assertJsonPath('data.ends_on', today()->addDays(2)->toDateString())->json('data.id');
    $this->postJson('/api/tours', $input + ['free_places' => null])->assertUnprocessable();
    $this->patchJson("/api/tours/$id", ['free_places' => null])->assertUnprocessable();
    $this->patchJson("/api/tours/$id", ['free_places' => 2])->assertOk()->assertJsonPath('data.full', false);
    $this->postJson('/api/tours', $input)->assertCreated();
    Tours::factory()->create(['price_per_person' => 7900]);

    $next = $this->getJson('/api/tours?max_price=0&difficulty=medium&max_days=2&per_page=1')
        ->assertOk()->assertJsonPath('meta.total', 2)->json('links.next');
    $this->getJson($next)->assertOk()->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 1)->assertJsonPath('meta.total', 2);
    $this->getJson('/api/tours?difficulty=extreme')->assertUnprocessable();
});

it('returns the same JSON for missing tours and participants', function () {
    foreach (['GET', 'PATCH', 'DELETE'] as $method) {
        foreach (['tours', 'participants'] as $resource) {
            $this->call($method, "/api/$resource/9999")->assertNotFound()
                ->assertExactJson(['message' => 'The requested resource was not found.']);
        }
    }
});

it('seeds the two business tables and enforces their database defaults', function () {
    $this->seed();
    $this->assertDatabaseCount('tours', 19);
    $this->assertDatabaseCount('participants', 40);
    $tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT IN ('migrations', 'sqlite_sequence') ORDER BY name");
    expect(array_column($tables, 'name'))->toBe(['participants', 'tours']);

    $id = DB::table('tours')->insertGetId([
        'destination' => 'Pilis', 'starts_on' => today(), 'difficulty' => 'easy', 'days' => 1, 'price_per_person' => 0,
    ]);
    DB::table('participants')->insert(['tour_id' => $id, 'name' => 'Kiss Anna', 'phone' => '123']);
    expect(Tours::findOrFail($id)->free_places)->toBe(0)
        ->and(Participant::where('tour_id', $id)->firstOrFail()->persons)->toBe(1);
    expect(fn () => DB::table('tours')->delete($id))->toThrow(\Illuminate\Database\QueryException::class);
});
