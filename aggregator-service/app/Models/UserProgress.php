<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProgress extends Model
{
    protected $table = 'user_progress';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'license_id',
        'course_name',
        'progress',
        'status',
        'enrolled_at',
        'completed_at',
    ];
}
