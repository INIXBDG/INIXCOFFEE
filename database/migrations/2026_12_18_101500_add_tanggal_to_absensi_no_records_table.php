<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('absensi_no_records') && !Schema::hasColumn('absensi_no_records', 'tanggal')) {
            Schema::table('absensi_no_records', function (Blueprint $table) {
                $table->date('tanggal')->nullable()->after('id_absen');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('absensi_no_records') && Schema::hasColumn('absensi_no_records', 'tanggal')) {
            if (DB::table('absensi_no_records')->whereNotNull('tanggal')->exists()) {
                throw new RuntimeException('Cannot remove absensi_no_records.tanggal while claim dates are stored.');
            }

            Schema::table('absensi_no_records', function (Blueprint $table) {
                $table->dropColumn('tanggal');
            });
        }
    }
};
