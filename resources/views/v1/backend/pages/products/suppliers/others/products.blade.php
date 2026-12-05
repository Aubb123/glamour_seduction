@extends('v1.backend.layouts.app')

@section('title')
    Détail du fournisseur — {{ $supplier->code }} - Produits
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Produits'])

    @include('v1.backend.pages.products.suppliers.partials._show-start', ['supplier' => $supplier])

        @include('v1.backend.pages.products.partials._pivot-list', [
            'rows'         => $rows,
            'title'        => __('Produits fournis'),
            'emptyMessage' => __('Aucun produit fourni par ce fournisseur.'),
        ])

    @include('v1.backend.pages.products.suppliers.partials._show-end', ['supplier' => $supplier])

@endsection