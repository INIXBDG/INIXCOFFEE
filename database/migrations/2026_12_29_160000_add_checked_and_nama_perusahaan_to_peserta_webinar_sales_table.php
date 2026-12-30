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
        Schema::table('peserta_webinar_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('peserta_webinar_sales', 'nama_perusahaan')) {
                $table->string('nama_perusahaan')->nullable()->after('id_perusahaan');
            }
            if (!Schema::hasColumn('peserta_webinar_sales', 'checked')) {
                $table->boolean('checked')->default(true)->after('paket');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peserta_webinar_sales', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('peserta_webinar_sales', 'nama_perusahaan')) {
                $columns[] = 'nama_perusahaan';
            }
            if (Schema::hasColumn('peserta_webinar_sales', 'checked')) {
                $columns[] = 'checked';
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
