@extends('admin.layout.main')
@section('title', 'Detail Kartu Keluarga - ' . $kk->no_kk)

@push('css-lib')
@include('partials.master.styles-kk-show')
@endpush

@section('content')
@include('partials.master.kk-show', [
    'kk' => $kk,
    'kepala' => $kepala,
    'indexUrl' => route('sekdes.kartukeluarga.index'),
    'canDeleteKk' => true,
    'deleteKkUrl' => route('sekdes.kartukeluarga.delete', $kk->no_kk),
    'canAddMember' => true,
    'addMemberUrl' => route('sekdes.penduduk.index', ['nokk' => $kk->no_kk, 'tambah' => 1]),
    'memberShowRoute' => 'sekdes.penduduk.show',
    'canDeleteMember' => true,
    'memberDeleteRoute' => 'sekdes.penduduk.delete',
])
@endsection
