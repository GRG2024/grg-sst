<?php

use App\Http\Controllers\EventController;
use App\Http\Middleware\ResolveSite;
use Illuminate\Support\Facades\Route;

Route::post('/events', [EventController::class, 'store'])->middleware(ResolveSite::class);
