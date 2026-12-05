@extends('v1.backend.layouts.app')

@section('title') Fournisseurs - Corbeille @endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Fournisseurs - Corbeille'])

    @include('v1.backend.pages.products.suppliers.partials._index-table', [
        'suppliers' => $suppliers
    ])

@endsection