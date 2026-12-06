@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail de l\'entreprise') }} — {{ $enterprise->active_translation?->name ?? '' }} - {{ __('Journal d\'activité') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Journal d\'activité')])

    @include('v1.backend.pages.enterprises.partials._show-start', ['enterprise' => $enterprise])

        @include('v1.backend.pages.activity-logs.partials._index-table', ['logs' => $logs])

    @include('v1.backend.pages.enterprises.partials._show-end', ['enterprise' => $enterprise])

@endsection