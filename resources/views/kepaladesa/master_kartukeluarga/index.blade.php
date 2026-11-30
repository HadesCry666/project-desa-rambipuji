@extends('admin.layout.main')

@section('title', 'Master Kartu Keluarga')

@push('css-lib')
@include('partials.master.styles-kk')
@endpush

@section('content')
@include('partials.master.kk-index', [
    'master_kartukeluarga' => $master_kartukeluarga,
    'searchAction' => route('kades.kartukeluarga.index'),
    'import' => null,
    'canCreate' => true,
    'storeUrl' => route('kades.kartukeluarga.masuk'),
    'detailRoute' => 'kades.kartukeluarga.show',
    'canEdit' => true,
    'addMemberRoute' => 'kades.penduduk.index',
    'deleteRoute' => 'kades.kartukeluarga.delete',
])
@endsection
