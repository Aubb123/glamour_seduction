@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Corbeille des traductions') }} — {{ $paymentMethod->active_translation?->name ?? '' }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Corbeille des traductions')])

    @include('v1.backend.pages.payments.methods.partials._trashed-table-translations', [
        'paymentMethodTranslations' => $trashedTranslations,
        'paymentMethod'             => $paymentMethod
    ])

@endsection