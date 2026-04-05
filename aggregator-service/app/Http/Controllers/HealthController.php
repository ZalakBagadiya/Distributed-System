<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class HealthController extends Controller
{
    public function index()
    {
        $userServiceUrl = config('services.user.url');
        $licenseServiceUrl = config('services.license.url');

        $userStatus = 'down';
        $licenseStatus = 'down';

        try {
            $userResponse = Http::timeout(3)->get($userServiceUrl . '/api/users', ['per_page' => 1]);
            $userStatus = $userResponse->successful() ? 'up' : 'down';
        } catch (\Exception $e) {
            // remains 'down'
        }

        try {
            $licenseResponse = Http::timeout(3)->get($licenseServiceUrl . '/api/licenses', ['per_page' => 1]);
            $licenseStatus = $licenseResponse->successful() ? 'up' : 'down';
        } catch (\Exception $e) {
            // remains 'down'
        }

        $allUp = $userStatus === 'up' && $licenseStatus === 'up';

        return response()->json([
            'status' => $allUp ? 'ok' : 'degraded',
            'services' => [
                'user_service' => $userStatus,
                'license_service' => $licenseStatus,
            ],
        ], $allUp ? 200 : 503);
    }
}
