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
        Schema::table('master_penduduks', function (Blueprint $table) {
            // Index nama_lengkap for faster search and sorting
            $table->index('nama_lengkap', 'idx_penduduk_nama');
        });

        Schema::table('master_kartukeluargas', function (Blueprint $table) {
            // Index dusun, rt, rw for faster search and filtering
            $table->index('dusun', 'idx_kk_dusun');
            $table->index(['rt', 'rw'], 'idx_kk_rt_rw');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_penduduks', function (Blueprint $table) {
            $table->dropIndex('idx_penduduk_nama');
        });

        Schema::table('master_kartukeluargas', function (Blueprint $table) {
            $table->dropIndex('idx_kk_dusun');
            $table->dropIndex('idx_kk_rt_rw');
        });
    }
};
