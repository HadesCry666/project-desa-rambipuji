<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counter table untuk alokasi nomor surat yang concurrency-safe,
     * plus unique index sebagai pertahanan terakhir anti-duplikat.
     * Backward-compatible: tidak mengubah kolom/tipe existing.
     */
    public function up(): void
    {
        if (!Schema::hasTable('surat_counters')) {
            Schema::create('surat_counters', function (Blueprint $table) {
                $table->id();
                $table->string('counter_key', 50)->unique();
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('master_pengajuan')) {
            Schema::table('master_pengajuan', function (Blueprint $table) {
                if (Schema::hasColumn('master_pengajuan', 'no_registrasi')
                    && !Schema::hasIndex('master_pengajuan', 'master_pengajuan_no_registrasi_unique')) {
                    $table->unique('no_registrasi', 'master_pengajuan_no_registrasi_unique');
                }
                if (Schema::hasColumn('master_pengajuan', 'nomor_surat_keluar')
                    && !Schema::hasIndex('master_pengajuan', 'master_pengajuan_nomor_surat_keluar_unique')) {
                    $table->unique('nomor_surat_keluar', 'master_pengajuan_nomor_surat_keluar_unique');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('master_pengajuan')) {
            Schema::table('master_pengajuan', function (Blueprint $table) {
                try {
                    $table->dropUnique('master_pengajuan_no_registrasi_unique');
                } catch (\Throwable $e) {
                }
                try {
                    $table->dropUnique('master_pengajuan_nomor_surat_keluar_unique');
                } catch (\Throwable $e) {
                }
            });
        }

        Schema::dropIfExists('surat_counters');
    }
};
