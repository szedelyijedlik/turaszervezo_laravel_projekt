<?php

use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\ToursController;
use Illuminate\Support\Facades\Route;

Route::apiResource('tours', ToursController::class);
Route::get('tours/{tour}/revenue', [ToursController::class, 'calculate_revenue']);
Route::get('tours/{tour}/participants', [ToursController::class, 'participants']);

Route::apiResource('participants', ParticipantController::class);
