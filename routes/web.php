<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HealthController::class, 'index'])->name('status');
Route::get('/health', [HealthController::class, 'health'])->name('health');
