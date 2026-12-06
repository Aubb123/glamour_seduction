@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail du moyen de paiement') }} — {{ $paymentMethod->active_translation?->name ?? '' }} - {{ __('Audits') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Audits')])

    @include('v1.backend.pages.payments.methods.partials._show-start', ['paymentMethod' => $paymentMethod])

        @include('v1.backend.pages.audits.partials._index-table', ['audits' => $audits])

    @include('v1.backend.pages.payments.methods.partials._show-end', ['paymentMethod' => $paymentMethod])

@endsection