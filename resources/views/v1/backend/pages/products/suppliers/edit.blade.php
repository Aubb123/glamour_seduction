@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Modifier un fournisseur') }} — <code>{{ $supplier->display_name }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Modifier un fournisseur')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">
                        {{ __('Modifier') }} — <code>{{ $supplier->code }}</code>
                    </h5>
                    <a href="{{ route('backend.product-suppliers.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">

                    {{-- Stepper Nav --}}
                    <div class="d-flex align-items-center mb-4 gap-3">
                        <div class="step-item" data-step="1">
                            <span class="step-badge">1</span>
                            <span class="step-label">{{ __('Informations générales') }}</span>
                        </div>
                        <div class="step-divider"></div>
                        <div class="step-item" data-step="2">
                            <span class="step-badge">2</span>
                            <span class="step-label">{{ __('Localisation & contact') }}</span>
                        </div>
                        <div class="step-divider"></div>
                        <div class="step-item" data-step="3">
                            <span class="step-badge">3</span>
                            <span class="step-label">{{ __('Notes & informations') }}</span>
                        </div>
                    </div>

                    <form id="edit-supplier-form"
                          action="{{ route('backend.product-suppliers.update', ['productSupplier' => $supplier->uuid]) }}"
                          enctype="multipart/form-data"
                          method="POST">
                        @csrf
                        @method('PUT')

                        {{-- STEP 1 --}}
                        <div class="step-content" data-step-content="1">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">{{ __('Type') }} <span class="text-danger">*</span></label>
                                    <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                        @foreach (\App\Enums\Products\Suppliers\ProductSupplierType::cases() as $type)
                                            <option value="{{ $type->value }}" {{ old('type', $supplier->type?->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label d-block">{{ __('Code') }}</label>
                                    <input type="text" class="form-control" value="{{ $supplier->code }}" readonly disabled />
                                    <small class="text-muted">{{ __('Le code ne peut plus être modifié après la création.') }}</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="company_name" class="form-label">{{ __('Nom de l\'entreprise') }}</label>
                                    <input type="text" name="company_name" id="company_name" class="form-control @error('company_name') is-invalid @enderror" placeholder="ex : SODIEX SARL" value="{{ old('company_name', $supplier->company_name) }}" maxlength="255" />
                                    <small class="text-muted">{{ __('Obligatoire lorsque le type est « entreprise ».') }}</small>
                                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="contact_name" class="form-label">{{ __('Personne à contacter') }}</label>
                                    <input type="text" name="contact_name" id="contact_name" class="form-control @error('contact_name') is-invalid @enderror" placeholder="ex : Jean Adjovi" value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="255" />
                                    @error('contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="currency_id" class="form-label">{{ __('Devise de facturation') }}</label>
                                    <select name="currency_id" id="currency_id" class="form-select @error('currency_id') is-invalid @enderror">
                                        <option value="">{{ __('Aucune') }}</option>
                                        @foreach ($currencies as $currency)
                                            <option value="{{ $currency->id }}" {{ (string) old('currency_id', $supplier->currency_id) === (string) $currency->id ? 'selected' : '' }}>
                                                {{ $currency->display_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">{{ __('Facultatif. Devise habituelle de facturation du fournisseur.') }}</small>
                                    @error('currency_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">{{ __('Statut') }} <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                        <option value="active" {{ old('status', $supplier->status?->value) === 'active' ? 'selected' : '' }}>{{ __('Actif') }}</option>
                                        <option value="inactive" {{ old('status', $supplier->status?->value ?? 'inactive') === 'inactive' ? 'selected' : '' }}>{{ __('Inactif') }}</option>
                                    </select>
                                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="default_lead_time_days" class="form-label">{{ __('Délai de livraison habituel (jours)') }}</label>
                                    <input type="number" name="default_lead_time_days" id="default_lead_time_days" class="form-control @error('default_lead_time_days') is-invalid @enderror" placeholder="ex : 7" value="{{ old('default_lead_time_days', $supplier->default_lead_time_days) }}" min="0" />
                                    @error('default_lead_time_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                        </div>

                        {{-- STEP 2 --}}
                        <div class="step-content d-none" data-step-content="2">

                            @php
                                $selectedDivisionId = old('division_id', $supplier->division_id);
                                $selectedCountryId = $divisions->firstWhere('id', $selectedDivisionId)?->country_id;
                            @endphp

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="country_id" class="form-label">{{ __('Pays') }}</label>
                                    <select id="country_id" class="form-select" name="country_id">
                                        <option value="">{{ __('Sélectionner un pays') }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->id }}" {{ (int) $selectedCountryId === (int) $country->id ? 'selected' : '' }}>
                                                {{ $country->active_translation?->name ?? $country->code }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">{{ __('Sélectionnez un pays pour afficher ses divisions.') }}</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="division_id" class="form-label">{{ __('Division') }} <span class="text-danger">*</span></label>
                                    <select name="division_id" id="division_id" class="form-select @error('division_id') is-invalid @enderror" data-no-choices
                                            data-divisions="{{ json_encode($divisions->filter(fn ($d) => $d->children_count === 0)->map(fn ($d) => ['id' => $d->id, 'country' => $d->country_id, 'name' => $d->active_translation?->name ?? $d->uuid])->values(), JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                                        <option value="">{{ __('Sélectionner une division') }}</option>
                                        @if ($selectedCountryId)
                                            @foreach ($divisions as $division)
                                                @if ((int) $division->country_id === (int) $selectedCountryId && $division->children_count === 0)
                                                    <option value="{{ $division->id }}" data-country="{{ $division->country_id }}" data-has-children="0" {{ (string) $selectedDivisionId === (string) $division->id ? 'selected' : '' }}>
                                                        {{ $division->active_translation?->name ?? $division->uuid }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('division_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="city" class="form-label">{{ __('Ville') }}</label>
                                    <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $supplier->city) }}" maxlength="150" />
                                    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label for="address" class="form-label">{{ __('Adresse') }}</label>
                                    <input type="text" name="address" id="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $supplier->address) }}" maxlength="255" />
                                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="latitude" class="form-label">{{ __('Latitude') }}</label>
                                    <input type="number" step="0.0000001" min="-90" max="90" name="latitude" id="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ old('latitude', $supplier->latitude) }}" />
                                    @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="longitude" class="form-label">{{ __('Longitude') }}</label>
                                    <input type="number" step="0.0000001" min="-180" max="180" name="longitude" id="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ old('longitude', $supplier->longitude) }}" />
                                    @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">{{ __('Téléphone principal') }}</label>
                                    <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $supplier->phone) }}" maxlength="30" />
                                    <small class="text-muted">{{ __('Peut être un numéro WhatsApp du Bénin.') }}</small>
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="phone_secondary" class="form-label">{{ __('Téléphone secondaire') }}</label>
                                    <input type="text" name="phone_secondary" id="phone_secondary" class="form-control @error('phone_secondary') is-invalid @enderror" value="{{ old('phone_secondary', $supplier->phone_secondary) }}" maxlength="30" />
                                    @error('phone_secondary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">{{ __('Email') }}</label>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $supplier->email) }}" maxlength="150" />
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="website" class="form-label">{{ __('Site web') }}</label>
                                    <input type="url" name="website" id="website" class="form-control @error('website') is-invalid @enderror" value="{{ old('website', $supplier->website) }}" maxlength="255" />
                                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                        </div>

                        {{-- STEP 3 --}}
                        <div class="step-content d-none" data-step-content="3">

                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="notes" class="form-label">{{ __('Notes internes') }}</label>
                                    <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" maxlength="{{ (int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale()) }}">{{ old('notes', $supplier->notes) }}</textarea>
                                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label for="additional_info" class="form-label">{{ __('Informations additionnelles (JSON)') }}</label>
                                    <textarea name="additional_info" id="additional_info" class="form-control @error('additional_info') is-invalid @enderror" rows="5" placeholder='{ "banque": "BOA", "rib": "00123" }'>{{ old('additional_info', $supplier->additional_info ? json_encode($supplier->additional_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                                    <small class="text-muted">{{ __('Facultatif. Format JSON valide (informations bancaires, contacts multiples, etc.).') }}</small>
                                    @error('additional_info') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                        </div>


                        {{-- Boutons navigation --}}
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-secondary d-none" id="btn-prev">
                                <i class="bx bx-arrow-back me-1"></i> {{ __('Précédent') }}
                            </button>
                            <div class="ms-auto d-flex gap-2">
                                <button type="button" class="btn btn-primary" id="btn-next">
                                    {{ __('Suivant') }} <i class="bx bx-right-arrow-alt ms-1"></i>
                                </button>
                                <button type="submit" class="btn btn-success d-none" id="btn-submit">
                                    <i class="bx bx-save me-1"></i> {{ __('Mettre à jour') }}
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    @include('v1.backend.layouts.partials._stepper-script', ['formId' => 'edit-supplier-form'])
    @include('v1.backend.layouts.partials._country-division-filter-script')
@endpush

@push('styles')
<style>
    .step-item {
        display: flex;
        align-items: center;
        gap: 8px;
        opacity: 0.4;
    }
    .step-item.active, .step-item.done { opacity: 1; }
    .step-badge {
        width: 30px; height: 30px;
        border-radius: 50%;
        background: #e9ecef;
        display: flex; align-items: center; justify-content: center;
        font-weight: 600; font-size: 13px;
    }
    .step-item.active .step-badge { background: #0c0c0c; color: #fff; }
    .step-item.done .step-badge   { background: green; color: #fff; }
    .step-divider {
        flex: 1; height: 2px;
        background: #e9ecef;
        min-width: 40px;
    }
    .step-label { font-size: 13px; font-weight: 500; white-space: nowrap; }
</style>
@endpush