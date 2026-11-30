<?php

namespace App\Services;

use Carbon\Carbon;

class TemplateSuratService
{
    /**
     * Daftar seluruh placeholder resmi yang diizinkan dan dapat digunakan oleh admin.
     */
    public static function getAvailablePlaceholders(): array
    {
        return [
            '{nama}'                 => 'Nama Lengkap Penduduk / Pemohon',
            '{nik}'                  => 'Nomor Induk Kependudukan (NIK)',
            '{tempat_tanggal_lahir}' => 'Tempat & Tanggal Lahir (contoh: Jember, 15 Mei 1995)',
            '{jenis_kelamin}'        => 'Jenis Kelamin (Laki-laki / Perempuan)',
            '{agama}'                => 'Kewarganegaraan & Agama (contoh: WNI / Islam)',
            '{pekerjaan}'            => 'Pekerjaan Penduduk',
            '{status_perkawinan}'    => 'Status Perkawinan (Kawin / Belum Kawin)',
            '{alamat}'               => 'Alamat Lengkap Tempat Tinggal',
            '{rt}'                   => 'Nomor RT',
            '{rw}'                   => 'Nomor RW',
            '{dusun}'                => 'Nama Dusun',
            '{nomor_surat}'          => 'Nomor Registrasi / Surat Keluar Resmi',
            '{tgl_surat}'            => 'Tanggal Dokumen Diterbitkan (contoh: 12 Oktober 2026)',
            '{keterangan}'           => 'Keterangan Surat Resmi (keterangan_admin setelah disetujui)',
            '{keperluan}'            => 'Keperluan Pengajuan Surat',
            '{nama_pejabat}'         => 'Nama Pejabat Penandatangan (Kepala Desa)',
            '{jabatan_pejabat}'      => 'Jabatan Pejabat (Kepala Desa Rambipuji)',
        ];
    }

    /**
     * Membangun seluruh data dokumen secara dinamis untuk template utama.
     *
     * @param object $data  Objek data pengajuan yang sudah digabung dengan data penduduk
     * @param object $surat Objek master_surat (jenis surat)
     * @return array
     */
    public static function buildSuratData($data, $surat): array
    {
        $namaSuratRaw = trim($surat->nama_surat ?? 'Surat Keterangan');
        $namaSuratLower = strtolower($namaSuratRaw);

        // Keterangan yang digunakan: prioritaskan keterangan_surat yang sudah diverifikasi admin
        $keteranganSurat = (!empty($data->keterangan_surat) && trim($data->keterangan_surat) !== '')
            ? trim($data->keterangan_surat)
            : ((!empty($data->keterangan_admin) && trim($data->keterangan_admin) !== '')
                ? trim($data->keterangan_admin)
                : ($data->keperluan ?? '-'));

        $tanggalSurat = !empty($data->updated_at)
            ? Carbon::parse($data->updated_at)->translatedFormat('d F Y')
            : Carbon::now()->translatedFormat('d F Y');

        $namaPejabat = $data->nama_pejabat ?? 'Dwi Diyah Setyorini, S.I.Kom';
        $jabatanPejabat = $data->jabatan_pejabat ?? 'Kepala Desa Rambipuji';

        // Format keterangan: izinkan elemen HTML yang sah (tabel rincian, peruntukan, tebal, dll)
        $formattedKeterangan = self::formatKeterangan($keteranganSurat);

        // 1. Kamus Nilai Placeholder
        $placeholders = [
            '{nama}'                 => e($data->nama_lengkap ?? '-'),
            '{nama_lengkap}'         => e($data->nama_lengkap ?? '-'),
            '{nik}'                  => e($data->nik ?? '-'),
            '{tempat_tanggal_lahir}' => e($data->tempat_tanggal_lahir ?? '-'),
            '{jenis_kelamin}'        => e($data->jenis_kelamin ?? '-'),
            '{agama}'                => e($data->warga_agama ?? '-'),
            '{warga_agama}'          => e($data->warga_agama ?? '-'),
            '{pekerjaan}'            => e($data->pekerjaan ?? '-'),
            '{status_perkawinan}'    => e($data->status_perkawinan ?? '-'),
            '{alamat}'               => e($data->alamat ?? '-'),
            '{rt}'                   => e($data->rt ?? '-'),
            '{rw}'                   => e($data->rw ?? '-'),
            '{dusun}'                => e($data->dusun ?? '-'),
            '{nomor_surat}'          => e($data->nomor_surat_keluar ?? '___/___/___/___'),
            '{tgl_surat}'            => e($tanggalSurat),
            '{keterangan}'           => $formattedKeterangan,
            '{keperluan}'            => $formattedKeterangan,
            '{nama_pejabat}'         => e($namaPejabat),
            '{jabatan_pejabat}'      => e($jabatanPejabat),
        ];

        // 2. Tentukan Judul Dokumen Surat
        $judulSurat = !empty($surat->judul_surat)
            ? trim($surat->judul_surat)
            : self::resolveDefaultJudul($namaSuratLower, $namaSuratRaw);

        // 3. Tentukan Kalimat Pembuka
        $kalimatPembuka = !empty($surat->kalimat_pembuka)
            ? self::replacePlaceholders($surat->kalimat_pembuka, $placeholders)
            : "Yang bertanda tangan di bawah ini Kepala Desa Rambipuji Kecamatan Rambipuji Kabupaten JEMBER menerangkan bahwa:";

        // 4. Tentukan Paragraf Isi Surat
        $isiSuratRaw = !empty($surat->isi_surat)
            ? $surat->isi_surat
            : self::resolveDefaultIsi($namaSuratLower);

        $isiSurat = self::replacePlaceholders($isiSuratRaw, $placeholders);

        // 5. Tentukan Kalimat Penutup
        $kalimatPenutup = !empty($surat->kalimat_penutup)
            ? self::replacePlaceholders($surat->kalimat_penutup, $placeholders)
            : "Demikian surat pengantar/keterangan ini kami buat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.";

        return [
            'judul_surat'      => strtoupper($judulSurat),
            'kalimat_pembuka'  => $kalimatPembuka,
            'isi_surat'        => $isiSurat,
            'kalimat_penutup'  => $kalimatPenutup,
            'nomor_surat'      => $data->nomor_surat_keluar ?? '___/___/___/___',
            'tgl_surat'        => $tanggalSurat,
            'nama_pejabat'     => $namaPejabat,
            'jabatan_pejabat'  => $jabatanPejabat,
            'keterangan_surat' => $formattedKeterangan,
        ];
    }

    /**
     * Memformat keterangan agar tag HTML resmi (tabel, teks tebal, paragraf, list) tetap utuh
     * sementara teks biasa diamankan.
     */
    public static function formatKeterangan(?string $raw): string
    {
        if (empty($raw)) {
            return '-';
        }

        $trimmed = trim($raw);

        // Deteksi apakah memuat tag HTML
        if (preg_match('/<[a-z][\s\S]*>/i', $trimmed)) {
            // Bersihkan tag berbahaya tapi izinkan tag formatting dokumen resmi
            $allowedTags = '<table><thead><tbody><tfoot><tr><th><td><p><div><br><b><strong><i><em><u><span><ul><ol><li><hr>';
            $cleaned = strip_tags($trimmed, $allowedTags);

            // Rapikan spasi newline di dalam tabel agar tidak menghasilkan baris kosong aneh
            $cleaned = preg_replace('/>\s+</', '><', $cleaned);

            return $cleaned;
        }

        // Jika teks biasa, amankan dan konversi newline ke br
        return nl2br(e($trimmed));
    }

    /**
     * Mengganti seluruh placeholder yang valid dan membersihkan tag yang tidak dikenal.
     */
    public static function replacePlaceholders(string $template, array $placeholders): string
    {
        // Ganti placeholder terdaftar
        $rendered = str_ireplace(array_keys($placeholders), array_values($placeholders), $template);

        // Bersihkan placeholder sisa yang tidak dikenali (format {tag}) agar tidak merusak tampilan dokumen
        $rendered = preg_replace('/\{[a-zA-Z0-9_\-]+\}/', '', $rendered);

        return trim($rendered);
    }

    /**
     * Menghasilkan judul default yang rapi dan resmi berdasarkan nama jenis surat (18 Jenis Surat).
     */
    private static function resolveDefaultJudul(string $namaLower, string $namaRaw): string
    {
        if (str_contains($namaLower, 'kendaraan') || str_contains($namaLower, 'bermotor') || str_contains($namaLower, 'kend.')) {
            return 'SURAT KETERANGAN KEPEMILIKAN KENDARAAN BERMOTOR';
        }
        if (str_contains($namaLower, 'usaha') || str_contains($namaLower, 'sku')) {
            return 'SURAT KETERANGAN USAHA';
        }
        if (str_contains($namaLower, 'tidak mampu') || str_contains($namaLower, 'sktm')) {
            return 'SURAT KETERANGAN TIDAK MAMPU';
        }
        if (str_contains($namaLower, 'penghasilan')) {
            return 'SURAT KETERANGAN PENGHASILAN';
        }
        if (str_contains($namaLower, 'berkelakuan baik') || str_contains($namaLower, 'skck')) {
            return 'SURAT KETERANGAN BERKELAKUAN BAIK';
        }
        if (str_contains($namaLower, 'kematian')) {
            return 'SURAT KETERANGAN KEMATIAN';
        }
        if (str_contains($namaLower, 'miskin')) {
            return 'SURAT KETERANGAN MISKIN';
        }
        if (str_contains($namaLower, 'domisili lembaga') || str_contains($namaLower, 'lembaga')) {
            return 'SURAT KETERANGAN DOMISILI LEMBAGA';
        }
        if (str_contains($namaLower, 'domisili') || str_contains($namaLower, 'tempat tinggal')) {
            if (str_contains($namaLower, 'pindah')) {
                return 'SURAT KETERANGAN PINDAH TEMPAT TINGGAL';
            }
            return 'SURAT KETERANGAN DOMISILI';
        }
        if (str_contains($namaLower, 'belum') && (str_contains($namaLower, 'menikah') || str_contains($namaLower, 'nikah'))) {
            return 'SURAT KETERANGAN BELUM PERNAH MENIKAH';
        }
        if (str_contains($namaLower, 'janda') || str_contains($namaLower, 'duda')) {
            return 'SURAT KETERANGAN JANDA / DUDA';
        }
        if (str_contains($namaLower, 'kenal lahir') || str_contains($namaLower, 'kelahiran')) {
            return 'SURAT KETERANGAN KENAL LAHIR';
        }
        if (str_contains($namaLower, 'tanah')) {
            return 'SURAT KETERANGAN KEPEMILIKAN TANAH';
        }
        if (str_contains($namaLower, 'tidak memiliki rumah') || str_contains($namaLower, 'rumah')) {
            return 'SURAT KETERANGAN TIDAK MEMILIKI RUMAH';
        }
        if (str_contains($namaLower, 'beda identitas') || str_contains($namaLower, 'identitas')) {
            return 'SURAT KETERANGAN BEDA IDENTITAS';
        }
        if (str_contains($namaLower, 'organisasi terlarang') || str_contains($namaLower, ' ot ') || str_ends_with($namaLower, '(ot)')) {
            return 'SURAT KETERANGAN BEBAS ORGANISASI TERLARANG';
        }
        if (str_contains($namaLower, 'lain-lain') || str_contains($namaLower, 'umum')) {
            return 'SURAT KETERANGAN LAIN-LAIN';
        }
        if (str_contains($namaLower, 'ktp')) {
            return 'SURAT PENGANTAR PEMBUATAN KTP';
        }
        if (str_contains($namaLower, 'kartu keluarga') || str_contains($namaLower, 'kk')) {
            return 'SURAT PENGAJUAN PEMBUATAN KARTU KELUARGA';
        }
        if (str_contains($namaLower, 'nikah') || str_contains($namaLower, 'perkawinan')) {
            return 'SURAT PENGANTAR NIKAH';
        }

        if (str_starts_with($namaLower, 'surat')) {
            return strtoupper($namaRaw);
        }

        return 'SURAT KETERANGAN ' . strtoupper($namaRaw);
    }

    /**
     * Menghasilkan isi paragraf default yang sesuai dengan karakteristik dari 18 jenis surat resmi.
     */
    private static function resolveDefaultIsi(string $namaLower): string
    {
        // 1. Surat Keterangan Kepemilikan Kendaraan Bermotor
        if (str_contains($namaLower, 'kendaraan') || str_contains($namaLower, 'bermotor') || str_contains($namaLower, 'kend.')) {
            return "Adalah benar yang bersangkutan merupakan penduduk Desa Rambipuji, Kecamatan Rambipuji, Kabupaten Jember dan tercatat sebagai pemilik kendaraan bermotor sebagaimana rincian berikut:\n{keterangan}";
        }

        // 2. Surat Keterangan Usaha (SKU)
        if (str_contains($namaLower, 'usaha') || str_contains($namaLower, 'sku')) {
            return "Berdasarkan surat pernyataan yang bersangkutan, bahwa orang tersebut di atas adalah benar-benar penduduk Desa Rambipuji dan memiliki/menjalankan usaha dengan rincian sebagai berikut:\n{keterangan}";
        }

        // 3. Surat Keterangan Tidak Mampu (SKTM)
        if (str_contains($namaLower, 'tidak mampu') || str_contains($namaLower, 'sktm')) {
            return '{keterangan}';
        }

        // 4. Surat Keterangan Penghasilan
        if (str_contains($namaLower, 'penghasilan')) {
            return '{keterangan}';
        }

        // 5. Surat Keterangan Berkelakuan Baik (SKCK)
        if (str_contains($namaLower, 'berkelakuan baik') || str_contains($namaLower, 'skck')) {
            return '{keterangan}';
        }

        // 6. Surat Keterangan Kematian
        if (str_contains($namaLower, 'kematian')) {
            return '{keterangan}';
        }

        // 7. Surat Keterangan Miskin
        if (str_contains($namaLower, 'miskin')) {
            return '{keterangan}';
        }

        // 8. Surat Keterangan Domisili Lembaga
        if (str_contains($namaLower, 'domisili lembaga') || str_contains($namaLower, 'lembaga')) {
            return '{keterangan}';
        }

        // 9. Surat Keterangan Pindah Tempat Tinggal
        if (str_contains($namaLower, 'pindah')) {
            return "Adalah benar yang bersangkutan merupakan penduduk Desa Rambipuji, Kecamatan Rambipuji, Kabupaten Jember. Berdasarkan permohonan sendiri, kepada yang bersangkutan diberikan Surat Keterangan Pindah Penduduk ke alamat/desa tujuan sebagaimana rincian berikut:\n{keterangan}";
        }

        // 10. Surat Keterangan Domisili / Tempat Tinggal
        if (str_contains($namaLower, 'domisili') || str_contains($namaLower, 'tempat tinggal')) {
            return '{keterangan}';
        }

        // 11. Surat Keterangan Belum Pernah Menikah
        if (str_contains($namaLower, 'belum') && (str_contains($namaLower, 'menikah') || str_contains($namaLower, 'nikah'))) {
            return '{keterangan}';
        }

        // 12. Surat Keterangan Janda - Duda
        if (str_contains($namaLower, 'janda') || str_contains($namaLower, 'duda')) {
            return '{keterangan}';
        }

        // 13. Surat Keterangan Kenal Lahir
        if (str_contains($namaLower, 'kenal lahir') || str_contains($namaLower, 'kelahiran')) {
            return '{keterangan}';
        }

        // 14. Surat Keterangan Kepemilikan Tanah
        if (str_contains($namaLower, 'tanah')) {
            return '{keterangan}';
        }

        // 15. Surat Keterangan Tidak Memiliki Rumah
        if (str_contains($namaLower, 'tidak memiliki rumah') || str_contains($namaLower, 'rumah')) {
            return '{keterangan}';
        }

        // 16. Surat Keterangan Beda Identitas
        if (str_contains($namaLower, 'beda identitas') || str_contains($namaLower, 'identitas')) {
            return '{keterangan}';
        }

        // 17. Surat Keterangan Organisasi Terlarang (OT)
        if (str_contains($namaLower, 'organisasi terlarang') || str_contains($namaLower, ' ot ') || str_ends_with($namaLower, '(ot)')) {
            return '{keterangan}';
        }

        // 18. Surat Keterangan Lain-lain (Umum)
        if (str_contains($namaLower, 'lain-lain') || str_contains($namaLower, 'lain lain') || str_contains($namaLower, 'umum')) {
            return '{keterangan}';
        }

        // Format legacy KTP, KK, Nikah
        if (str_contains($namaLower, 'ktp')) {
            return "Nama tersebut di atas saat ini bertempat tinggal di lingkungan kami RT {rt} / RW {rw}. Selanjutnya surat pengantar/keterangan ini diberikan kepada yang bersangkutan untuk keperluan: {keterangan}.";
        }
        if (str_contains($namaLower, 'kartu keluarga') || str_contains($namaLower, 'kk')) {
            return "Nama tersebut di atas adalah benar-benar warga penduduk Desa Rambipuji. Surat keterangan pengantar ini dibuat dan diberikan kepada yang bersangkutan untuk keperluan: {keterangan}.";
        }
        if (str_contains($namaLower, 'nikah') || str_contains($namaLower, 'perkawinan')) {
            return "Adalah anggota masyarakat Desa Rambipuji dengan status {status_perkawinan}. Surat pengantar ini dipergunakan untuk mengurus Administrasi Pernikahan ({keterangan}).";
        }

        // Standar umum fallback
        return "Adalah benar yang bersangkutan merupakan penduduk Desa Rambipuji, Kecamatan Rambipuji, Kabupaten Jember. Surat keterangan ini diberikan kepada yang bersangkutan untuk keperluan: {keterangan}.";
    }
}