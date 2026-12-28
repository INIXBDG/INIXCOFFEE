<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql') {
            return false;
        }

        $result = DB::select(
            'SELECT COUNT(1) AS cnt FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [$table, $indexName]
        );

        return ((int) ($result[0]->cnt ?? 0)) > 0;
    }

    private function hasForeignKey(string $table, string $constraintName): bool
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql') {
            return false;
        }

        $result = DB::select(
            'SELECT COUNT(1) AS cnt FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = ? AND constraint_type = "FOREIGN KEY"',
            [$table, $constraintName]
        );

        return ((int) ($result[0]->cnt ?? 0)) > 0;
    }

    public function up(): void
    {
        if (Schema::hasTable('penilaian_exams')) {
            Schema::table('penilaian_exams', function (Blueprint $table) {
                if (!Schema::hasColumn('penilaian_exams', 'id_exam')) {
                    $table->unsignedBigInteger('id_exam')->nullable()->after('id_rkm');
                }
                if (!Schema::hasColumn('penilaian_exams', 'id_registexam')) {
                    $table->unsignedBigInteger('id_registexam')->nullable()->after('id_exam');
                }
                if (!Schema::hasColumn('penilaian_exams', 'komentar')) {
                    $table->text('komentar')->nullable()->after('nilai_emote');
                }
            });

            Schema::table('penilaian_exams', function (Blueprint $table) {
                if (!$this->hasIndex('penilaian_exams', 'penilaian_exams_id_exam_idx')) {
                    $table->index('id_exam', 'penilaian_exams_id_exam_idx');
                }
                if (!$this->hasIndex('penilaian_exams', 'penilaian_exams_id_registexam_unique')) {
                    $table->unique('id_registexam', 'penilaian_exams_id_registexam_unique');
                }
                if (!$this->hasIndex('penilaian_exams', 'penilaian_exams_id_rkm_created_at_idx')) {
                    $table->index(['id_rkm', 'created_at'], 'penilaian_exams_id_rkm_created_at_idx');
                }
                if (Schema::hasTable('eksams') && !$this->hasForeignKey('penilaian_exams', 'penilaian_exams_id_exam_fk')) {
                    $table->foreign('id_exam', 'penilaian_exams_id_exam_fk')
                        ->references('id')
                        ->on('eksams')
                        ->onDelete('set null');
                }
                if (Schema::hasTable('registexams') && !$this->hasForeignKey('penilaian_exams', 'penilaian_exams_id_registexam_fk')) {
                    $table->foreign('id_registexam', 'penilaian_exams_id_registexam_fk')
                        ->references('id')
                        ->on('registexams')
                        ->onDelete('set null');
                }
            });
        }

        if (Schema::hasTable('eksams')) {
            Schema::table('eksams', function (Blueprint $table) {
                if (Schema::hasColumn('eksams', 'id_rkm') && !$this->hasIndex('eksams', 'eksams_id_rkm_idx')) {
                    $table->index('id_rkm', 'eksams_id_rkm_idx');
                }
                if (
                    Schema::hasColumn('eksams', 'tanggal_mulai')
                    && Schema::hasColumn('eksams', 'tanggal_selesai')
                    && !$this->hasIndex('eksams', 'eksams_tanggal_pelaksanaan_idx')
                ) {
                    $table->index(['tanggal_mulai', 'tanggal_selesai'], 'eksams_tanggal_pelaksanaan_idx');
                }
            });
        }

        if (Schema::hasTable('registexams')) {
            Schema::table('registexams', function (Blueprint $table) {
                if (
                    Schema::hasColumn('registexams', 'id_exam')
                    && Schema::hasColumn('registexams', 'id_peserta')
                    && !$this->hasIndex('registexams', 'registexams_id_exam_peserta_idx')
                ) {
                    $table->index(['id_exam', 'id_peserta'], 'registexams_id_exam_peserta_idx');
                }
                if (Schema::hasColumn('registexams', 'email') && !$this->hasIndex('registexams', 'registexams_email_idx')) {
                    $table->index('email', 'registexams_email_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('registexams')) {
            Schema::table('registexams', function (Blueprint $table) {
                if ($this->hasIndex('registexams', 'registexams_id_exam_peserta_idx')) {
                    $table->dropIndex('registexams_id_exam_peserta_idx');
                }
                if ($this->hasIndex('registexams', 'registexams_email_idx')) {
                    $table->dropIndex('registexams_email_idx');
                }
            });
        }

        if (Schema::hasTable('eksams')) {
            Schema::table('eksams', function (Blueprint $table) {
                if ($this->hasIndex('eksams', 'eksams_id_rkm_idx')) {
                    $table->dropIndex('eksams_id_rkm_idx');
                }
                if ($this->hasIndex('eksams', 'eksams_tanggal_pelaksanaan_idx')) {
                    $table->dropIndex('eksams_tanggal_pelaksanaan_idx');
                }
            });
        }

        if (Schema::hasTable('penilaian_exams')) {
            Schema::table('penilaian_exams', function (Blueprint $table) {
                if ($this->hasForeignKey('penilaian_exams', 'penilaian_exams_id_registexam_fk')) {
                    $table->dropForeign('penilaian_exams_id_registexam_fk');
                }
                if ($this->hasForeignKey('penilaian_exams', 'penilaian_exams_id_exam_fk')) {
                    $table->dropForeign('penilaian_exams_id_exam_fk');
                }
                if ($this->hasIndex('penilaian_exams', 'penilaian_exams_id_rkm_created_at_idx')) {
                    $table->dropIndex('penilaian_exams_id_rkm_created_at_idx');
                }
                if ($this->hasIndex('penilaian_exams', 'penilaian_exams_id_registexam_unique')) {
                    $table->dropUnique('penilaian_exams_id_registexam_unique');
                }
                if ($this->hasIndex('penilaian_exams', 'penilaian_exams_id_exam_idx')) {
                    $table->dropIndex('penilaian_exams_id_exam_idx');
                }

                $columnsToDrop = array_values(array_filter(
                    ['komentar', 'id_registexam', 'id_exam'],
                    fn (string $column) => Schema::hasColumn('penilaian_exams', $column)
                ));
                if (!empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }
    }
};
