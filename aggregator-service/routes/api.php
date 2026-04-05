<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProgressReportController;
use Illuminate\Support\Facades\Route;

Route::get('/reports/progress', [ProgressReportController::class, 'index']);
Route::get('/health', [HealthController::class, 'index']);
