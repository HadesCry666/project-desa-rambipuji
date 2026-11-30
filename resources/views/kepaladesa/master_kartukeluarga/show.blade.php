@extends('admin.layout.main')
@section('title', 'Detail Kartu Keluarga - ' . $kk->no_kk)

@push('css-lib')
@include('partials.master.styles-kk-show')
@endpush

@section('content')
@include('partials.master.kk-show', [
    'kk' => $kk,
    'kepala' => $kepala,
    'indexUrl' => route('kades.kartukeluarga.index'),
    'canDeleteKk' => true,
    'deleteKkUrl' => route('kades.kartukeluarga.delete', $kk->no_kk),
    'canAddMember' => true,
    'addMemberUrl' => route('kades.penduduk.index', ['nokk' => $kk->no_kk, 'tambah' => 1]),
    'memberShowRoute' => 'kades.penduduk.show',
    'canDeleteMember' => true,
    'memberDeleteRoute' => 'kades.penduduk.delete',
])
@endsection
