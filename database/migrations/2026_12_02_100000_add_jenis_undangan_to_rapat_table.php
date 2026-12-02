<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // D-054: satu format undangan per rapat; bawaan kartu 16,5 x 10,5 cm.
        Schema::table('rapat', function (Blueprint $table) {
            $table->enum('jenis_undangan', ['biasa', 'formal'])
                ->default('biasa')
                ->after('catatan_undangan');
        });
    }

    public function down(): void
    {
        Schema::table('rapat', function (Blueprint $table) {
            $table->dropColumn('jenis_undangan');
        });
    }
};
