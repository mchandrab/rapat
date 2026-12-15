<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Presensi & Bukti mengurutkan presensi rapat terbaru berdasarkan datang_at.
        Schema::table('presensi', function (Blueprint $table) {
            $table->index('datang_at');
        });
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dropIndex(['datang_at']);
        });
    }
};
