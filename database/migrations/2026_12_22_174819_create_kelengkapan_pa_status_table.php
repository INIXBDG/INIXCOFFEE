<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelengkapan_pa_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_peluang')->unique();
            $table->string('status', 20);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelengkapan_pa_status');
    }
};
