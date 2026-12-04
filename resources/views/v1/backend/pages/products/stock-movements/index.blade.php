@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Mouvements de stock') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Mouvements de stock')])

    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ __('Mouvements de stock') }}</h5>
                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            {{ __('Actions') }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end text-nowrap">
                            @include('v1.backend.layouts.partials._card_actions_menu', [
                                'actions' => [
                                    ['label' => __('Nouveau mouvement'), 'icon' => 'bx bx-plus', 'route' => 'backend.product-stock-movements.create'],
                                    ['label' => __('Liste des mouvements'), 'icon' => 'bx bx-list-ul', 'route' => 'backend.product-stock-movements.index'],
                                ]
                            ])
                        </ul>
                    </div>
                </div>

                <div class="card-body">

                    {{-- Filtres --}}
                    <form method="GET" action="{{ route('backend.product-stock-movements.index') }}" class="row g-2 mb-3">
                        <div class="col-md-4">
                            <select name="variant_id" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('Toutes les variantes') }}</option>
                                @foreach ($variants as $variant)
                                    <option value="{{ $variant->id }}" {{ request('variant_id') == $variant->id ? 'selected' : '' }}>
                                        {{ $variant->sku }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('Tous les entrepôts') }}</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->active_translation?->name ?? $warehouse->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="location_id" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('Tous les emplacements') }}</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" {{ request('location_id') == $location->id ? 'selected' : '' }}>
                                        {{ $location->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-centered text-nowrap" id="product-stock-movements-table">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">{{ __('Date') }}</th>
                                    <th scope="col">{{ __('Type') }}</th>
                                    <th scope="col">{{ __('Variante') }}</th>
                            @forelse ($movements as $movement)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-muted">@formatDate($movement->created_at, 'D MMMM YYYY - HH:mm:ss')</td>
                                        <td>
                                            <span class="{{ $movement->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                                {{ $movement->type?->label() ?? '—' }}
                                            </span>
                                        </td>
                                        <td class="fw-bold">{{ $movement->variant?->sku ?? '—' }}</td>
                                        <td>{{ $movement->warehouse?->active_translation?->name ?? $movement->warehouse?->code ?? '—' }}</td>
                                        <td>{{ $movement->location?->code ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $movement->quantity_delta >= 0 ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                                {{ $movement->quantity_delta >= 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                                            </span>
                                        </td>
                                        <td>{{ $movement->reference ?? '—' }}</td>
                                        <td>{{ $movement->user?->first_name ?? '—' }}</td>
                                        <td>
                                            <a href="{{ route('backend.product-stock-movements.show', ['productStockMovement' => $movement->uuid]) }}" class="btn btn-sm btn-light" title="{{ __('Voir') }}">
                                                <i class="bx bx-show"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-5">
                                            <i class="bx bx-archive fs-3 d-block mb-2"></i>
                                            {{ __('Aucun mouvement trouvé.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
                                    <th scope="col">{{ __('Entrepôt') }}</th>
                                    <th scope="col">{{ __('Emplacement') }}</th>
                                    <th scope="col">{{ __('Quantité') }}</th>
                                    <th scope="col">{{ __('Référence') }}</th>
                                    <th scope="col">{{ __('Auteur') }}</th>
                                    <th scope="col">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>