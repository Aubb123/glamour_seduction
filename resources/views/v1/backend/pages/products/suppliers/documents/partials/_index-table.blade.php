@push('styles')
    <link rel="stylesheet" type="text/css" href="{{ asset(getEnvFolder() . 'others/backend/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset(getEnvFolder() . 'others/backend/datatables/buttons.dataTables.min.css') }}">

    <style>
        .dataTables_paginate .paginate_button {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
    </style>
@endpush

@include('v1.backend.layouts.partials._statistics', [
    'statistics' => [
        [
            'label' => 'Documents',
            'value' => $documents->count(),
            'icon'  => 'bx bx-file',
            'color' => 'primary',
        ],
        [
            'label' => 'Vérifiés',
            'value' => $documents->where('is_verified', true)->count(),
            'icon'  => 'bx bx-check-shield',
            'color' => 'success',
        ],
        [
            'label' => 'Expirés',
            'value' => $documents->filter(fn ($d) => $d->isExpired())->count(),
            'icon'  => 'bx bx-x-circle',
            'color' => 'danger',
        ],
        [
            'label' => 'Expirent bientôt',
            'value' => $documents->filter(fn ($d) => $d->isExpiringSoon())->count(),
            'icon'  => 'bx bx-time-five',
            'color' => 'warning',
        ],
    ],
])

<div class="row">
    <div class="col-xl-12">
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0">
                    @isset($supplier)
                        {{ __('Documents') }} — <code>{{ $supplier->display_name }}</code>
                    @else
                        {{ __('Documents fournisseurs') }}
                    @endisset
                </h5>
                <div class="d-flex align-items-center gap-2">

                    {{-- Bouton de création : uniquement dans le contexte d'un fournisseur précis
                         (l'inclusion depuis la fiche fournisseur fournit $supplier) --}}
                    @isset($supplier)
                        <a href="{{ route('backend.product-supplier-documents.create', ['supplier' => $supplier->uuid]) }}" class="btn btn-primary btn-sm">
                            <i class="bx bx-plus me-1"></i> {{ __('Ajouter un document') }}
                        </a>
                    @endisset

                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            {{ __('Actions') }}
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end text-nowrap">
                            <li>
                                <a class="dropdown-item @if (request()->routeIs('backend.product-supplier-documents.index')) active text-primary @endif" href="{{ route('backend.product-supplier-documents.index') }}">
                                    <i class="bx bx-list-ul me-2 align-middle"></i><span class="align-middle">{{ __('Liste des documents') }}</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item @if (request()->routeIs('backend.product-supplier-documents.trashed')) active text-primary @endif" href="{{ route('backend.product-supplier-documents.trashed') }}">
                                    <i class="bx bx-trash me-2 align-middle"></i><span class="align-middle">{{ __('Corbeille') }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-centered text-nowrap" id="product-supplier-documents-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">{{ __('Fournisseur') }}</th>
                                <th scope="col">{{ __('Type') }}</th>
                                <th scope="col">{{ __('Numéro') }}</th>
                                <th scope="col">{{ __('Délivrance') }}</th>
                                <th scope="col">{{ __('Expiration') }}</th>
                                <th scope="col">{{ __('Vérifié') }}</th>
                                <th scope="col">{{ __('Fichiers') }}</th>
                                <th scope="col">{{ __('Audits') }}</th>
                                <th scope="col">{{ __('Logs') }}</th>
                                <th scope="col">{{ __('Créé le') }}</th>
                                @if(request()->routeIs('backend.product-supplier-documents.trashed'))
                                    <th scope="col">{{ __('Supprimé le') }}</th>
                                @endif
                                <th scope="col">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($documents as $document)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td class="fw-bold">
                                        @if($document->supplier)
                                            <a href="{{ route('backend.product-suppliers.show', ['productSupplier' => $document->supplier->uuid]) }}" class="text-decoration-none text-nowrap">
                                                {{ $document->supplier->display_name }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="{{ $document->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $document->type?->label() ?? $document->type }}
                                        </span>
                                    </td>

                                    <td>{{ $document->number ?? '—' }}</td>

                                    <td class="text-muted">
                                        @if($document->issued_at)
                                            @formatDate($document->issued_at, 'D MMMM YYYY')
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>
                                        @if($document->expires_at)
                                            <span class="text-muted">@formatDate($document->expires_at, 'D MMMM YYYY')</span>
                                            @if($document->isExpired())
                                                <span class="badge badge-soft-danger">{{ __('Expiré') }}</span>
                                            @elseif($document->isExpiringSoon())
                                                <span class="badge badge-soft-warning">{{ __('Expire bientôt') }}</span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>
                                        @if($document->is_verified)
                                            <span class="badge badge-soft-success"><i class="bx bx-check-shield me-1"></i>{{ __('Vérifié') }}</span>
                                        @else
                                            <span class="badge badge-soft-secondary">{{ __('Non vérifié') }}</span>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="badge badge-soft-info">
                                            <i class="bx bx-paperclip me-1"></i> {{ $document->cloud_files_count ?? 0 }}
                                        </span>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.product-supplier-documents.audits', ['productSupplierDocument' => $document->uuid]) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-primary">
                                                <i class="bx bx-file me-1"></i> {{ $document->audits_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.product-supplier-documents.activity-logs', ['productSupplierDocument' => $document->uuid]) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-info">
                                                <i class="bx bx-pulse me-1"></i> {{ $document->activity_logs_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td class="text-muted">
                                        @formatDate($document->created_at, 'D MMMM YYYY - HH:mm:ss')
                                    </td>

                                    @if(request()->routeIs('backend.product-supplier-documents.trashed'))
                                        <td class="text-muted">
                                            @formatDate($document->deleted_at, 'D MMMM YYYY - HH:mm:ss')
                                        </td>
                                    @endif

                                    <td>
                                        @if ($document->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <form action="{{ route('backend.product-supplier-documents.restore', ['uuid' => $document->uuid]) }}" method="POST" class="d-inline" id="restore-form-{{ $document->uuid }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button" class="btn btn-sm btn-soft-success" title="Restaurer" onclick="confirmAction('restore-form-{{ $document->uuid }}', 'Restaurer ce document ?', 'Restaurer', 'success')">
                                                        <i class="bx bx-undo"></i>
                                                    </button>
                                                </form>

                                                <form action="{{ route('backend.product-supplier-documents.force_destroy', ['uuid' => $document->uuid]) }}" method="POST" style="display:inline-block" id="delete-form-{{ $document->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" title="Supprimer définitivement" style="width: 32px; height: 32px; padding: 0; overflow: hidden;" onclick="confirmDelete('{{ $document->uuid }}', 'Supprimer définitivement ce document ? Cette action est irréversible.')">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <div class="hstack gap-2 fs-15">
                                                <a href="{{ route('backend.product-supplier-documents.show', ['productSupplierDocument' => $document->uuid]) }}" class="btn btn-sm btn-light" title="Voir">
                                                    <i class="bx bx-show"></i>
                                                </a>

                                                <a href="{{ route('backend.product-supplier-documents.edit', ['productSupplierDocument' => $document->uuid]) }}" class="btn btn-sm btn-soft-primary" title="Modifier">
                                                    <i class="bx bx-edit"></i>
                                                </a>

                                                @if (! $document->is_verified)
                                                    <form action="{{ route('backend.product-supplier-documents.verify', ['productSupplierDocument' => $document->uuid]) }}" method="POST" class="d-inline" id="verify-form-{{ $document->uuid }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="button" class="btn btn-sm btn-soft-success" title="Marquer comme vérifié" onclick="confirmAction('verify-form-{{ $document->uuid }}', 'Marquer ce document comme vérifié ?', 'Vérifier', 'success')">
                                                            <i class="bx bx-check-shield"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('backend.product-supplier-documents.destroy', ['productSupplierDocument' => $document->uuid]) }}" method="POST" class="d-inline" id="delete-form-{{ $document->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" onclick="confirmAction('delete-form-{{ $document->uuid }}', 'Supprimer ce document ?', 'Supprimer', 'warning')" title="Supprimer">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 12 + (request()->routeIs('backend.product-supplier-documents.trashed') ? 1 : 0) }}" class="text-center text-muted py-5">
                                        <i class="bx bx-archive fs-3 d-block mb-2"></i>
                                        {{ __('Aucun document trouvé.') }}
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


@push('scripts')
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/jszip.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/pdfmake.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/vfs_fonts.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/buttons.html5.min.js') }}"></script>
    <script src="{{ asset(getEnvFolder() . 'others/backend/datatables/buttons.print.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('#product-supplier-documents-table').DataTable({
                pageLength: {{ (int) getRequiredSettingValue('datatable_default_page_length', app()->getLocale()) }},
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>' +
                'tr'                                        +
                '<"row mt-3"<"col-md-5"l><"col-md-7"p>>',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ],
                language: {
                    url: "{{ app()->getLocale() === 'fr' ? asset(getEnvFolder() . 'others/backend/datatables/cdn.datatables.net/plug-ins/3.0.1/i18n/fr-FR.json') : asset(getEnvFolder() . 'others/backend/datatables/cdn.datatables.net/plug-ins/3.0.1/i18n/en-GB.json') }}"
                },
            });
        });
    </script>
@endpush