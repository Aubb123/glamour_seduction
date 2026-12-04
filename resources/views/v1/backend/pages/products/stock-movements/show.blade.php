@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Détail du mouvement') }} — <code>{{ $productStockMovement->variant?->sku ?? '' }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Détail du mouvement')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ __('Détail') }} — <code>{{ $productStockMovement->variant?->sku ?? '' }}</code></h5>
                    <a href="{{ route('backend.product-stock-movements.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Type') }}</div>
                        <div class="col-md-8">
                            <span class="{{ $productStockMovement->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                {{ $productStockMovement->type?->label() ?? '—' }}
                            </span>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Variante') }}</div>
                        <div class="col-md-8 fw-bold">{{ $productStockMovement->variant?->sku ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Entrepôt') }}</div>
                        <div class="col-md-8">{{ $productStockMovement->warehouse?->active_translation?->name ?? $productStockMovement->warehouse?->code ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Emplacement') }}</div>
                        <div class="col-md-8">{{ $productStockMovement->location?->code ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Quantité') }}</div>
                        <div class="col-md-8">
                            <span class="badge {{ $productStockMovement->quantity_delta >= 0 ? 'badge-soft-success' : 'badge-soft-danger' }} fs-6">
                                {{ $productStockMovement->quantity_delta >= 0 ? '+' : '' }}{{ $productStockMovement->quantity_delta }}
                            </span>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Référence') }}</div>
                        <div class="col-md-8">{{ $productStockMovement->reference ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Notes') }}</div>
                        <div class="col-md-8">{{ $productStockMovement->notes ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Auteur') }}</div>
                        <div class="col-md-8">{{ $productStockMovement->user?->first_name ?? '—' }}</div>
                    </div>
                    <hr class="my-2">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-muted fw-semibold">{{ __('Date') }}</div>
                        <div class="col-md-8">@formatDate($productStockMovement->created_at, 'D MMMM YYYY - HH:mm:ss')</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection