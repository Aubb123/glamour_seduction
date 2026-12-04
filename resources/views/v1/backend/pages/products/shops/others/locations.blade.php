@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail de la boutique') }} — {{ $shop->active_translation?->name ?? $shop->code }} - {{ __('Emplacements') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Emplacements')])

    @include('v1.backend.pages.products.shops.partials._show-start', ['shop' => $shop])

        @include('v1.backend.pages.products.shop-locations.partials._index-table', [
            'locations' => $locations,
        ])

    @include('v1.backend.pages.products.shops.partials._show-end', ['shop' => $shop])

@endsection