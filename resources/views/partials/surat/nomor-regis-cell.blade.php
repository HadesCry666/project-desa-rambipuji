{{--
    Partial sel nomor registrasi untuk satu baris tabel daftar surat.

    Dipakai bersama oleh halaman "Surat Masuk" milik Admin, Kasun (Kepala
    Dusun), Sekdes, dan Kades agar tampilan konsisten.

    Variabel:
      $pengajuan (wajib) baris view_data_pengajuan yang sedang ditampilkan.

    Catatan:
      - Nomor Registrasi hanya dialokasikan saat Kepala Dusun menyetujui
        surat. Karena itu pada daftar berstatus "Diajukan" (Kadus) kolom ini
        memang masih kosong dan ditampilkan sebagai "-".
      - Angka ditampilkan apa adanya dari database, tidak dihitung ulang.
--}}

@php
    $nomorRegistrasi = trim((string) ($pengajuan->no_registrasi ?? ''));
@endphp

@if ($nomorRegistrasi !== '')
    <span class="fw-semibold text-dark" style="font-size:.82rem">{{ $nomorRegistrasi }}</span>
@else
    <span class="text-muted fst-italic" style="font-size:.78rem">-</span>
@endif