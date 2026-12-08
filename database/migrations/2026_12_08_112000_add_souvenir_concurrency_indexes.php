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
        if (Schema::hasTable('souvenirs') && !$this->indexExists('souvenirs', 'idx_souvenirs_nama_deleted')) {
            Schema::table('souvenirs', function (Blueprint $table) {
                $table->index(['nama_souvenir', 'deleted_at'], 'idx_souvenirs_nama_deleted');
            });
        }

        if (Schema::hasTable('souvenirpesertas')) {
            if (!$this->indexExists('souvenirpesertas', 'uq_souvenirpesertas_rkm_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->unique(['id_rkm', 'id_regist'], 'uq_souvenirpesertas_rkm_regist');
                });
            }

            if ($this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_rkm_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->dropIndex('idx_souvenirpesertas_rkm_regist');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('souvenirpesertas')) {
            if (!$this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_rkm_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->index(['id_rkm', 'id_regist'], 'idx_souvenirpesertas_rkm_regist');
                });
            }

            if ($this->indexExists('souvenirpesertas', 'uq_souvenirpesertas_rkm_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->dropUnique('uq_souvenirpesertas_rkm_regist');
                });
            }
        }

        if (Schema::hasTable('souvenirs') && $this->indexExists('souvenirs', 'idx_souvenirs_nama_deleted')) {
            Schema::table('souvenirs', function (Blueprint $table) {
                $table->dropIndex('idx_souvenirs_nama_deleted');
            });
        }
    }
};
