@extends('admin.layout.main')

@section('title', 'Master Kartu Keluarga')

@push('css-lib')
@include('partials.master.styles-kk')
@endpush

@section('content')
@include('partials.master.kk-index', [
    'master_kartukeluarga' => $master_kartukeluarga,
    'searchAction' => route('sekdes.kartukeluarga.index'),
    'import' => null,
    'canCreate' => true,
    'storeUrl' => route('sekdes.kartukeluarga.masuk'),
    'detailRoute' => 'sekdes.kartukeluarga.show',
    'canEdit' => true,
    'addMemberRoute' => 'sekdes.penduduk.index',
    'deleteRoute' => 'sekdes.kartukeluarga.delete',
])
@endsection
