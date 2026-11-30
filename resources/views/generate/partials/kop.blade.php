{{-- KOP SURAT (struktur tabel 3 kolom agar teks kop presisi di tengah, kompatibel dengan DomPDF) --}}
<style>
    .kop {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        padding: 0;
    }

    .kop td {
        padding: 0;
        border: none;
    }

    .kop-logo {
        width: 85px;
        text-align: left;
        vertical-align: middle;
        padding: 0;
        margin: 0;
    }

    .kop-logo img {
        width: 85px;
        height: auto;
        display: block;
        margin: 0;
        padding: 0;
    }

    .kop-text {
        vertical-align: middle;
        text-align: center;
        padding: 0 4px;
    }

    .kop-text h2,
    .kop-text h3,
    .kop-text p {
        margin: 2px;
    }

    .kop-text h2,
    .kop-text h3 {
        font-size: 17px;
        font-weight: bold;
        line-height: 1.25;
        letter-spacing: 0.5px;
    }

    .kop-text p {
        font-size: 12px;
    }

    .kop-spacer {
        width: 85px;
        padding: 0;
        margin: 0;
    }

    /* Underline kop surat: garis 1 dan 2 menyatu menjadi satu garis tebal, diikuti garis tipis */
    .kop-line-thick {
        border: 0;
        border-top: 3px solid #000;
        margin: 0;
        margin-top: 8px;
        margin-bottom: 2px;
        padding: 0;
    }

    .kop-line-thin {
        border: 0;
        border-top: 1px solid #000;
        margin: 0;
        margin-bottom: 0;
        padding: 0;
    }
</style>

@php
    $logoFile = file_exists(public_path('image/logo/logo_kop.png'))
        ? public_path('image/logo/logo_kop.png')
        : public_path('image/logo/logo.png');
@endphp

<table class="kop">
    <tr>
        <td class="kop-logo">
            <img src="data:image/png;base64,{{ base64_encode(file_get_contents($logoFile)) }}" alt="Logo Desa">
        </td>
        <td class="kop-text">
            <h2>PEMERINTAH KABUPATEN JEMBER</h2>
            <h2>KECAMATAN RAMBIPUJI</h2>
            <h2>DESA RAMBIPUJI</h2>
            <p>Jl. Nasional III No.226, Krajan, Rambipuji, Kabupaten Jember, Jawa Timur 68152</p>
            <p>
                <span style="margin-right: 3px;">Telp. 082336904304</span>
                <span>Email : drambipuji@gmail.com</span>
            </p>
        </td>
        <td class="kop-spacer"></td>
    </tr>
</table>

<hr class="kop-line-thick">
<hr class="kop-line-thin">
