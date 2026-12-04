@extends('v1.backend.layouts.app')

@section('title')
    Détail du stock — {{ $productShopStock->variant?->sku ?? '' }} - Audits
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Audits'])

    @include('v1.backend.pages.products.shop-stocks.partials._show-start', ['productShopStock' => $productShopStock])

        @include('v1.backend.pages.audits.partials._index-table', ['audits' => $audits])

    @include('v1.backend.pages.products.shop-stocks.partials._show-end', ['productShopStock' => $productShopStock])

@endsection