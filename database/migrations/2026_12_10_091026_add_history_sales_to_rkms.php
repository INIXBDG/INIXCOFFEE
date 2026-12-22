<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('r_k_m_s')) {
            Schema::table('r_k_m_s', function (Blueprint $table) {
               if (!Schema::hasColumn('r_k_m_s', 'history_sales')) {
                   $table->text('history_sales')->nullable()->after('pdf_peserta');
               }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('r_k_m_s', function (Blueprint $table) {
            $table->dropColumn('history_sales');
        });
    }
};
