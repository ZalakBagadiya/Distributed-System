<?php

use App\Http\Controllers\LicenseController;
use Illuminate\Support\Facades\Route;

Route::get('/licenses', [LicenseController::class, 'index']);
