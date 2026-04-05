<?php

use App\Http\Controllers\LicenseController;
use Illuminate\Support\Facades\Route;

Route::apiResource('licenses', LicenseController::class);
