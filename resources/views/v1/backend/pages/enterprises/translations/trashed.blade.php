@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Corbeille des traductions') }} — <code>{{ $enterprise->active_translation?->name ?? '' }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Corbeille des traductions')])

    @include('v1.backend.pages.enterprises.partials._trashed-table-translations', [
        'enterpriseTranslations' => $trashedTranslations,
        'enterprise'             => $enterprise
    ])

@endsection