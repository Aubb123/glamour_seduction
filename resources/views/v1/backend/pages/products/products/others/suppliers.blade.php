@extends('v1.backend.layouts.app')

@section('title')
    Détail du produit — {{ $product->active_translation?->name ?? '' }} - Fournisseurs
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Fournisseurs'])

    @include('v1.backend.pages.products.products.partials._show-start', ['product' => $product])

        @include('v1.backend.pages.products.partials._pivot-list', [
            'rows'         => $rows,
            'title'        => __('Fournisseurs du produit'),
            'emptyMessage' => __('Aucun fournisseur lié à ce produit.'),
        ])

    @include('v1.backend.pages.products.products.partials._show-end', ['product' => $product])

@endsection