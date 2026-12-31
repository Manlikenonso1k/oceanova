<?php

use App\Http\Controllers\GateController;
use Illuminate\Support\Facades\Route;

// Card readers at the entrance. Each one has its own key.
Route::post('/gate/scan', [GateController::class, 'scan'])->middleware('throttle:120,1')->name('gate.scan');
