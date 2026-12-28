<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opname_logs', function (Blueprint $table) {
            $table->string('no_nota', 40)->nullable()->index()->after('bukti');
        });
    }

    public function down(): void
    {
        Schema::table('stock_opname_logs', function (Blueprint $table) {
            $table->dropIndex(['no_nota']);
            $table->dropColumn('no_nota');
        });
    }
};