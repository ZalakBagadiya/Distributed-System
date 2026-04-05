<?php

namespace App\Models;

use App\Observers\LicenseObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(LicenseObserver::class)]
class License extends Model
{
    protected $fillable = [
        'user_id',
        'course_name',
        'progress',
        'status',
        'enrolled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'date',
            'completed_at' => 'date',
        ];
    }
}
