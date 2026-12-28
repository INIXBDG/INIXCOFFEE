<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('karyawans')) {
            return;
        }

        Schema::table('karyawans', function (Blueprint $table) {
            if (!Schema::hasColumn('karyawans', 'telegram_id')) {
                $column = $table->string('telegram_id', 64)->nullable()->unique();
                if (Schema::hasColumn('karyawans', 'whatsapp')) {
                    $column->after('whatsapp');
                }
            }

            if (!Schema::hasColumn('karyawans', 'telegram_pic_name')) {
                $column = $table->string('telegram_pic_name', 100)->nullable();
                if (Schema::hasColumn('karyawans', 'telegram_id')) {
                    $column->after('telegram_id');
                }
            }
        });

        // Seed mapping ID Telegram & nama kanonis PIC yang sebelumnya di-hardcode di TelegramController
        $legacyReceivers = [
            ['kode' => 'JS', 'nama' => 'Julietta Siti Refqa Herliansyah', 'telegram_id' => '6284939842', 'pic_name' => 'Juli'],
            ['kode' => 'MA', 'nama' => 'Muhamad Ardhan H', 'telegram_id' => '2021670238', 'pic_name' => 'Ardhan'],
            ['kode' => 'FA', 'nama' => 'Ferdi Ardiansyah', 'telegram_id' => '1564401546', 'pic_name' => 'Ferdi'],
            ['kode' => 'EH', 'nama' => 'Eggi Herlambang', 'telegram_id' => '1050252661', 'pic_name' => 'Eggi'],
            ['kode' => 'SR', 'nama' => 'Sergio Moses Riyanto', 'telegram_id' => '5004624382', 'pic_name' => 'Sergio'],
            ['kode' => 'JV', 'nama' => 'JONATHAN VALENTINO ADITYA', 'telegram_id' => '6619591483', 'pic_name' => 'Valen'],
            ['kode' => 'SS', 'nama' => 'Stepanus Berkat Sinaga', 'telegram_id' => '8433454495', 'pic_name' => 'Stefan'],
            ['kode' => 'VR', 'nama' => 'Vicky Ryandy Saputra Isa', 'telegram_id' => '5831857683', 'pic_name' => 'Vicky'],
            ['kode' => 'M2', 'nama' => 'Yendra Kana Kaha', 'telegram_id' => '8261377656', 'pic_name' => 'Yendra'],
            ['kode' => 'M1', 'nama' => 'Ravael Asarya Rompas', 'telegram_id' => '8019408343', 'pic_name' => 'Ravael'],
            ['kode' => 'DO', 'nama' => 'Donna Zahrah H', 'telegram_id' => null, 'pic_name' => 'Donna'],
            ['kode' => 'AM', 'nama' => 'Aryani Meitasari', 'telegram_id' => null, 'pic_name' => 'Aryani'],
            ['kode' => 'M3', 'nama' => 'Mariorie Queency Melanesia Moay', 'telegram_id' => null, 'pic_name' => 'Queency'],
            ['kode' => 'M4', 'nama' => 'Aimee Clarissa Adyanugraha Salim', 'telegram_id' => null, 'pic_name' => 'Aimee'],
            ['kode' => 'NF', 'nama' => 'Naufal Hatta', 'telegram_id' => null, 'pic_name' => 'Naufal'],
        ];

        foreach ($legacyReceivers as $seed) {
            $karyawan = DB::table('karyawans')
                ->where('kode_karyawan', $seed['kode'])
                ->orWhereRaw('LOWER(TRIM(nama_lengkap)) = ?', [strtolower($seed['nama'])])
                ->first();

            if (!$karyawan) {
                continue;
            }

            $updates = [];

            if (empty($karyawan->telegram_pic_name) && !empty($seed['pic_name'])) {
                $updates['telegram_pic_name'] = $seed['pic_name'];
            }

            if (empty($karyawan->telegram_id) && !empty($seed['telegram_id'])) {
                $alreadyUsed = DB::table('karyawans')
                    ->where('telegram_id', $seed['telegram_id'])
                    ->where('id', '!=', $karyawan->id)
                    ->exists();

                if (!$alreadyUsed) {
                    $updates['telegram_id'] = $seed['telegram_id'];
                }
            }

            if (!empty($updates)) {
                DB::table('karyawans')->where('id', $karyawan->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('karyawans')) {
            return;
        }

        Schema::table('karyawans', function (Blueprint $table) {
            if (Schema::hasColumn('karyawans', 'telegram_pic_name')) {
                $table->dropColumn('telegram_pic_name');
            }

            if (Schema::hasColumn('karyawans', 'telegram_id')) {
                $table->dropUnique(['telegram_id']);
                $table->dropColumn('telegram_id');
            }
        });
    }
};
