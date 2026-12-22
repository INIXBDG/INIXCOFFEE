<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLogMonthlyEngagement extends Model
{
    use HasFactory;

    protected $table = 'activity_log_monthly_engagements';

    protected $fillable = [
        'period',
        'year',
        'month',
        'user_id',
        'activity_count',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'user_id' => 'integer',
        'activity_count' => 'integer',
    ];
}
