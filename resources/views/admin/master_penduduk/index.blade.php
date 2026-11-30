@extends('admin.layout.main')
@section('title', 'Master Penduduk')

@push('css-lib')
@include('partials.master.styles-penduduk')
@endpush

@section('content')
@include('partials.master.penduduk-index', [
    'master_penduduk' => $master_penduduk,
    'searchAction' => route('penduduk.index'),
    'storeAction' => route('penduduk.masuk'),
    'backToKkUrl' => route('kartukeluarga.view'),
    'canCreate' => true,
    'canEdit' => true,
    'canDelete' => true,
    'detailRoute' => 'penduduk.show',
    'deleteRoute' => 'penduduk.delete',
])
@endsection
