<div class="row">
    <div class="col-sm-12">
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="card-title mb-0">
                    {{ __('Document') }} — <code>{{ $document->type?->label() ?? $document->type }}</code>
                </h5>

                <div class="hstack gap-2 flex-wrap">

                    <a href="{{ route('backend.product-supplier-documents.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                    </a>

                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bx bx-cog me-1"></i> {{ __('Actions') }}
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end" style="min-width: 13rem;">

                            <li>
                                <a href="{{ route('backend.product-supplier-documents.edit', ['productSupplierDocument' => $document->uuid]) }}" class="dropdown-item">
                                    <i class="bx bx-edit me-2 text-primary"></i> {{ __('Modifier') }}
                                </a>
                            </li>

                            @if (! $document->is_verified)
                                <li>
                                    <form action="{{ route('backend.product-supplier-documents.verify', ['productSupplierDocument' => $document->uuid]) }}" method="POST" id="verify-form-{{ $document->uuid }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" class="dropdown-item" onclick="confirmAction('verify-form-{{ $document->uuid }}', '{{ __('Marquer ce document comme vérifié ?') }}', 'Vérifier', 'success')">
                                            <i class="bx bx-check-shield me-2 text-success"></i> {{ __('Marquer comme vérifié') }}
                                        </button>
                                    </form>
                                </li>
                            @endif

                            <li><hr class="dropdown-divider"></li>

                            <li>
                                <form action="{{ route('backend.product-supplier-documents.destroy', ['productSupplierDocument' => $document->uuid]) }}" method="POST" id="delete-form-{{ $document->uuid }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="dropdown-item" onclick="confirmAction('delete-form-{{ $document->uuid }}', '{{ __('Supprimer ce document ?') }}', 'Supprimer', 'warning')">
                                        <i class="bx bx-trash me-2 text-danger"></i> {{ __('Supprimer') }}
                                    </button>
                                </form>
                            </li>

                        </ul>
                    </div>
                </div>
            </div>

            <div class="card-body">
                @include('v1.backend.pages.products.suppliers.documents.partials._show-navigation', ['supplier' => $supplier, 'document' => $document])