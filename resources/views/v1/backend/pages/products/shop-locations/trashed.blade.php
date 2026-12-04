@extends('v1.backend.layouts.app')

@section('title', __('Emplacements de boutique - Corbeille'))

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Emplacements de boutique - Corbeille')])

    @include('v1.backend.pages.products.shop-locations.partials._index-table', [
        'locations' => $locations
    ])

@endsection