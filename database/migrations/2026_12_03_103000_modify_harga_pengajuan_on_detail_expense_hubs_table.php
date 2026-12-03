<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('detail_expense_hubs') && Schema::hasColumn('detail_expense_hubs', 'harga_pengajuan')) {
            Schema::table('detail_expense_hubs', function (Blueprint $table) {
                $table->decimal('harga_pengajuan', 15, 2)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('detail_expense_hubs') && Schema::hasColumn('detail_expense_hubs', 'harga_pengajuan')) {
            $maxVal = DB::table('detail_expense_hubs')->max('harga_pengajuan');
            if ($maxVal === null || (float) $maxVal <= 999999.99) {
                Schema::table('detail_expense_hubs', function (Blueprint $table) {
                    $table->decimal('harga_pengajuan', 8, 2)->change();
                });
            }
        }
    }
};
