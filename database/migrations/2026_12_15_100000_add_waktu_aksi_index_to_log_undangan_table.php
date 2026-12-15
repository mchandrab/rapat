<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat Undangan mengurutkan semua rapat berdasarkan waktu_aksi.
        Schema::table('log_undangan', function (Blueprint $table) {
            $table->index('waktu_aksi');
        });
    }

    public function down(): void
    {
        Schema::table('log_undangan', function (Blueprint $table) {
            $table->dropIndex(['waktu_aksi']);
        });
    }
};
