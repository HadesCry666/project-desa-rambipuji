@extends('admin.layout.main')
@section('title', 'Detail Kartu Keluarga - ' . $kk->no_kk)

@push('css-lib')
@include('partials.master.styles-kk-show')
@endpush

@section('content')
@include('partials.master.kk-show', [
    'kk' => $kk,
    'kepala' => $kepala,
    'indexUrl' => route('kartukeluarga.view'),
    'canDeleteKk' => true,
    'deleteKkUrl' => route('kartukeluarga.delete', $kk->no_kk),
    'canAddMember' => true,
    'addMemberUrl' => route('penduduk.index', ['nokk' => $kk->no_kk, 'tambah' => 1]),
    'memberShowRoute' => 'penduduk.show',
    'canDeleteMember' => true,
    'memberDeleteRoute' => 'penduduk.delete',
])
@endsection
