@extends('v1.backend.layouts.app')

@section('title')
    {{ __("Détail du document") }} — {{ $supplier->display_name }}
@endsection

@section('content')

    @include('v1.backend.layouts.includes._toolbar', ['pageTitle' => __("Détail du document")])

    @include('v1.backend.pages.products.suppliers.documents.partials._show-start', ['supplier' => $supplier, 'document' => $document])

        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#tab_general">
                    <i class="bx bx-info-circle me-1"></i> {{ __('Informations générales') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab_files">
                    <i class="bx bx-paperclip me-1"></i> {{ __('Fichiers') }}
                    <span class="badge bg-primary ms-1">{{ $files->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab_meta">
                    <i class="bx bx-time-five me-1"></i> {{ __('Métadonnées') }}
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
                                    <div class="col-4 text-muted fw-semibold">{{ __('Fournisseur') }}</div>
                                    <div class="col-8">
                                        <a href="{{ route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]) }}" class="text-decoration-none fw-semibold">
                                            {{ $supplier->display_name }}
                                        </a>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Type') }}</div>
                                    <div class="col-8">
                                        <span class="{{ $document->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $document->type?->label() ?? $document->type }}
                                        </span>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Numéro') }}</div>
                                    <div class="col-8">{{ $document->number ?? '—' }}</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Date de délivrance') }}</div>
                                    <div class="col-8">
                                        @if($document->issued_at)
                                            @formatDate($document->issued_at, 'D MMMM YYYY')
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Date d\'expiration') }}</div>
                                    <div class="col-8">
                                        @if($document->expires_at)
                                            @formatDate($document->expires_at, 'D MMMM YYYY')
                                            @if($document->isExpired())
                                                <span class="badge badge-soft-danger">{{ __('Expiré') }}</span>
                                            @elseif($document->isExpiringSoon())
                                                <span class="badge badge-soft-warning">{{ __('Expire bientôt') }}</span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Vérification') }}</div>
                                    <div class="col-8">
                                        @if($document->is_verified)
                                            <span class="badge badge-soft-success"><i class="bx bx-check-shield me-1"></i>{{ __('Vérifié') }}</span>
                                            @if($document->verifier)
                                                <span class="text-muted small">{{ __('par') }} {{ $document->verifier->name }}</span>
                                            @endif
                                            @if($document->verified_at)
                                                <span class="text-muted small">· @formatDate($document->verified_at, 'D MMMM YYYY - HH:mm')</span>
                                            @endif
                                        @else
                                            <span class="badge badge-soft-secondary">{{ __('Non vérifié') }}</span>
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
                                    <i class="bx bx-user me-2 text-primary"></i>{{ __('Créateur') }}
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="fw-semibold">{{ $document->user?->name ?? '—' }}</div>
                                <small class="text-muted">{{ __('Utilisateur ayant ajouté le document') }}</small>
                            </div>
                        </div>
                    </div>

                </div>

                @if ($document->notes)
                    <div class="card border mt-4">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0 fw-bold"><i class="bx bx-note me-2 text-primary"></i>{{ __('Notes internes') }}</h6>
                        </div>
                        <div class="card-body">
                            {!! nl2br(e($document->notes)) !!}
                        </div>
                    </div>
                @endif
            </div>

            {{-- Fichiers (onglet dédié, calqué sur _tab-multimedia) --}}
            <div class="tab-pane fade" id="tab_files">
                <div class="row g-4">
                    <div class="col-md-12">
                        <div class="card border h-100">
                            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold"><i class="bx bx-paperclip me-2 text-primary"></i>{{ __('Fichiers du document') }}</h6>
                                @if ($files->count() > 0)
                                    <span class="badge bg-primary">{{ $files->count() }} {{ __('fichiers') }}</span>
                                @endif
                            </div>

                            <div class="card-body">
                                @if ($files->isNotEmpty())
                                    <div class="row g-2">
                                        @foreach ($files as $file)
                                            <div class="col-md-3 col-sm-4 col-6">
                                                <div class="position-relative border rounded overflow-hidden bg-light" style="height:150px;">
                                                    <a href="{{ route('cloud-file.show', ['uuid' => $file->uuid]) }}" target="_blank" rel="noopener noreferrer" class="d-block w-100 h-100 d-flex align-items-center justify-content-center">
                                                        @if (str_starts_with($file->mime_type, 'image/'))
                                                            <img src="{{ route('cloud-file.show', ['uuid' => $file->uuid]) }}" alt="{{ __('Page') }} {{ $file->metadata['page'] ?? $loop->iteration }}" class="w-100 h-100" style="object-fit:cover;">
                                                        @else
                                                            <i class="bx bx-file" style="font-size:3rem;color:#adb5bd;"></i>
                                                        @endif
                                                    </a>

                                                    <form action="{{ route('backend.product-supplier-documents.destroy_file', ['productSupplierDocument' => $document->uuid, 'cloudFile' => $file->uuid]) }}"
                                                          method="POST" id="delete-file-{{ $file->uuid }}"
                                                          class="position-absolute top-0 end-0 m-2">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="confirmAction('delete-file-{{ $file->uuid }}', @js(__('Retirer ce fichier ?')), @js(__('Retirer')), 'warning')"
                                                                title="{{ __('Retirer ce fichier') }}">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </form>

                                                    <div class="position-absolute bottom-0 start-0 w-100 bg-dark bg-opacity-50 text-white text-center small py-1">
                                                        {{ __('Page') }} {{ $file->metadata['page'] ?? $loop->iteration }}
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center py-5">
                                        <i class="bx bx-paperclip" style="font-size:4rem;color:#dee2e6;"></i>
                                        <p class="text-muted mt-3 mb-0">{{ __('Aucun fichier associé à ce document.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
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
                                    <div class="col-8"><code>{{ $document->uuid }}</code></div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Créé le') }}</div>
                                    <div class="col-8">@formatDate($document->created_at, 'D MMMM YYYY - HH:mm:ss')</div>
                                </div>
                                <hr class="my-2">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Modifié le') }}</div>
                                    <div class="col-8">@formatDate($document->updated_at, 'D MMMM YYYY - HH:mm:ss')</div>
                                </div>
                                <hr class="my-2">
                                <div class="row align-items-center">
                                    <div class="col-4 text-muted fw-semibold">{{ __('Supprimé le') }}</div>
                                    <div class="col-8">
                                        @if ($document->deleted_at)
                                            @formatDate($document->deleted_at, 'D MMMM YYYY - HH:mm:ss')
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

        </div>

    @include('v1.backend.pages.products.suppliers.documents.partials._show-end', ['supplier' => $supplier, 'document' => $document])

@endsection