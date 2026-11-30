@extends('admin.layout.main')
@section('title', 'Master Kartu Keluarga')

@push('css-lib')
@include('partials.master.styles-kk')
@endpush

@section('content')
@include('partials.master.kk-index', [
    'master_kartukeluarga' => $master_kartukeluarga,
    'searchAction' => route('kartukeluarga.view'),
    'import' => [
        'templateUrl' => route('kartukeluarga.template'),
        'importUrl' => route('kartukeluarga.import'),
    ],
    'canCreate' => true,
    'storeUrl' => route('kartukeluarga.masuk'),
    'detailRoute' => 'kartukeluarga.show',
    'canEdit' => true,
    'addMemberRoute' => 'penduduk.index',
    'deleteRoute' => 'kartukeluarga.delete',
])
@endsection
