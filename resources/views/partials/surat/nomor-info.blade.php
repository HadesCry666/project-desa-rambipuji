{{--
    Partial tampilan nomor surat pada halaman "Show Data".

    Dipakai bersama oleh Admin, Sekdes, Kasun, dan Kades agar label serta
    perilakunya konsisten. Field sumber: view_data_pengajuan yang sudah
    menyertakan no_registrasi & nomor_surat_keluar (lihat definisi view).

    Variabel:
      $pengajuan       (wajib) baris view_data_pengajuan yang sedang dibuka.
      $previewNomorFinal (opsional) contoh format nomor final untuk Kades.

    Aturan penting:
      - Nomor Registrasi ditampilkan apa adanya dari database.
      - Nomor Final HANYA ditampilkan sebagai resmi bila sudah tersimpan
        di database (nomor_surat_keluar). Bila belum ada, dan tersedia
        $previewNomorFinal, ditampilkan sebagai CONTOH berlabel jelas.
      - Menutup/membuka/refresh halaman tidak pernah menulis nomor baru.
--}}

@php
    $nomorRegistrasi = trim((string) ($pengajuan->no_registrasi ?? ''));
    $nomorFinalResmi = trim((string) ($pengajuan->nomor_surat_keluar ?? ''));
    $contohNomorFinal = trim((string) ($previewNomorFinal ?? ''));
@endphp

<div class="mb-2">
    <span class="text-muted small d-block">Nomor Registrasi Surat</span>
    @if ($nomorRegistrasi !== '')
        <span class="fw-bold text-dark">{{ $nomorRegistrasi }}</span>
    @else
        <span class="text-muted fst-italic">Belum ada nomor registrasi</span>
    @endif
</div>

<div class="mb-2">
    @if ($nomorFinalResmi !== '')
        {{-- Nomor final sudah resmi: tampilkan apa adanya dari database --}}
        <span class="text-muted small d-block">Nomor Final Surat</span>
        <span class="fw-bold text-dark">{{ $nomorFinalResmi }}</span>
    @elseif ($contohNomorFinal !== '')
        {{-- Belum disahkan Kades: hanya contoh format, BUKAN nomor resmi --}}
        <span class="text-muted small d-block">Contoh Nomor Final Surat (Belum Diterbitkan)</span>
        <span class="fw-bold text-dark">{{ $contohNomorFinal }}</span>
        <div class="form-text mt-1">
            <i class="bi bi-info-circle-fill me-1 text-warning"></i>
            Belum diterbitkan &mdash; menunggu persetujuan Kepala Desa.
            Nomor ini hanya contoh format, <strong>bukan nomor resmi</strong>,
            belum disimpan ke database, dan belum memakai nomor milik pengajuan lain.
        </div>
    @else
        <span class="text-muted small d-block">Nomor Final Surat</span>
        <span class="text-muted fst-italic">Belum diterbitkan</span>
    @endif
</div>
