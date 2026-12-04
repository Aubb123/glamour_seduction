@extends('v1.backend.layouts.app')

@section('title')
    Corbeille des traductions — <code>{{ $shop->code }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => 'Corbeille des traductions'])

    @include('v1.backend.pages.products.shops.partials._trashed-table-translations', [
        'productShopTranslations' => $productShopTranslations,
        'shop' => $shop,
    ])

@endsection