@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail du moyen de paiement') }} — {{ $paymentMethod->active_translation?->name ?? '' }} - {{ __('Journal d\'activité') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Journal d\'activité')])

    @include('v1.backend.pages.payments.methods.partials._show-start', ['paymentMethod' => $paymentMethod])

        @include('v1.backend.pages.activity-logs.partials._index-table', ['logs' => $logs])

    @include('v1.backend.pages.payments.methods.partials._show-end', ['paymentMethod' => $paymentMethod])

@endsection