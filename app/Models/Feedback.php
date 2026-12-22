<?php

namespace App\Models;

use App\Support\CacheRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Feedback extends Model
{
    use HasFactory;

    protected $fillable = [
        'kategori_feedback',
        'pertanyaan',
        'key',
    ];

    /**
     * Ambil seluruh master pertanyaan feedback terkelompok berdasarkan kategori dalam 1 query + cache Redis.
     */
    public static function cachedGrouped(): Collection
    {
        return Cache::remember(CacheRegistry::FEEDBACK_MASTER_KEY, now()->addHours(12), function () {
            return static::select(['id', 'kategori_feedback', 'pertanyaan', 'key'])
                ->orderBy('id')
                ->get()
                ->groupBy('kategori_feedback');
        });
    }

    protected static function booted(): void
    {
        $clear = static fn () => Cache::forget(CacheRegistry::FEEDBACK_MASTER_KEY);

        static::saved($clear);
        static::deleted($clear);
    }
}
