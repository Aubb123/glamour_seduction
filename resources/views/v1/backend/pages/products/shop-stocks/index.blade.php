@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Stocks par boutique') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Stocks par boutique')])

    @include('v1.backend.pages.products.shop-stocks.partials._index-table', [
        'stocks' => $stocks
    ])

@endsection