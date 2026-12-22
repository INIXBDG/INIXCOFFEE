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
        if (Schema::hasTable('pesertas') && !$this->indexExists('pesertas', 'idx_pesertas_email')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->index('email', 'idx_pesertas_email');
            });
        }

        if (Schema::hasTable('registrasis')) {
            if (!$this->indexExists('registrasis', 'idx_registrasis_id_peserta')) {
                Schema::table('registrasis', function (Blueprint $table) {
                    $table->index('id_peserta', 'idx_registrasis_id_peserta');
                });
            }
            if (!$this->indexExists('registrasis', 'idx_registrasis_rkm_peserta')) {
                Schema::table('registrasis', function (Blueprint $table) {
                    $table->index(['id_rkm', 'id_peserta'], 'idx_registrasis_rkm_peserta');
                });
            }
        }

        if (Schema::hasTable('nilaifeedbacks') && !$this->indexExists('nilaifeedbacks', 'idx_nilaifeedbacks_id_regist')) {
            Schema::table('nilaifeedbacks', function (Blueprint $table) {
                $table->index('id_regist', 'idx_nilaifeedbacks_id_regist');
            });
        }

        if (Schema::hasTable('souvenirpesertas') && !$this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_rkm_regist')) {
            Schema::table('souvenirpesertas', function (Blueprint $table) {
                $table->index(['id_rkm', 'id_regist'], 'idx_souvenirpesertas_rkm_regist');
            });
        }

        if (Schema::hasTable('r_k_m_s') && !$this->indexExists('r_k_m_s', 'idx_rkms_tanggal_awal')) {
            Schema::table('r_k_m_s', function (Blueprint $table) {
                $table->index('tanggal_awal', 'idx_rkms_tanggal_awal');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesertas') && $this->indexExists('pesertas', 'idx_pesertas_email')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->dropIndex('idx_pesertas_email');
            });
        }

        if (Schema::hasTable('registrasis')) {
            if ($this->indexExists('registrasis', 'idx_registrasis_id_peserta')) {
                Schema::table('registrasis', function (Blueprint $table) {
                    $table->dropIndex('idx_registrasis_id_peserta');
                });
            }
            if ($this->indexExists('registrasis', 'idx_registrasis_rkm_peserta')) {
                Schema::table('registrasis', function (Blueprint $table) {
                    $table->dropIndex('idx_registrasis_rkm_peserta');
                });
            }
        }

        if (Schema::hasTable('nilaifeedbacks') && $this->indexExists('nilaifeedbacks', 'idx_nilaifeedbacks_id_regist')) {
            Schema::table('nilaifeedbacks', function (Blueprint $table) {
                $table->dropIndex('idx_nilaifeedbacks_id_regist');
            });
        }

        if (Schema::hasTable('souvenirpesertas') && $this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_rkm_regist')) {
            Schema::table('souvenirpesertas', function (Blueprint $table) {
                $table->dropIndex('idx_souvenirpesertas_rkm_regist');
            });
        }

        if (Schema::hasTable('r_k_m_s') && $this->indexExists('r_k_m_s', 'idx_rkms_tanggal_awal')) {
            Schema::table('r_k_m_s', function (Blueprint $table) {
                $table->dropIndex('idx_rkms_tanggal_awal');
            });
        }
    }
};
