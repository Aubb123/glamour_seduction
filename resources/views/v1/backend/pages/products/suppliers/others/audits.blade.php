@extends('v1.backend.layouts.app')

@section('title')
    Détail du fournisseur — {{ $supplier->code }} - Audits
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Audits'])

    @include('v1.backend.pages.products.suppliers.partials._show-start', ['supplier' => $supplier])

        @include('v1.backend.pages.audits.partials._index-table', ['audits' => $audits])

    @include('v1.backend.pages.products.suppliers.partials._show-end', ['supplier' => $supplier])

@endsection