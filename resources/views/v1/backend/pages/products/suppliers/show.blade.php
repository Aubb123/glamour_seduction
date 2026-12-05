@extends('v1.backend.layouts.app')

@section('title')
    {{ __("Détail du fournisseur") }} — <code>{{ $supplier->display_name }}</code>
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __("Détail du fournisseur")])

    @include('v1.backend.pages.products.suppliers.partials._show-start', ['supplier' => $supplier])

        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#tab_general">
                    <i class="bx bx-info-circle me-1"></i> {{ __('Informations générales') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab_meta">
                    <i class="bx bx-time-five me-1"></i> {{ __('Métadonnées') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab_documents">
                    <i class="bx bx-paperclip me-1"></i> {{ __('Documents') }}
                    <span class="badge bg-primary ms-1">{{ $supplier->documents_count ?? 0 }}</span>
                </a>
            </li>
        </ul>

        <div class="tab-content">

            {{-- Informations générales --}}
            <div class="tab-pane fade show active" id="tab_general">
                <div class="row g-4">

                    <div class="col-md-8">
                        <div class="card border h-100">
                            <div class="card-header bg-light py-2">
                                <h6 class="mb-0 fw-bold">
                                    <i class="bx bx-file me-2 text-primary"></i>{{ __('Détails') }}
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Code') }}</div>
                                    <div class="col-8"><code>{{ $supplier->code }}</code></div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Nom') }}</div>
                                    <div class="col-8 fw-bold">{{ $supplier->display_name }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Type') }}</div>
                                    <div class="col-8">
                                        <span class="{{ $supplier->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $supplier->type?->label() ?? '—' }}
                                        </span>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Nom de l\'entreprise') }}</div>
                                    <div class="col-8">{{ $supplier->company_name ?? '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Personne à contacter') }}</div>
                                    <div class="col-8">{{ $supplier->contact_name ?? '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Devise de facturation') }}</div>
                                    <div class="col-8">
                                        @if($supplier->currency)
                                            <a href="{{ route('backend.currencies.show', ['currency' => $supplier->currency->uuid, 'slug' => $supplier->currency->active_translation?->slug ?? 'null']) }}"
                                               class="badge badge-soft-info text-decoration-none">
                                                {{ $supplier->currency->display_name }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Délai de livraison habituel') }}</div>
                                    <div class="col-8">{{ $supplier->default_lead_time_days !== null ? $supplier->default_lead_time_days.' '. __('jours') : '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Ville') }}</div>
                                    <div class="col-8">{{ $supplier->city ?? '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Division') }}</div>
                                    <div class="col-8">
                                        @if($supplier->division)
                                            <a href="{{ route('backend.geodivisions.show', ['geoDivision' => $supplier->division->uuid, 'slug' => $supplier->division->active_translation?->slug ?? 'null']) }}" class="text-decoration-none">
                                                {{ $supplier->division->active_translation?->name ?? '—' }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Adresse') }}</div>
                                    <div class="col-8">{{ $supplier->address ?? '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Coordonnées GPS') }}</div>
                                    <div class="col-8">
                                        @if ($supplier->latitude !== null && $supplier->longitude !== null)
                                            <code>{{ $supplier->latitude }}, {{ $supplier->longitude }}</code>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-header bg-light py-2">
                                <h6 class="mb-0 fw-bold">
                                    <i class="bx bx-pulse me-2 text-primary"></i>{{ __('Statut') }}
                                </h6>
                            </div>
                            <div class="card-body d-flex flex-column gap-3">

                                <div class="d-flex align-items-center justify-content-between p-3 rounded"
                                        style="background: {{ $supplier->status === \App\Enums\Products\Suppliers\ProductSupplierStatus::Active ? '#e8f9f0' : '#fef0f0' }}">
                                    <div>
                                        <div class="fw-semibold">{{ __('Statut') }}</div>
                                        <small class="text-muted">
                                            {{ $supplier->status === \App\Enums\Products\Suppliers\ProductSupplierStatus::Active ? __('Fournisseur actif') : __('Fournisseur inactif') }}
                                        </small>
                                    </div>
                                    <span class="{{ $supplier->status?->badgeClass() ?? 'badge badge-soft-secondary' }} px-3 py-2">
                                        {{ $supplier->status?->label() ?? '—' }}
                                    </span>
                                </div>

                                <div class="p-3 rounded" style="background: #f5f7fa">
                                    <div class="fw-semibold mb-1">{{ __('Contact') }}</div>
                                    <div class="small text-muted">{{ $supplier->phone ?? '—' }}</div>
                                    <div class="small text-muted">{{ $supplier->phone_secondary ?? '—' }}</div>
                                    <div class="small text-muted">{{ $supplier->email ?? '—' }}</div>
                                    <div class="small text-muted">{{ $supplier->website ?? '—' }}</div>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>

                @if ($supplier->notes)
                    <div class="card border mt-4">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0 fw-bold"><i class="bx bx-note me-2 text-primary"></i>{{ __('Notes internes') }}</h6>
                        </div>
                        <div class="card-body">
                            {!! nl2br(e($supplier->notes)) !!}
                        </div>
                    </div>
                @endif

                @if (! empty($supplier->additional_info))
                    <div class="card border mt-4">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0 fw-bold"><i class="bx bx-code-curly me-2 text-primary"></i>{{ __('Informations additionnelles') }}</h6>
                        </div>
                        <div class="card-body">
                            <pre class="mb-0"><code>{{ json_encode($supplier->additional_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                        </div>
                    </div>
                @endif
            </div>


            {{-- Métadonnées --}}
            <div class="tab-pane fade" id="tab_meta">
                <div class="row g-4">
                    <div class="col-md-8">
                        <div class="card border">
                            <div class="card-header bg-light py-2">
                                <h6 class="mb-0 fw-bold">
                                    <i class="bx bx-data me-2 text-primary"></i>{{ __('Métadonnées') }}
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('UUID') }}</div>
                                    <div class="col-8"><code>{{ $supplier->uuid }}</code></div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Créé le') }}</div>
                                    <div class="col-8">@formatDate($supplier->created_at, 'D MMMM YYYY - HH:mm:ss')</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Modifié le') }}</div>
                                    <div class="col-8">@formatDate($supplier->updated_at, 'D MMMM YYYY - HH:mm:ss')</div>
                                </div>
                                <hr class="my-2">
                                <div class="row align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Supprimé le') }}</div>
                                    <div class="col-8">
                                        @if ($supplier->deleted_at)
                                            @formatDate($supplier->deleted_at, 'D MMMM YYYY - HH:mm:ss')
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Documents (onglet dédié, calqué sur tab_variants) --}}
            <div class="tab-pane fade" id="tab_documents">
                @include('v1.backend.pages.products.suppliers.documents.partials._index-table', [
                    'supplier' => $supplier,
                    'documents' => $supplier->documents
                ])
            </div>

        </div>

    @include('v1.backend.pages.products.suppliers.partials._show-end', ['supplier' => $supplier])

@endsection