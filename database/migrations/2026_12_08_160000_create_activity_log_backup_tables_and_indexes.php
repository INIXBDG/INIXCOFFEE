<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        return !empty($rows);
    }

    public function up(): void
    {
        if (!Schema::hasTable('activity_log_backups')) {
            Schema::create('activity_log_backups', function (Blueprint $table) {
                $table->id();
                $table->string('period', 7);
                $table->string('log_type', 20);
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('row_count')->default(0);
                $table->unsignedBigInteger('deleted_count')->default(0);
                $table->unsignedBigInteger('max_activity_log_id')->nullable();
                $table->string('storage_driver', 30)->default('both');
                $table->string('spreadsheet_id', 255)->nullable();
                $table->string('sheet_name', 100)->nullable();
                $table->string('local_file_path', 500)->nullable();
                $table->timestamp('backed_up_at')->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();

                $table->unique(['period', 'log_type'], 'uq_activity_log_backups_period_type');
                $table->index('status', 'idx_activity_log_backups_status');
            });
        }

        if (!Schema::hasTable('activity_log_monthly_engagements')) {
            Schema::create('activity_log_monthly_engagements', function (Blueprint $table) {
                $table->id();
                $table->string('period', 7);
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('activity_count')->default(0);
                $table->timestamps();

                $table->unique(['period', 'user_id'], 'uq_activity_monthly_engagements_period_user');
                $table->index(['year', 'month'], 'idx_activity_monthly_engagements_year_month');
                $table->index('user_id', 'idx_activity_monthly_engagements_user_id');
            });
        }

        if (Schema::hasTable('activity_logs')) {
            if (!$this->indexExists('activity_logs', 'idx_activity_logs_created_at')) {
                Schema::table('activity_logs', function (Blueprint $table) {
                    $table->index('created_at', 'idx_activity_logs_created_at');
                });
            }

            if (!$this->indexExists('activity_logs', 'idx_activity_logs_is_up_checked_at')) {
                Schema::table('activity_logs', function (Blueprint $table) {
                    $table->index(['is_up', 'checked_at'], 'idx_activity_logs_is_up_checked_at');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('activity_logs')) {
            if ($this->indexExists('activity_logs', 'idx_activity_logs_is_up_checked_at')) {
                Schema::table('activity_logs', function (Blueprint $table) {
                    $table->dropIndex('idx_activity_logs_is_up_checked_at');
                });
            }

            if ($this->indexExists('activity_logs', 'idx_activity_logs_created_at')) {
                Schema::table('activity_logs', function (Blueprint $table) {
                    $table->dropIndex('idx_activity_logs_created_at');
                });
            }
        }

        Schema::dropIfExists('activity_log_monthly_engagements');
        Schema::dropIfExists('activity_log_backups');
    }
};
