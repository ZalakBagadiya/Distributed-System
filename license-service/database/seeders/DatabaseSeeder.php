<?php

namespace Database\Seeders;

use App\Models\License;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $licenses = [
            ['user_id' => 1, 'course_name' => 'Laravel Fundamentals',   'progress' => 100, 'status' => 'completed',   'enrolled_at' => '2025-01-10', 'completed_at' => '2025-03-15'],
            ['user_id' => 1, 'course_name' => 'Docker Mastery',         'progress' => 60,  'status' => 'in_progress', 'enrolled_at' => '2025-04-01', 'completed_at' => null],
            ['user_id' => 2, 'course_name' => 'Laravel Fundamentals',   'progress' => 45,  'status' => 'in_progress', 'enrolled_at' => '2025-02-20', 'completed_at' => null],
            ['user_id' => 2, 'course_name' => 'Vue.js Essentials',      'progress' => 0,   'status' => 'not_started', 'enrolled_at' => '2025-05-01', 'completed_at' => null],
            ['user_id' => 3, 'course_name' => 'Docker Mastery',         'progress' => 100, 'status' => 'completed',   'enrolled_at' => '2025-01-05', 'completed_at' => '2025-02-28'],
            ['user_id' => 3, 'course_name' => 'Microservices Architecture', 'progress' => 30, 'status' => 'in_progress', 'enrolled_at' => '2025-03-10', 'completed_at' => null],
            ['user_id' => 4, 'course_name' => 'Vue.js Essentials',      'progress' => 80,  'status' => 'in_progress', 'enrolled_at' => '2025-02-01', 'completed_at' => null],
            ['user_id' => 4, 'course_name' => 'Laravel Fundamentals',   'progress' => 100, 'status' => 'completed',   'enrolled_at' => '2024-11-15', 'completed_at' => '2025-01-20'],
            ['user_id' => 5, 'course_name' => 'Microservices Architecture', 'progress' => 0, 'status' => 'not_started', 'enrolled_at' => '2025-06-01', 'completed_at' => null],
            ['user_id' => 5, 'course_name' => 'Docker Mastery',         'progress' => 15,  'status' => 'in_progress', 'enrolled_at' => '2025-05-10', 'completed_at' => null],
        ];

        foreach ($licenses as $license) {
            License::create($license);
        }
    }
}
