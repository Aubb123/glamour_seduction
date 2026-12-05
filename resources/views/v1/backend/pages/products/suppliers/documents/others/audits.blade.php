@extends('v1.backend.layouts.app')

@section('title')
    Détail du document — {{ $supplier->display_name }} - Audits
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Audits'])

    @include('v1.backend.pages.products.suppliers.documents.partials._show-start', ['supplier' => $supplier, 'document' => $document])

        @include('v1.backend.pages.audits.partials._index-table', ['audits' => $audits])

    @include('v1.backend.pages.products.suppliers.documents.partials._show-end', ['supplier' => $supplier, 'document' => $document])

@endsection