@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Modifier une entreprise') }} — <code>{{ $enterprise->active_translation?->name ?? '' }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Modifier une entreprise')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">
                        {{ __('Modifier') }} — <code>{{ $enterprise->active_translation?->name ?? '' }}</code>
                    </h5>
                    <a href="{{ route('backend.enterprises.index') }}" class="btn btn-secondary btn-sm">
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
                            <span class="step-label">{{ __('Traductions') }}</span>
                        </div>
                    </div>

                    <form id="edit-enterprise-form" action="{{ route('backend.enterprises.update', ['enterprise' => $enterprise->uuid]) }}" enctype="multipart/form-data" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- STEP 1 --}}
                        <div class="step-content" data-step-content="1">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="code" class="form-label">{{ __('Code') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" placeholder="acme, acme-benin..." value="{{ old('code', $enterprise->code) }}" maxlength="30" required />
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('Minuscules, chiffres et tirets. Identifiant technique (sous-domaine).') }}</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">{{ __('Statut') }} <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                        @foreach (\App\Enums\Enterprises\EnterpriseStatus::cases() as $status)
                                            <option value="{{ $status->value }}" {{ old('status', $enterprise->status?->value) === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            @php
                                $selectedDivisionId = old('division_id', $enterprise->division_id);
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
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" placeholder="contact@entreprise.com" value="{{ old('email', $enterprise->email) }}" maxlength="150" required />
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">{{ __('Téléphone') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="ex : +22997000001" value="{{ old('phone', $enterprise->phone) }}" maxlength="30" required />
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="website" class="form-label">{{ __('Site web') }}</label>
                                <input type="url" name="website" id="website" class="form-control @error('website') is-invalid @enderror" placeholder="ex : https://entreprise.com" value="{{ old('website', $enterprise->website) }}" maxlength="255" />
                                @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                        </div>

                        {{-- STEP 2 --}}
                        <div class="step-content d-none" data-step-content="2">

                            <ul class="nav nav-tabs mb-3">
                                @foreach ($langs as $index => $lang)
                                    <li class="nav-item">
                                        <a class="nav-link {{ $index === 0 ? 'active' : '' }}" data-bs-toggle="tab" href="#tab_lang_{{ $lang->code }}">
                                            {{ $lang->name }}
                                            @error('translations.' . $lang->code . '.name')
                                                <span class="text-danger ms-1">•</span>
                                            @enderror
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="tab-content">
                                @foreach ($langs as $index => $lang)
                                    <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="tab_lang_{{ $lang->code }}">

                                        <input type="hidden" name="translations[{{ $lang->code }}][lang_id]" value="{{ $lang->id }}" />

                                        <div class="mb-3">
                                            <label for="name_{{ $lang->code }}" class="form-label">{{ __('Nom') }} <span class="text-danger">*</span> <span class="text-muted">({{ $lang->name }})</span></label>
                                            <input type="text" name="translations[{{ $lang->code }}][name]" id="name_{{ $lang->code }}" class="form-control @error('translations.' . $lang->code . '.name') is-invalid @enderror" value="{{ old('translations.' . $lang->code . '.name', getTranslation($enterprise, $lang->id)?->name ?? '') }}" maxlength="150" required />
                                            @error('translations.' . $lang->code . '.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            <small class="text-muted">{{ __('Le slug sera généré automatiquement.') }}</small>
                                        </div>

                                        <div class="mb-3">
                                            <label for="description_{{ $lang->code }}" class="form-label">{{ __('Description') }} <span class="text-danger">*</span> <span class="text-muted">({{ $lang->name }})</span></label>
                                            <textarea name="translations[{{ $lang->code }}][description]" id="description_{{ $lang->code }}" class="form-control @error('translations.' . $lang->code . '.description') is-invalid @enderror" rows="4" required>{{ old('translations.' . $lang->code . '.description', getTranslation($enterprise, $lang->id)?->description ?? '') }}</textarea>
                                            @error('translations.' . $lang->code . '.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>

                                    </div>
                                @endforeach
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
                                <button type="submit" class="btn btn-success" id="btn-submit">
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
    @include('v1.backend.layouts.partials._stepper-script', ['formId' => 'edit-enterprise-form'])
    @include('v1.backend.layouts.partials._country-division-filter-script')
@endpush

@push('styles')
    <style>
        .step-item { display: flex; align-items: center; gap: 8px; opacity: 0.4; }
        .step-item.active, .step-item.done { opacity: 1; }
        .step-badge { width: 30px; height: 30px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 13px; }
        .step-item.active .step-badge { background: #0c0c0c; color: #fff; }
        .step-item.done .step-badge { background: green; color: #fff; }
        .step-divider { flex: 1; height: 2px; background: #e9ecef; min-width: 40px; }
        .step-label { font-size: 13px; font-weight: 500; white-space: nowrap; }
    </style>
@endpush