@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Créer un stock par emplacement') }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Créer un stock par emplacement')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ __('Créer un stock par emplacement') }}</h5>
                    <a href="{{ route('backend.product-shop-location-stocks.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">

                    @if ($locations->isEmpty())
                        <div class="alert alert-warning">
                            {{ __('Aucun emplacement dont la boutique est en mode « location » n\'est disponible. Configurez le mode de suivi du stock d\'une boutique avant de créer un stock par emplacement.') }}
                        </div>
                    @else

                        <form id="create-location-stock-form" action="{{ route('backend.product-shop-location-stocks.store') }}" method="POST">
                            @csrf

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="shop_location_id" class="form-label">{{ __('Emplacement') }} <span class="text-danger">*</span></label>
                                    <select name="shop_location_id" id="shop_location_id" class="form-select @error('shop_location_id') is-invalid @enderror" required>
                                        <option value="">{{ __('Sélectionner un emplacement') }}</option>
                                        @foreach ($locations as $location)
                                            <option value="{{ $location->id }}" {{ old('shop_location_id') == $location->id ? 'selected' : '' }}>
                                                {{ $location->code }} — {{ $location->shop?->active_translation?->name ?? $location->shop?->code ?? '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('shop_location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('Seuls les emplacements dont la boutique est en mode « location » sont listés.') }}</small>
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

                                <div class="col-md-6 mb-3">
                                    <label for="quantity" class="form-label">{{ __('Quantité') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="1" min="0" name="quantity" id="quantity" class="form-control @error('quantity') is-invalid @enderror" placeholder="0" value="{{ old('quantity', '0') }}" required />
                                    @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('La quantité ne peut pas être négative.') }}</small>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" class="btn btn-success">
                                    <i class="bx bx-save me-1"></i> {{ __('Enregistrer') }}
                                </button>
                            </div>

                        </form>

                    @endif

                </div>
            </div>
        </div>
    </div>

@endsection