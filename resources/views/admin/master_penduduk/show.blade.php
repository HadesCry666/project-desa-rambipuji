@extends('admin.layout.main')
@section('title', 'Detail Penduduk - ' . $penduduk->nama_lengkap)

@push('css-lib')
@include('partials.master.styles-penduduk-show')
@endpush

@section('content')
@include('partials.master.penduduk-show', [
    'penduduk' => $penduduk,
    'memberIndexRoute' => 'penduduk.index',
    'kkShowRoute' => 'kartukeluarga.show',
    'canDelete' => true,
    'deleteUrl' => route('penduduk.delete', $penduduk->nik),
])
@endsection
