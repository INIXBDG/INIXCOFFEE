<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLogBackup extends Model
{
    use HasFactory;

    public const TYPE_ACTIVITY = 'activity';
    public const TYPE_UPTIME = 'uptime';

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $table = 'activity_log_backups';

    protected $fillable = [
        'period',
        'log_type',
        'status',
        'row_count',
        'deleted_count',
        'max_activity_log_id',
        'storage_driver',
        'spreadsheet_id',
        'sheet_name',
        'local_file_path',
        'backed_up_at',
        'deleted_at',
        'error_message',
    ];

    protected $casts = [
        'row_count' => 'integer',
        'deleted_count' => 'integer',
        'max_activity_log_id' => 'integer',
        'backed_up_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}
