<?php

namespace App\Console\Commands;

use App\Models\UserProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BackfillUserProgress extends Command
{
    protected $signature = 'backfill:user-progress';
    protected $description = 'Backfill user_progress table from user and license services via HTTP';

    public function handle(): int
    {
        $userUrl = config('services.user.url');
        $licenseUrl = config('services.license.url');

        $this->info('Fetching users...');
        $page = 1;
        $users = collect();
        do {
            $response = Http::get("{$userUrl}/api/users", ['page' => $page, 'per_page' => 100]);
            $data = $response->json();
            $users = $users->merge($data['data'] ?? []);
            $page++;
        } while ($page <= ($data['last_page'] ?? 1));

        $this->info("Fetched {$users->count()} users.");

        $this->info('Fetching licenses...');
        $page = 1;
        $licenses = collect();
        do {
            $response = Http::get("{$licenseUrl}/api/licenses", ['page' => $page, 'per_page' => 100]);
            $data = $response->json();
            $licenses = $licenses->merge($data['data'] ?? []);
            $page++;
        } while ($page <= ($data['last_page'] ?? 1));

        $this->info("Fetched {$licenses->count()} licenses.");

        UserProgress::truncate();

        $usersById = $users->keyBy('id');
        $licensesGrouped = $licenses->groupBy('user_id');

        foreach ($usersById as $userId => $user) {
            $userLicenses = $licensesGrouped->get($userId, collect());

            if ($userLicenses->isEmpty()) {
                UserProgress::create([
                    'user_id' => $userId,
                    'user_name' => $user['name'],
                    'user_email' => $user['email'],
                    'license_id' => null,
                ]);
            } else {
                foreach ($userLicenses as $license) {
                    UserProgress::create([
                        'user_id' => $userId,
                        'user_name' => $user['name'],
                        'user_email' => $user['email'],
                        'license_id' => $license['id'],
                        'course_name' => $license['course_name'],
                        'progress' => $license['progress'],
                        'status' => $license['status'],
                        'enrolled_at' => $license['enrolled_at'],
                        'completed_at' => $license['completed_at'],
                    ]);
                }
            }
        }

        $this->info('Backfill complete. Rows: ' . UserProgress::count());

        $this->info('Re-indexing Elasticsearch...');
        Artisan::call('es:setup', ['--fresh' => true], $this->output);

        Cache::increment('progress_report:version');
        $this->info('Cache invalidated.');

        return self::SUCCESS;
    }
}
