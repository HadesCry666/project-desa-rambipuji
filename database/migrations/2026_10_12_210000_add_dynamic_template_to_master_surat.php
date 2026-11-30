<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('master_surat', function (Blueprint $table) {
            if (!Schema::hasColumn('master_surat', 'judul_surat')) {
                $table->string('judul_surat', 150)->nullable()->after('nama_surat');
            }
            if (!Schema::hasColumn('master_surat', 'kalimat_pembuka')) {
                $table->text('kalimat_pembuka')->nullable()->after('judul_surat');
            }
            if (!Schema::hasColumn('master_surat', 'isi_surat')) {
                $table->text('isi_surat')->nullable()->after('kalimat_pembuka');
            }
            if (!Schema::hasColumn('master_surat', 'kalimat_penutup')) {
                $table->text('kalimat_penutup')->nullable()->after('isi_surat');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('master_surat', function (Blueprint $table) {
            $table->dropColumn([
                'judul_surat',
                'kalimat_pembuka',
                'isi_surat',
                'kalimat_penutup',
            ]);
        });
    }
};
