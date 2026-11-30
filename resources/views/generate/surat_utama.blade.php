<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $configSurat['judul_surat'] ?? 'Surat Keterangan' }}</title>
  <style>
    body {
      font-family: 'Times New Roman', Times, serif;
      margin: 35px 40px;
      color: #000;
    }

    .clear {
      clear: both;
    }

    .title {
      text-align: center;
      font-weight: bold;
      font-size: 16px;
      text-decoration: underline;
      margin-top: 18px;
      margin-bottom: 6px;
      letter-spacing: 0.5px;
    }

    .nomor {
      text-align: center;
      margin-bottom: 18px;
      font-size: 13.5px;
    }

    .pembuka {
      text-align: justify;
      line-height: 1.7;
      font-size: 13.5px;
      margin-bottom: 10px;
    }

    .table-identitas {
      margin-left: 25px;
      margin-bottom: 14px;
      border-collapse: collapse;
      font-size: 13.5px;
      line-height: 1.6;
    }

    .table-identitas td {
      padding: 2.5px 4px;
      vertical-align: top;
    }

    .col-label {
      width: 190px;
    }

    .col-sep {
      width: 15px;
      text-align: center;
    }

    .col-val {
      text-align: justify;
    }

    .isi {
      text-align: justify;
      line-height: 1.75;
      font-size: 13.5px;
      margin-bottom: 12px;
    }

    .table-keterangan {
      width: 100%;
      border-collapse: collapse;
      margin: 10px 0 14px 0;
      font-size: 12.5px;
      line-height: 1.35;
    }

    .table-keterangan th,
    .table-keterangan td {
      border: 1px solid #000;
      padding: 4px 7px;
      vertical-align: middle;
    }

    .table-keterangan th {
      background-color: #f2f2f2;
      font-weight: bold;
      text-align: center;
    }

    .table-rincian-polos {
      width: 100%;
      border-collapse: collapse;
      margin: 8px 0;
      font-size: 13.5px;
      line-height: 1.5;
    }

    .table-rincian-polos td {
      padding: 2.5px 4px;
      vertical-align: top;
    }

    .peruntukan-box {
      margin-top: 10px;
      line-height: 1.6;
    }

    .penutup {
      text-align: justify;
      line-height: 1.75;
      font-size: 13.5px;
      margin-bottom: 25px;
    }

    .footer {
      width: 100%;
      margin-top: 30px;
    }

    .ttd {
      float: right;
      text-align: center;
      font-size: 13.5px;
      line-height: 1.4;
      width: 250px;
    }

    .pejabat-nama {
      margin-top: 6px;
      font-weight: bold;
      text-decoration: underline;
    }

    .tte-box {
      margin: 6px auto;
      text-align: center;
    }

    .tte-image {
      max-width: 200px;
      height: auto;
      display: inline-block;
    }
  </style>
</head>
<body>
  @include('generate.partials.kop')

  <div class="title">{{ $configSurat['judul_surat'] }}</div>
  <div class="nomor">Nomor: {{ $configSurat['nomor_surat'] }}</div>

  <div class="pembuka">
    {!! nl2br(e($configSurat['kalimat_pembuka'])) !!}
  </div>

  <table class="table-identitas">
    <tr>
      <td class="col-label">Nama Lengkap</td>
      <td class="col-sep">:</td>
      <td class="col-val"><strong>{{ $data->nama_lengkap ?? '-' }}</strong></td>
    </tr>
    <tr>
      <td class="col-label">No. KTP / NIK</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->nik ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Tempat / Tgl. Lahir</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->tempat_tanggal_lahir ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Jenis Kelamin</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->jenis_kelamin ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Kewarganegaraan / Agama</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->warga_agama ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Pekerjaan</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->pekerjaan ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Status Perkawinan</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->status_perkawinan ?? '-' }}</td>
    </tr>
    <tr>
      <td class="col-label">Alamat</td>
      <td class="col-sep">:</td>
      <td class="col-val">{{ $data->alamat ?? '-' }}</td>
    </tr>
  </table>

  <div class="isi">
    @if(preg_match('/<[a-z][\s\S]*>/i', $configSurat['isi_surat']))
      {!! $configSurat['isi_surat'] !!}
    @else
      {!! nl2br(e($configSurat['isi_surat'])) !!}
    @endif
  </div>

  <div class="penutup">
    {!! nl2br(e($configSurat['kalimat_penutup'])) !!}
  </div>

  <div class="footer">
    <div class="ttd">
      Rambipuji, {{ $configSurat['tgl_surat'] }}<br>
      {{ $configSurat['jabatan_pejabat'] }}<br>

      {{-- CONTOH SPESIMEN TTE ELEKTRONIK KEPALA DESA --}}
      {{-- Ganti file public/image/tte/tte_kades.png jika Kades memberikan tanda tangan asli --}}
      <div class="tte-box">
        @if(file_exists(public_path('image/tte/tte_kades.png')))
          <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('image/tte/tte_kades.png'))) }}" class="tte-image" alt="TTE Kepala Desa">
        @else
          <br><br><br><br>
        @endif
      </div>

      <div class="pejabat-nama">{{ $configSurat['nama_pejabat'] }}</div>
    </div>
    <div class="clear"></div>
  </div>
</body>
</html>
