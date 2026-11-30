@extends('admin.layout.main')

@section('title', 'Master Penduduk')

@push('css-lib')
@include('partials.master.styles-penduduk')
@endpush

@section('content')
@include('partials.master.penduduk-index', [
    'master_penduduk' => $master_penduduk,
    'searchAction' => route('sekdes.penduduk.index'),
    'storeAction' => route('sekdes.penduduk.masuk'),
    'backToKkUrl' => route('sekdes.kartukeluarga.index'),
    'canCreate' => true,
    'canEdit' => true,
    'canDelete' => true,
    'detailRoute' => 'sekdes.penduduk.show',
    'deleteRoute' => 'sekdes.penduduk.delete',
])
@endsection
