@extends('v1.backend.layouts.app')

@section('title')
    {{ __('Modifier un document') }} — {{ $supplier->display_name }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __('Modifier un document')])

    <div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">{{ __('Modifier un document') }} — {{ $supplier->display_name }}</h5>
                    <a href="{{ route('backend.product-supplier-documents.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>
                </div>

                <div class="card-body">

                    @include('v1.backend.pages.products.suppliers.documents.partials._parent-supplier', ['supplier' => $supplier])

                    {{-- Stepper Nav --}}
                    <div class="d-flex align-items-center mb-4 gap-3">
                        <div class="step-item active" data-step="1">
                            <span class="step-badge">1</span>
                            <span class="step-label">{{ __('Informations générales') }}</span>
                        </div>
                        <div class="step-divider"></div>
                        <div class="step-item" data-step="2">
                            <span class="step-badge">2</span>
                            <span class="step-label">{{ __('Fichiers') }}</span>
                        </div>
                    </div>

                    <form id="edit-supplier-document-form"
                          action="{{ route('backend.product-supplier-documents.update', ['productSupplierDocument' => $document->uuid]) }}"
                          enctype="multipart/form-data"
                          method="POST">
                        @csrf
                        @method('PUT')

                        {{-- STEP 1 : Informations générales --}}
                        <div class="step-content" data-step-content="1">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">{{ __('Type') }} <span class="text-danger">*</span></label>
                                    <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                        @foreach (\App\Enums\Products\Suppliers\ProductSupplierDocumentType::cases() as $type)
                                            <option value="{{ $type->value }}" {{ old('type', $document->type?->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="number" class="form-label">{{ __('Numéro') }}</label>
                                    <input type="text" name="number" id="number" class="form-control @error('number') is-invalid @enderror" placeholder="ex : 3000123456" value="{{ old('number', $document->number) }}" maxlength="100" />
                                    <small class="text-muted">{{ __('Numéro unique par fournisseur (facultatif).') }}</small>
                                    @error('number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="issued_at" class="form-label">{{ __('Date de délivrance') }}</label>
                                    <input type="date" name="issued_at" id="issued_at" class="form-control @error('issued_at') is-invalid @enderror" value="{{ old('issued_at', $document->issued_at?->format('Y-m-d')) }}" />
                                    @error('issued_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="expires_at" class="form-label">{{ __('Date d\'expiration') }}</label>
                                    <input type="date" name="expires_at" id="expires_at" class="form-control @error('expires_at') is-invalid @enderror" value="{{ old('expires_at', $document->expires_at?->format('Y-m-d')) }}" />
                                    @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label for="notes" class="form-label">{{ __('Notes internes') }}</label>
                                    <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" maxlength="{{ (int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale()) }}">{{ old('notes', $document->notes) }}</textarea>
                                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- STEP 2 : Fichiers --}}
                        <div class="step-content d-none" data-step-content="2">
                            @include('v1.backend.layouts.partials._multi-file-upload-preview', [
                                'form_label' => __('Ajouter des fichiers'),
                                'format_accept' => __('Formats acceptés : PDF, JPG, PNG, WEBP. Les fichiers existants sont conservés.'),
                                'entity' => $document,
                                'cloudPlatformRequired' => false,
                                'fileRequired' => false,
                            ])
                        </div>

                        {{-- Navigation --}}
                        <div class="d-flex mt-4 gap-2">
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
    @include('v1.backend.layouts.partials._stepper-script', ['formId' => 'edit-supplier-document-form'])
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