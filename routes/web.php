<?php

use Illuminate\Support\Facades\Route;

// ADMIN
use App\Http\Controllers\Admin\AkunKadusController;
use App\Http\Controllers\Admin\AkunRtController;
use App\Http\Controllers\Admin\AkunRwController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GeneratePDFController;
use App\Http\Controllers\Admin\KartuKeluargaController;
use App\Http\Controllers\Admin\LandingpageController;
use App\Http\Controllers\Admin\PendudukController;
use App\Http\Controllers\Admin\PengaduanController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\Admin\SuratDitolakController;
use App\Http\Controllers\Admin\SuratMasukController;
use App\Http\Controllers\Admin\SuratSelesaiController;
use App\Http\Controllers\Admin\TambahPengajuanController;
// SEKDES, KADES, KADUS
use App\Http\Controllers\SekretarisDesa\SekdesDashboardController;
use App\Http\Controllers\SekretarisDesa\SekdesKartuKeluargaController;
use App\Http\Controllers\SekretarisDesa\SekdesPendudukController;
use App\Http\Controllers\SekretarisDesa\SekdesSuratMasukController;
use App\Http\Controllers\SekretarisDesa\SekdesSuratSelesaiController;
use App\Http\Controllers\SekretarisDesa\SekdesSuratDitolakController;
use App\Http\Controllers\SekretarisDesa\SekdesPengaduanController;

use App\Http\Controllers\KepalaDesa\KadesDashboardController;
use App\Http\Controllers\KepalaDesa\KadesKartuKeluargaController;
use App\Http\Controllers\KepalaDesa\KadesPendudukController;
use App\Http\Controllers\KepalaDesa\KadesSuratMasukController;
use App\Http\Controllers\KepalaDesa\KadesSuratSelesaiController;
use App\Http\Controllers\KepalaDesa\KadesPengaduanController;

use App\Http\Controllers\KepalaDusun\KadusDashboardController;
use App\Http\Controllers\KepalaDusun\KadusSuratMasukController;
use App\Http\Controllers\KepalaDusun\KadusTambahPengajuanController;

// USER
use App\Http\Controllers\LoginController;

// DASHBOARD & PORTAL
Route::get('/', function () {
    return view('portal');
})->name('portal');

Route::get('/digital-village', [LandingpageController::class, 'tampil'])->name('website');

Route::get('/check-nama-nik', function () {
    return view('cekk');
})->middleware('auth');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->name('login.proses')->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');


// ADMIN
Route::middleware(['auth', 'role:1'])->prefix('admin')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // KARTU KELUARGA
    Route::get('master_kartukeluarga', [KartuKeluargaController::class, 'index'])->name('kartukeluarga.view');
    Route::get('master_kartukeluarga/template', [KartuKeluargaController::class, 'templateKk'])->name('kartukeluarga.template');
    Route::get('master_kartukeluarga/{no_kk}', [KartuKeluargaController::class, 'show'])->where('no_kk', '[0-9]+')->name('kartukeluarga.show');
    Route::get('master_kartukeluarga/{no_kk}/detail', [KartuKeluargaController::class, 'show'])->where('no_kk', '[0-9]+');
    Route::post('master_kartukeluarga/masuk', [KartuKeluargaController::class, 'masuk'])->name('kartukeluarga.masuk');
    Route::post('master_kartukeluarga/import-kk', [KartuKeluargaController::class, 'importKk'])->name('kartukeluarga.import_kk');
    Route::put('master_kartukeluarga/{no_kk}', [KartuKeluargaController::class, 'update'])->where('no_kk', '[0-9]+')->name('kartukeluarga.update');
    Route::delete('master_kartukeluarga/{no_kk}', [KartuKeluargaController::class, 'delete'])->where('no_kk', '[0-9]+')->name('kartukeluarga.delete');
    Route::post('master_kartukeluarga/import', [KartuKeluargaController::class, 'import'])->name('kartukeluarga.import');
    Route::get('get-data-kk/{no_kk}', [KartuKeluargaController::class, 'getDataKK'])->where('no_kk', '[0-9]+');

    // MASTER PENDUDUK
    Route::get('master_penduduk', [PendudukController::class, 'index'])->name('penduduk.index');
    Route::get('master_penduduk/{nik}', [PendudukController::class, 'show'])->where('nik', '[0-9]+')->name('penduduk.show');
    Route::get('master_penduduk/{nik}/detail', [PendudukController::class, 'show'])->where('nik', '[0-9]+');
    Route::post('master_penduduk/masuk', [PendudukController::class, 'masuk'])->name('penduduk.masuk');
    Route::put('master_penduduk/{nik}', [PendudukController::class, 'update'])->where('nik', '[0-9]+')->name('penduduk.update');
    Route::delete('master_penduduk/{nik}', [PendudukController::class, 'delete'])->where('nik', '[0-9]+')->name('penduduk.delete');


    // MASTER AKUN KEPALA DUSUN
    Route::get('/akunkadus', [AkunKadusController::class, 'index'])->name('akunkadus.index');
    Route::post('/akunkadus', [AkunKadusController::class, 'store'])->name('akunkadus.store');
    Route::put('/akunkadus/{id}', [AkunKadusController::class, 'update'])->name('akunkadus.update');
    Route::delete('/akunkadus/{id}', [AkunKadusController::class, 'destroy'])->name('akunkadus.destroy');

    // LANDINGPAGE
    Route::get('/landingpage', [LandingpageController::class, 'index'])->name('homepage.index');
    Route::post('/landingpage', [LandingpageController::class, 'update'])->name('homepage.update');
    Route::delete('/landingpage/delete-hero-image', [LandingpageController::class, 'deleteHeroImage'])->name('homepage.delete_hero');
    Route::delete('/landingpage/delete-desc-image/{type}', [LandingpageController::class, 'deleteDescImage'])->name('homepage.delete_desc');

    // SURAT MASUK
    Route::get('/suratmasuk', [SuratMasukController::class, 'index'])->name('pengajuan.masuk');
    Route::post('/suratmasuk/{id_pengajuan}/setuju', [SuratMasukController::class, 'setuju'])->name('pengajuan.setuju');
    Route::post('/suratmasuk/{id_pengajuan}/tolak', [SuratMasukController::class, 'tolak'])->name('pengajuan.tolak');
    Route::delete('/suratmasuk/{id_pengajuan}/delete', [SuratMasukController::class, 'destroy'])->name('pengajuan.hapus');
    Route::get('/suratmasuk/{id_pengajuan}/cetak', [GeneratePDFController::class, 'generateAndStorePdf']);

    // TAMBAH PENGAJUAN SURAT (oleh Admin)
    Route::get('/tambah-pengajuan', [TambahPengajuanController::class, 'index'])->name('pengajuan.tambah.index');
    Route::post('/tambah-pengajuan', [TambahPengajuanController::class, 'store'])->name('pengajuan.tambah.store');
    Route::get('/tambah-pengajuan/dusun/{nik}', [TambahPengajuanController::class, 'getDusunByNik'])->name('pengajuan.tambah.dusun');
    Route::get('/tambah-pengajuan/form-keterangan', [TambahPengajuanController::class, 'getFormKeterangan'])->name('pengajuan.tambah.form-keterangan');

    // SURAT DITOLAK
    Route::get('/suratditolak', [SuratDitolakController::class, 'index'])->name('suratditolak.tampil');
    Route::delete('/suratditolak/{id_pengajuan}/delete', [SuratDitolakController::class, 'destroy'])->name('suratditolak.hapus');

    // SURAT SELESAI
    Route::get('/suratselesai', [SuratSelesaiController::class, 'index'])->name('suratselesai.index');
    Route::get('/suratselesai/{id_pengajuan}/cetak', [SuratSelesaiController::class, 'cetakPdf'])->name('suratselesai.cetak');

    // MASTER SURAT
    Route::get('/mastersurat', [SuratController::class, 'index'])->name('mastersurat.index');
    Route::post('/mastersurat/masuk', [SuratController::class, 'store'])->name('mastersurat.store');
    Route::put('/mastersurat/update/{id}', [SuratController::class, 'update'])->name('mastersurat.update');
    Route::delete('/mastersurat/delete/{id}', [SuratController::class, 'destroy'])->name('mastersurat.destroy');
    Route::get('suratmasuk/{id}/cetak', [GeneratePDFController::class, 'generateAndStorePdf']);

    // MASTER PENGADUAN
    Route::get('pengaduan', [PengaduanController::class, 'index'])->name('master-pengaduan.index');
    Route::get('pengaduan/create', [PengaduanController::class, 'create'])->name('master-pengaduan.create');
    Route::post('pengaduan', [PengaduanController::class, 'store'])->name('master-pengaduan.store');
    Route::get('pengaduan/{id}', [PengaduanController::class, 'show'])->name('master-pengaduan.show');
    Route::delete('pengaduan/{id}', [PengaduanController::class, 'destroy'])->name('master-pengaduan.destroy');
    Route::post('/pengaduan/{id}/feedback', [PengaduanController::class, 'feedback'])->name('pengaduan.feedback');
});

// SEKRETARIS DESA
Route::middleware(['auth', 'role:3'])->prefix('sekretarisdesa')->group(function () {

    // Dashboard
    Route::get('/dashboard', [SekdesDashboardController::class, 'index'])->name('sekdes.dashboard');

    // Surat Masuk
    Route::get('/suratmasuk', [SekdesSuratMasukController::class, 'index'])->name('sekdes.suratmasuk.index');
    Route::post('/suratmasuk/{id}/setuju', [SekdesSuratMasukController::class, 'setuju'])->name('sekdes.suratmasuk.setuju');
    Route::post('/suratmasuk/bulk-setuju', [SekdesSuratMasukController::class, 'bulkSetuju'])->name('sekdes.suratmasuk.bulk-setuju');
    Route::post('/suratmasuk/{id}/tolak', [SekdesSuratMasukController::class, 'tolak'])->name('sekdes.suratmasuk.tolak');

    // Surat Selesai
    Route::get('/suratselesai', [SekdesSuratSelesaiController::class, 'index'])->name('sekdes.suratselesai.index');

    // Master Pengaduan — Read-Only (Sekdes hanya bisa melihat, tidak bisa membalas/menghapus)
    Route::get('/pengaduan', [SekdesPengaduanController::class, 'index'])->name('sekdes.pengaduan.index');

    // Master Kartu Keluarga
    Route::get('/kartukeluarga', [SekdesKartuKeluargaController::class, 'index'])->name('sekdes.kartukeluarga.index');
    Route::get('/kartukeluarga/{no_kk}', [SekdesKartuKeluargaController::class, 'show'])->where('no_kk', '[0-9]+')->name('sekdes.kartukeluarga.show');
    Route::post('/kartukeluarga/masuk', [SekdesKartuKeluargaController::class, 'masuk'])->name('sekdes.kartukeluarga.masuk');
    Route::put('/kartukeluarga/{no_kk}', [SekdesKartuKeluargaController::class, 'update'])->where('no_kk', '[0-9]+')->name('sekdes.kartukeluarga.update');
    Route::delete('/kartukeluarga/{no_kk}', [SekdesKartuKeluargaController::class, 'delete'])->name('sekdes.kartukeluarga.delete');

    // Master Penduduk
    Route::get('/penduduk', [SekdesPendudukController::class, 'index'])->name('sekdes.penduduk.index');
    Route::get('/penduduk/{nik}', [SekdesPendudukController::class, 'show'])->where('nik', '[0-9]+')->name('sekdes.penduduk.show');
    Route::post('/penduduk/masuk', [SekdesPendudukController::class, 'masuk'])->name('sekdes.penduduk.masuk');
    Route::put('/penduduk/{nik}', [SekdesPendudukController::class, 'update'])->name('sekdes.penduduk.update');
    Route::delete('/penduduk/{nik}', [SekdesPendudukController::class, 'delete'])->name('sekdes.penduduk.delete');

    // Surat Ditolak
    Route::get('/suratditolak', [SekdesSuratDitolakController::class, 'index'])->name('sekdes.suratditolak.index');

});

// KEPALA DESA
Route::middleware(['auth', 'role:4'])->prefix('kepaladesa')->group(function () {

    // Dashboard
    Route::get('/dashboard', [KadesDashboardController::class, 'index'])->name('kades.dashboard');

    // Surat Masuk
    Route::get('/suratmasuk', [KadesSuratMasukController::class, 'index'])->name('kades.suratmasuk.index');
    Route::post('/suratmasuk/{id}/setuju', [KadesSuratMasukController::class, 'setuju'])->name('kades.suratmasuk.setuju');
    Route::post('/suratmasuk/bulk-setuju', [KadesSuratMasukController::class, 'bulkSetuju'])->name('kades.suratmasuk.bulk-setuju');
    Route::post('/suratmasuk/{id}/tolak', [KadesSuratMasukController::class, 'tolak'])->name('kades.suratmasuk.tolak');

    // Surat Selesai
    Route::get('/suratselesai', [KadesSuratSelesaiController::class, 'index'])->name('kades.suratselesai.index');
    Route::get('/suratselesai/{id}/cetak', [KadesSuratSelesaiController::class, 'cetakPdf'])->name('kades.suratselesai.cetak');

    // Master Pengaduan — Read-Only (Kades hanya bisa melihat)
    Route::get('/pengaduan', [KadesPengaduanController::class, 'index'])->name('kades.pengaduan.index');

    // Master Kartu Keluarga
    Route::get('/kartukeluarga', [KadesKartuKeluargaController::class, 'index'])->name('kades.kartukeluarga.index');
    Route::get('/kartukeluarga/{no_kk}', [KadesKartuKeluargaController::class, 'show'])->where('no_kk', '[0-9]+')->name('kades.kartukeluarga.show');
    Route::post('/kartukeluarga/masuk', [KadesKartuKeluargaController::class, 'masuk'])->name('kades.kartukeluarga.masuk');
    Route::put('/kartukeluarga/{no_kk}', [KadesKartuKeluargaController::class, 'update'])->where('no_kk', '[0-9]+')->name('kades.kartukeluarga.update');
    Route::delete('/kartukeluarga/{no_kk}', [KadesKartuKeluargaController::class, 'delete'])->where('no_kk', '[0-9]+')->name('kades.kartukeluarga.delete');

    // Master Penduduk
    Route::get('/penduduk', [KadesPendudukController::class, 'index'])->name('kades.penduduk.index');
    Route::get('/penduduk/{nik}', [KadesPendudukController::class, 'show'])->where('nik', '[0-9]+')->name('kades.penduduk.show');
    Route::post('/penduduk/masuk', [KadesPendudukController::class, 'masuk'])->name('kades.penduduk.masuk');
    Route::put('/penduduk/{nik}', [KadesPendudukController::class, 'update'])->where('nik', '[0-9]+')->name('kades.penduduk.update');
    Route::delete('/penduduk/{nik}', [KadesPendudukController::class, 'delete'])->where('nik', '[0-9]+')->name('kades.penduduk.delete');

});

// KEPALA DUSUN
Route::middleware(['auth', 'role:2'])->prefix('kepaladusun')->group(function () {

    // Dashboard
    Route::get('/dashboard', [KadusDashboardController::class, 'index'])->name('kadus.dashboard');

    // Surat Masuk (Diajukan)
    Route::get('/suratmasuk', [KadusSuratMasukController::class, 'index'])->name('kadus.suratmasuk.index');
    Route::post('/suratmasuk/{id}/setuju', [KadusSuratMasukController::class, 'setuju'])->name('kadus.suratmasuk.setuju');
    Route::post('/suratmasuk/bulk-setuju', [KadusSuratMasukController::class, 'bulkSetuju'])->name('kadus.suratmasuk.bulk-setuju');
    Route::post('/suratmasuk/{id}/tolak', [KadusSuratMasukController::class, 'tolak'])->name('kadus.suratmasuk.tolak');

    // Tambah Pengajuan oleh Kepala Dusun atas nama Warga
    Route::get('/tambah-pengajuan', [KadusTambahPengajuanController::class, 'index'])->name('kadus.tambahpengajuan.index');
    Route::post('/tambah-pengajuan', [KadusTambahPengajuanController::class, 'store'])->name('kadus.tambahpengajuan.store');
    Route::get('/get-kk-list', [KadusTambahPengajuanController::class, 'getKKList'])->name('kadus.get.kk.list');
    Route::get('/get-anggota-kk/{no_kk}', [KadusTambahPengajuanController::class, 'getAnggotaKK'])->name('kadus.get.anggota.kk');
    Route::get('/get-penduduk-by-nik', [KadusTambahPengajuanController::class, 'getPendudukByNik'])->name('kadus.get.penduduk.nik');

    // Surat Selesai
    Route::get('/suratselesai', [KadusSuratMasukController::class, 'suratselesai'])->name('kadus.suratselesai.index');

    // Surat Ditolak
    Route::get('/suratditolak', [KadusSuratMasukController::class, 'suratditolak'])->name('kadus.suratditolak.index');

});