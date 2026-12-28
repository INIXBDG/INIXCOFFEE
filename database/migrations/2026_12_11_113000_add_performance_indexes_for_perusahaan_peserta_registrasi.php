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
        if (Schema::hasTable('pesertas') && !$this->indexExists('pesertas', 'idx_pesertas_perusahaan_key')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->index('perusahaan_key', 'idx_pesertas_perusahaan_key');
            });
        }

        if (Schema::hasTable('r_k_m_s') && !$this->indexExists('r_k_m_s', 'idx_rkms_perusahaan_deleted')) {
            Schema::table('r_k_m_s', function (Blueprint $table) {
                $table->index(['perusahaan_key', 'deleted_at'], 'idx_rkms_perusahaan_deleted');
            });
        }

        if (Schema::hasTable('peluangs') && !$this->indexExists('peluangs', 'idx_peluangs_id_contact')) {
            Schema::table('peluangs', function (Blueprint $table) {
                $table->index('id_contact', 'idx_peluangs_id_contact');
            });
        }

        if (Schema::hasTable('souvenirpesertas')) {
            if (!$this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_regist_souvenir')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->index(['id_regist', 'id_souvenir'], 'idx_souvenirpesertas_regist_souvenir');
                });
            }

            if (!$this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_souvenir_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->index(['id_souvenir', 'id_regist'], 'idx_souvenirpesertas_souvenir_regist');
                });
            }
        }

        if (Schema::hasTable('registrasis') && !$this->indexExists('registrasis', 'idx_registrasis_id_materi')) {
            Schema::table('registrasis', function (Blueprint $table) {
                $table->index('id_materi', 'idx_registrasis_id_materi');
            });
        }

        if (Schema::hasTable('perusahaans') && !$this->indexExists('perusahaans', 'idx_perusahaans_nama')) {
            Schema::table('perusahaans', function (Blueprint $table) {
                $table->index('nama_perusahaan', 'idx_perusahaans_nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('perusahaans') && $this->indexExists('perusahaans', 'idx_perusahaans_nama')) {
            Schema::table('perusahaans', function (Blueprint $table) {
                $table->dropIndex('idx_perusahaans_nama');
            });
        }

        if (Schema::hasTable('registrasis') && $this->indexExists('registrasis', 'idx_registrasis_id_materi')) {
            Schema::table('registrasis', function (Blueprint $table) {
                $table->dropIndex('idx_registrasis_id_materi');
            });
        }

        if (Schema::hasTable('souvenirpesertas')) {
            if ($this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_souvenir_regist')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->dropIndex('idx_souvenirpesertas_souvenir_regist');
                });
            }

            if ($this->indexExists('souvenirpesertas', 'idx_souvenirpesertas_regist_souvenir')) {
                Schema::table('souvenirpesertas', function (Blueprint $table) {
                    $table->dropIndex('idx_souvenirpesertas_regist_souvenir');
                });
            }
        }

        if (Schema::hasTable('peluangs') && $this->indexExists('peluangs', 'idx_peluangs_id_contact')) {
            Schema::table('peluangs', function (Blueprint $table) {
                $table->dropIndex('idx_peluangs_id_contact');
            });
        }

        if (Schema::hasTable('r_k_m_s') && $this->indexExists('r_k_m_s', 'idx_rkms_perusahaan_deleted')) {
            Schema::table('r_k_m_s', function (Blueprint $table) {
                $table->dropIndex('idx_rkms_perusahaan_deleted');
            });
        }

        if (Schema::hasTable('pesertas') && $this->indexExists('pesertas', 'idx_pesertas_perusahaan_key')) {
            Schema::table('pesertas', function (Blueprint $table) {
                $table->dropIndex('idx_pesertas_perusahaan_key');
            });
        }
    }
};
