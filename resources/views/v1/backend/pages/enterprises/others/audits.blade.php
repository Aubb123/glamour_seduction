@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail de l\'entreprise') }} — {{ $enterprise->active_translation?->name ?? '' }} - {{ __('Audits') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Audits')])

    @include('v1.backend.pages.enterprises.partials._show-start', ['enterprise' => $enterprise])

        @include('v1.backend.pages.audits.partials._index-table', ['audits' => $audits])

    @include('v1.backend.pages.enterprises.partials._show-end', ['enterprise' => $enterprise])

@endsection