@extends('v1.backend.layouts.app')

@section('title')
    Détail du document — {{ $supplier->display_name }} - Journal d'activité
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => "Journal d'activité"])

    @include('v1.backend.pages.products.suppliers.documents.partials._show-start', ['supplier' => $supplier, 'document' => $document])

        @include('v1.backend.pages.activity-logs.partials._index-table', ['logs' => $logs])

    @include('v1.backend.pages.products.suppliers.documents.partials._show-end', ['supplier' => $supplier, 'document' => $document])

@endsection