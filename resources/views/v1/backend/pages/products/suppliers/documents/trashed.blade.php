@extends('v1.backend.layouts.app')

@section('title') {{ __('Documents fournisseurs - Corbeille') }} @endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Documents fournisseurs - Corbeille')])

    @include('v1.backend.pages.products.suppliers.documents.partials._index-table', [
        'documents' => $documents
    ])

@endsection