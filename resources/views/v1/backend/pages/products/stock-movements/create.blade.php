@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Nouveau mouvement de stock') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Nouveau mouvement de stock')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ __('Nouveau mouvement de stock') }}</h5>
                    <a href="{{ route('backend.product-stock-movements.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">

                    <form id="create-stock-movement-form" action="{{ route('backend.product-stock-movements.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="type" class="form-label">{{ __('Type de mouvement') }} <span class="text-danger">*</span></label>
                                <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                    @foreach (\App\Enums\Products\Stocks\ProductStockMovementType::cases() as $type)
                                        <option value="{{ $type->value }}" {{ old('type', 'receipt') === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="product_variant_id" class="form-label">{{ __('Variante') }} <span class="text-danger">*</span></label>
                                <select name="product_variant_id" id="product_variant_id" class="form-select @error('product_variant_id') is-invalid @enderror" required>
                                    <option value="">{{ __('Sélectionner une variante') }}</option>
                                    @foreach ($variants as $variant)
                                        <option value="{{ $variant->id }}" {{ old('product_variant_id') == $variant->id ? 'selected' : '' }}>
                                            {{ $variant->sku }} — {{ $variant->product?->active_translation?->name ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('product_variant_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3" id="warehouse-field">
                                <label for="warehouse_id" class="form-label">{{ __('Entrepôt') }} <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select @error('warehouse_id') is-invalid @enderror">
                                    <option value="">{{ __('Sélectionner un entrepôt') }}</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" data-mode="{{ $warehouse->stock_tracking_mode?->value }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->active_translation?->name ?? $warehouse->code }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3" id="location-field">
                                <label for="location_id" class="form-label">{{ __('Emplacement') }}</label>
                                <select name="location_id" id="location_id" class="form-select @error('location_id') is-invalid @enderror">
                                    <option value="">{{ __('Aucun (suivi global par entrepôt)') }}</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" data-warehouse="{{ $location->warehouse_id }}" {{ old('location_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->code }} — {{ $location->warehouse?->active_translation?->name ?? $location->warehouse?->code ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">{{ __('Renseigné uniquement pour un entrepôt en mode « location ».') }}</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3 d-none" id="source-warehouse-field">
                                <label for="source_warehouse_id" class="form-label">{{ __('Entrepôt source') }} <span class="text-danger">*</span></label>
                                <select name="source_warehouse_id" id="source_warehouse_id" class="form-select @error('source_warehouse_id') is-invalid @enderror">
                                    <option value="">{{ __('Sélectionner') }}</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" data-mode="{{ $warehouse->stock_tracking_mode?->value }}" {{ old('source_warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->active_translation?->name ?? $warehouse->code }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('source_warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3 d-none" id="destination-warehouse-field">
                                <label for="destination_warehouse_id" class="form-label">{{ __('Entrepôt destination') }} <span class="text-danger">*</span></label>
                                <select name="destination_warehouse_id" id="destination_warehouse_id" class="form-select @error('destination_warehouse_id') is-invalid @enderror">
                                    <option value="">{{ __('Sélectionner') }}</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" data-mode="{{ $warehouse->stock_tracking_mode?->value }}" {{ old('destination_warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->active_translation?->name ?? $warehouse->code }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('destination_warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3 d-none" id="source-location-field">
                                <label for="source_location_id" class="form-label">{{ __('Emplacement source') }}</label>
                                <select name="source_location_id" id="source_location_id" class="form-select @error('source_location_id') is-invalid @enderror">
                                    <option value="">{{ __('Aucun (suivi global)') }}</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" data-warehouse="{{ $location->warehouse_id }}" {{ old('source_location_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->code }} — {{ $location->warehouse?->active_translation?->name ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('source_location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3 d-none" id="destination-location-field">
                                <label for="destination_location_id" class="form-label">{{ __('Emplacement destination') }}</label>
                                <select name="destination_location_id" id="destination_location_id" class="form-select @error('destination_location_id') is-invalid @enderror">
                                    <option value="">{{ __('Aucun (suivi global)') }}</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" data-warehouse="{{ $location->warehouse_id }}" {{ old('destination_location_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->code }} — {{ $location->warehouse?->active_translation?->name ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('destination_location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3" id="quantity-field">
                                <label for="quantity" class="form-label">{{ __('Quantité') }} <span class="text-danger">*</span></label>
                                <input type="number" step="1" min="1" name="quantity" id="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" />
                                @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3 d-none" id="quantity-delta-field">
                                <label for="quantity_delta" class="form-label">{{ __('Variation signée') }} <span class="text-danger">*</span></label>
                                <input type="number" step="1" name="quantity_delta" id="quantity_delta" class="form-control @error('quantity_delta') is-invalid @enderror" value="{{ old('quantity_delta') }}" placeholder="ex : +5 ou -3" />
                                @error('quantity_delta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">{{ __('Positif pour augmenter, négatif pour diminuer.') }}</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="reference" class="form-label">{{ __('Référence') }}</label>
                                <input type="text" name="reference" id="reference" class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference') }}" maxlength="100" />
                                @error('reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label for="notes" class="form-label">{{ __('Notes') }}</label>
                                <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" rows="3">{{ old('notes') }}</textarea>
                                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-success">
                                <i class="bx bx-save me-1"></i> {{ __('Enregistrer') }}
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const typeSelect = document.getElementById('type');

        function toggleFields() {
            const type = typeSelect.value;
            const isTransfer = type === 'transfer';
            const isAdjustment = type === 'adjustment';

            document.getElementById('warehouse-field').classList.toggle('d-none', isTransfer);
            document.getElementById('location-field').classList.toggle('d-none', isTransfer);
            document.getElementById('quantity-field').classList.toggle('d-none', isTransfer || isAdjustment);
            document.getElementById('quantity-delta-field').classList.toggle('d-none', !isAdjustment);

            document.getElementById('source-warehouse-field').classList.toggle('d-none', !isTransfer);
            document.getElementById('destination-warehouse-field').classList.toggle('d-none', !isTransfer);
            document.getElementById('source-location-field').classList.toggle('d-none', !isTransfer);
            document.getElementById('destination-location-field').classList.toggle('d-none', !isTransfer);
        }

        typeSelect.addEventListener('change', toggleFields);
        toggleFields();
    });
</script>
@endpush
                        </div>