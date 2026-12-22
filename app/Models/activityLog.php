<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class activityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'url',
        'ip',
        'user_agent',
        'platform',
        'browser',
        'device',
        'method',
        'detail',
        'is_up',
        'response_time_ms',
        'checked_at'
    ];

    public function karyawan()
    {
        return $this->belongsTo(karyawan::class, 'user_id', 'id');
    }

    /**
     * Scope khusus log monitoring uptime server (tidak boleh dihapus saat pruning).
     */
    public function scopeUptime($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('is_up')
                ->orWhereNotNull('checked_at')
                ->orWhereRaw("status REGEXP '^[0-9]+$'");
        });
    }

    /**
     * Scope khusus log aktivitas user non-uptime (aman diarsipkan lalu dihapus).
     */
    public function scopeUserActivity($query)
    {
        return $query->whereNull('is_up')
            ->whereNull('checked_at')
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhereRaw("status NOT REGEXP '^[0-9]+$'");
            });
    }

    protected static function booted()
    {
        static::saved(function ($activityLog) {
            static::clearRelatedCache($activityLog);
        });

        static::deleted(function ($activityLog) {
            static::clearRelatedCache($activityLog);
        });
    }

    public static function clearUserCache(int|string|null $userId): void
    {
        if (!$userId) {
            return;
        }

        \Illuminate\Support\Facades\Cache::forget("activity_log_auth_{$userId}");
        \Illuminate\Support\Facades\Cache::forget("activity_log_visit_{$userId}");
        \Illuminate\Support\Facades\Cache::forget("activity_log_absen_{$userId}");
    }

    protected static function clearRelatedCache(self $activityLog): void
    {
        static::clearUserCache($activityLog->user_id);

        if (is_numeric($activityLog->status)) {
            $status = intval($activityLog->status);
            if ($status >= 100 && $status <= 199) {
                \Illuminate\Support\Facades\Cache::forget("uptime_log_informasional");
            } elseif ($status >= 200 && $status <= 299) {
                \Illuminate\Support\Facades\Cache::forget("uptime_log_success");
            } elseif ($status >= 300 && $status <= 399) {
                \Illuminate\Support\Facades\Cache::forget("uptime_log_redirect");
            } elseif ($status >= 400 && $status <= 499) {
                \Illuminate\Support\Facades\Cache::forget("uptime_log_client_error");
            } elseif ($status >= 500 && $status <= 599) {
                \Illuminate\Support\Facades\Cache::forget("uptime_log_server_error");
            }
        }
    }
}
