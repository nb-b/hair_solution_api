<?php

use App\Http\Controllers\RecomendationsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get("/recomendations/{question}", [RecomendationsController::class, 'recomendations']);