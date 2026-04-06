<?php

namespace App\Services;

use App\Models\UserProgress;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class EventHandlerService
{
    public function __construct(private ElasticsearchService $es) {}

    public function handle(string $eventType, array $data): void
    {
        match ($eventType) {
            'UserCreated' => $this->handleUserCreated($data),
            'UserUpdated' => $this->handleUserUpdated($data),
            'UserDeleted' => $this->handleUserDeleted($data),
            'LicenseCreated' => $this->handleLicenseCreated($data),
            'LicenseUpdated' => $this->handleLicenseUpdated($data),
            'LicenseDeleted' => $this->handleLicenseDeleted($data),
            'LicenseProgressChanged', 'LicenseStatusChanged' => null,
            default => null,
        };
    }

    private function invalidateCache(): void
    {
        Cache::increment('progress_report:version');
    }

    private function handleUserCreated(array $data): void
    {
        UserProgress::updateOrCreate(
            ['user_id' => $data['id'], 'license_id' => null],
            ['user_name' => $data['name'], 'user_email' => $data['email']]
        );
        // No ES indexing — placeholder row has no license_id
    }

    private function handleUserUpdated(array $data): void
    {
        UserProgress::where('user_id', $data['id'])
            ->update([
                'user_name' => $data['name'],
                'user_email' => $data['email'],
            ]);

        try {
            $this->es->updateByQuery('user_id', $data['id'], [
                'user_name' => $data['name'],
                'user_email' => $data['email'],
            ]);
        } catch (\Throwable $e) {
            // ES update failed — will be consistent on next backfill
        }

        $this->invalidateCache();
    }

    private function handleUserDeleted(array $data): void
    {
        UserProgress::where('user_id', $data['id'])->delete();

        try {
            $this->es->deleteByQuery('user_id', $data['id']);
        } catch (\Throwable $e) {
        }

        $this->invalidateCache();
    }

    private function handleLicenseCreated(array $data): void
    {
        $existingRow = UserProgress::where('user_id', $data['user_id'])->first();
        $userName = $existingRow->user_name ?? null;
        $userEmail = $existingRow->user_email ?? null;

        if (!$userName || $userName === 'Unknown') {
            $userUrl = config('services.user.url');
            $response = Http::get("{$userUrl}/api/users/{$data['user_id']}");
            if ($response->ok()) {
                $user = $response->json();
                $userName = $user['name'] ?? 'Unknown';
                $userEmail = $user['email'] ?? 'Unknown';

                UserProgress::where('user_id', $data['user_id'])
                    ->where('user_name', 'Unknown')
                    ->update(['user_name' => $userName, 'user_email' => $userEmail]);
            }
        }

        $record = UserProgress::create([
            'user_id' => $data['user_id'],
            'user_name' => $userName ?? 'Unknown',
            'user_email' => $userEmail ?? 'Unknown',
            'license_id' => $data['id'],
            'course_name' => $data['course_name'],
            'progress' => $data['progress'] ?? 0,
            'status' => $data['status'] ?? 'not_started',
            'enrolled_at' => $data['enrolled_at'] ?? null,
            'completed_at' => $data['completed_at'] ?? null,
        ]);

        try {
            $this->es->indexDocument($record);
        } catch (\Throwable $e) {
        }

        $this->invalidateCache();
    }

    private function handleLicenseUpdated(array $data): void
    {
        UserProgress::where('license_id', $data['id'])
            ->update([
                'course_name' => $data['course_name'],
                'progress' => $data['progress'],
                'status' => $data['status'],
                'enrolled_at' => $data['enrolled_at'] ?? null,
                'completed_at' => $data['completed_at'] ?? null,
            ]);

        try {
            $record = UserProgress::where('license_id', $data['id'])->first();
            if ($record) {
                $this->es->indexDocument($record);
            }
        } catch (\Throwable $e) {
        }

        $this->invalidateCache();
    }

    private function handleLicenseDeleted(array $data): void
    {
        UserProgress::where('license_id', $data['id'])->delete();

        try {
            $this->es->deleteByQuery('license_id', $data['id']);
        } catch (\Throwable $e) {
        }

        $remaining = UserProgress::where('user_id', $data['user_id'])->count();
        if ($remaining === 0) {
            UserProgress::create([
                'user_id' => $data['user_id'],
                'user_name' => 'Unknown',
                'user_email' => 'Unknown',
                'license_id' => null,
            ]);
        }

        $this->invalidateCache();
    }
}
