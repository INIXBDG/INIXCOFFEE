<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('analysis_finance_initiatives', 'tujuan')) {
            Schema::table('analysis_finance_initiatives', function (Blueprint $table) {
                $table->text('tujuan')->nullable()->after('keterangan');
            });

            DB::table('analysis_finance_initiatives')
                ->whereNotNull('keterangan')
                ->update(['tujuan' => DB::raw('keterangan')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('analysis_finance_initiatives', 'tujuan')) {
            Schema::table('analysis_finance_initiatives', function (Blueprint $table) {
                $table->dropColumn('tujuan');
            });
        }
    }
};