@extends('admin.layout.main')

@section('title', 'Master Penduduk')

@push('css-lib')
@include('partials.master.styles-penduduk')
@endpush

@section('content')
@include('partials.master.penduduk-index', [
    'master_penduduk' => $master_penduduk,
    'searchAction' => route('kades.penduduk.index'),
    'storeAction' => route('kades.penduduk.masuk'),
    'backToKkUrl' => route('kades.kartukeluarga.index'),
    'canCreate' => true,
    'canEdit' => true,
    'canDelete' => true,
    'detailRoute' => 'kades.penduduk.show',
    'deleteRoute' => 'kades.penduduk.delete',
])
@endsection
