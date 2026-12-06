@extends('v1.backend.layouts.app')

@section('title') {{ __('Moyens de paiement') }} @endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Moyens de paiement')])

    @include('v1.backend.pages.payments.methods.partials._index-table', [
        'paymentMethods' => $paymentMethods
    ])

@endsection