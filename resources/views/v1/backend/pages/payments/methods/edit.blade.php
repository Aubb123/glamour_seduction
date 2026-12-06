@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Modifier un moyen de paiement') }} — <code>{{ $paymentMethod->active_translation?->name ?? '' }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Modifier un moyen de paiement')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">
                        {{ __('Modifier') }} — <code>{{ $paymentMethod->active_translation?->name ?? '' }}</code>
                    </h5>
                    <a href="{{ route('backend.payment-methods.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">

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

                    <form id="edit-payment-method-form" action="{{ route('backend.payment-methods.update', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="step-content" data-step-content="1">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="code" class="form-label">{{ __('Code') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" placeholder="cash, fedapay, kkiapay..." value="{{ old('code', $paymentMethod->code) }}" required />
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('Minuscules, chiffres et tirets. Sert d\'identifiant technique.') }}</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">{{ __('Type') }} <span class="text-danger">*</span></label>
                                    <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" onchange="toggleGatewayFields()" required>
                                        @foreach (\App\Enums\Payments\Methods\PaymentMethodType::cases() as $type)
                                            <option value="{{ $type->value }}" {{ old('type', $paymentMethod->type?->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3" id="driver-wrapper">
                                    <label for="driver" class="form-label">{{ __('Driver') }} <span class="text-danger" id="driver-required" style="display:none;">*</span></label>
                                    <select name="driver" id="driver" class="form-select @error('driver') is-invalid @enderror">
                                        <option value="">{{ __('— Aucun —') }}</option>
                                        @foreach ($drivers as $driver)
                                            <option value="{{ $driver->value }}" {{ old('driver', $paymentMethod->driver?->value) === $driver->value ? 'selected' : '' }}>{{ $driver->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('driver') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('Requis uniquement pour un paiement en ligne.') }}</small>
                                </div>

                                <div class="col-md-6 mb-3" id="mode-wrapper">
                                    <label for="mode" class="form-label">{{ __('Mode') }}</label>
                                    <select name="mode" id="mode" class="form-select @error('mode') is-invalid @enderror">
                                        @foreach (\App\Enums\Payments\Methods\PaymentMethodMode::cases() as $mode)
                                            <option value="{{ $mode->value }}" {{ old('mode', $paymentMethod->mode?->value) === $mode->value ? 'selected' : '' }}>{{ $mode->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('mode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3" id="key-public-wrapper">
                                <label for="key_public" class="form-label">{{ __('Clé publique') }} <span class="text-danger" id="key-public-required" style="display:none;">*</span></label>
                                <input type="text" name="key_public" id="key_public" class="form-control @error('key_public') is-invalid @enderror" placeholder="pk_..." value="{{ old('key_public', $paymentMethod->key_public) }}" />
                                @error('key_public') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">{{ __('Clé publique uniquement. Ne jamais saisir de secret ici.') }}</small>
                            </div>

                            <div class="mb-3">
                                <label for="others" class="form-label">{{ __('Configuration (JSON)') }}</label>
                                <textarea name="others" id="others" class="form-control @error('others') is-invalid @enderror" rows="4" placeholder='{ "callback_url": "https://...", "currency": "XOF" }'>{{ old('others', $paymentMethod->others ? json_encode($paymentMethod->others, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                                @error('others') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">{{ __('Options non sensibles uniquement (URL de callback, devise...). Aucun secret.') }}</small>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label">{{ __('Statut') }}</label>
                                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
                                    @foreach (\App\Enums\Payments\Methods\PaymentMethodStatus::cases() as $status)
                                        <option value="{{ $status->value }}" {{ old('status', $paymentMethod->status?->value) === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                        </div>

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
                                            <input type="text" name="translations[{{ $lang->code }}][name]" id="name_{{ $lang->code }}" class="form-control @error('translations.' . $lang->code . '.name') is-invalid @enderror" value="{{ old('translations.' . $lang->code . '.name', getTranslation($paymentMethod, $lang->id)?->name ?? '') }}" required />
                                            @error('translations.' . $lang->code . '.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            <small class="text-muted">{{ __('Le slug sera généré automatiquement.') }}</small>
                                        </div>

                                        <div class="mb-3">
                                            <label for="description_{{ $lang->code }}" class="form-label">{{ __('Description') }} <span class="text-muted">({{ $lang->name }})</span></label>
                                            <textarea name="translations[{{ $lang->code }}][description]" id="description_{{ $lang->code }}" class="form-control @error('translations.' . $lang->code . '.description') is-invalid @enderror" rows="4" required>{{ old('translations.' . $lang->code . '.description', getTranslation($paymentMethod, $lang->id)?->description ?? '') }}</textarea>
                                            @error('translations.' . $lang->code . '.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>

                                    </div>
                                @endforeach
                            </div>

                        </div>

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

@push('scripts')
    @include('v1.backend.layouts.partials._stepper-script', ['formId' => 'edit-payment-method-form'])

<script>
    (function () {
        const typeSelect = document.getElementById('type');
        const driverWrapper = document.getElementById('driver-wrapper');
        const modeWrapper = document.getElementById('mode-wrapper');
        const keyPublicWrapper = document.getElementById('key-public-wrapper');
        const driverSelect = document.getElementById('driver');
        const keyPublicInput = document.getElementById('key_public');
        const driverRequired = document.getElementById('driver-required');
        const keyPublicRequired = document.getElementById('key-public-required');
        const others = document.getElementById('others');
        const form = document.getElementById('edit-payment-method-form');

        function toggleGatewayFields() {
            const online = typeSelect.value === 'online';
            driverWrapper.classList.toggle('d-none', !online);
            keyPublicWrapper.classList.toggle('d-none', !online);
            driverSelect.disabled = !online;
            keyPublicInput.disabled = !online;
            driverSelect.required = online;
            keyPublicInput.required = online;
            driverRequired.style.display = online ? 'inline' : 'none';
            keyPublicRequired.style.display = online ? 'inline' : 'none';
            modeWrapper.classList.toggle('d-none', !online);
        }

        window.toggleGatewayFields = toggleGatewayFields;

        typeSelect.addEventListener('change', toggleGatewayFields);
        toggleGatewayFields();

        form.addEventListener('submit', function (event) {
            const raw = (others.value || '').trim();
            if (raw === '') return;
            try {
                JSON.parse(raw);
            } catch (e) {
                event.preventDefault();
                others.classList.add('is-invalid');
                others.focus();
                alert({{ Js::from(__('Configuration JSON invalide.')) }});
            }
        });
    })();
</script>
@endpush