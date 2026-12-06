@extends('v1.backend.layouts.app')

@section('title') {{ __('Entreprises') }} @endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Entreprises')])

    @include('v1.backend.pages.enterprises.partials._index-table', [
        'enterprises' => $enterprises
    ])

@endsection