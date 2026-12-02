<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // D-053: struktur organisasi, terpisah dari jenis keanggotaan.
        Schema::table('anggota', function (Blueprint $table) {
            $table->enum('kategori_anggota', ['anggota', 'manajemen', 'pengurus', 'pengawas'])
                ->default('anggota')
                ->after('jenis_anggota');
            $table->index('kategori_anggota');
        });
    }

    public function down(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->dropIndex(['kategori_anggota']);
            $table->dropColumn('kategori_anggota');
        });
    }
};
