@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail de l\'emplacement') }} — {{ $location->code }} - {{ __('Journal d\'activité') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __("Journal d'activité")])

    @include('v1.backend.pages.products.shop-locations.partials._show-start', ['location' => $location])

        @include('v1.backend.pages.activity-logs.partials._index-table', ['logs' => $logs])

    @include('v1.backend.pages.products.shop-locations.partials._show-end', ['location' => $location])

@endsection