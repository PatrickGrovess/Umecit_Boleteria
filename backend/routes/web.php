<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:8,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
// Logout is intentionally idempotent: an expired client session can still be cleared.
Route::post('/logout', [AuthController::class, 'logout']);
