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
            'label' => 'Fournisseurs',
            'value' => $suppliers->count(),
            'icon'  => 'bx bx-building-house',
            'color' => 'primary',
        ],
        [
            'label' => 'Actifs',
            'value' => $suppliers->where('status', \App\Enums\Products\Suppliers\ProductSupplierStatus::Active)->count(),
            'icon'  => 'bx bx-check-circle',
            'color' => 'success',
        ],
        [
            'label' => 'Entreprises',
            'value' => $suppliers->where('type', \App\Enums\Products\Suppliers\ProductSupplierType::Company)->count(),
            'icon'  => 'bx bx-building',
            'color' => 'info',
        ],
        [
            'label' => 'Particuliers',
            'value' => $suppliers->where('type', \App\Enums\Products\Suppliers\ProductSupplierType::Individual)->count(),
            'icon'  => 'bx bx-user',
            'color' => 'secondary',
        ],
        [
            'label' => 'Audits',
            'value' => $suppliers->sum('audits_count'),
            'icon'  => 'bx bx-file',
            'color' => 'danger',
        ],
        [
            'label' => 'Activités',
            'value' => $suppliers->sum('activity_logs_count'),
            'icon'  => 'bx bx-pulse',
            'color' => 'warning',
        ],
    ],
])

<div class="row">
    <div class="col-xl-12">
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0">Fournisseurs</h5>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Actions
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end text-nowrap">
                        @include('v1.backend.layouts.partials._card_actions_menu', [
                            'actions' => [
                                ['label' => 'Créer un fournisseur', 'icon' => 'bx bx-plus', 'route' => 'backend.product-suppliers.create'],
                                ['label' => 'Liste des fournisseurs', 'icon' => 'bx bx-list-ul', 'route' => 'backend.product-suppliers.index'],
                                ['label' => 'Corbeille', 'icon' => 'bx bx-trash', 'route' => 'backend.product-suppliers.trashed'],
                            ]
                        ])
                    </ul>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-centered text-nowrap" id="product-suppliers-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Code</th>
                                <th scope="col">Nom</th>
                                <th scope="col">{{ __('Type') }}</th>
                                <th scope="col">{{ __('Contact') }}</th>
                                <th scope="col">{{ __('Ville') }}</th>
                                <th scope="col">{{ __('Division') }}</th>
                                <th scope="col">{{ __('Devise') }}</th>
                                <th scope="col">{{ __('Délai (jours)') }}</th>
                                <th scope="col">{{ __('Statut') }}</th>
                                <th scope="col">{{ __('Audits') }}</th>
                                <th scope="col">{{ __('Logs') }}</th>
                                <th scope="col">{{ __('Documents') }}</th>
                                <th scope="col">{{ __('Créé le') }}</th>
                                @if(request()->routeIs('backend.product-suppliers.trashed'))
                                    <th scope="col">{{ __('Supprimé le') }}</th>
                                @endif
                                <th scope="col">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($suppliers as $supplier)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td><code>{{ $supplier->code }}</code></td>

                                    <td class="fw-bold">
                                        <a href="{{ route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]) }}" class="text-decoration-none text-nowrap">
                                            {{ Str::limit($supplier->display_name, 30) }}
                                        </a>
                                    </td>

                                    <td>
                                        <span class="{{ $supplier->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $supplier->type?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td>{{ $supplier->contact_name ?? '—' }}</td>

                                    <td>{{ $supplier->city ?? '—' }}</td>

                                    <td>
                                        @if($supplier->division)
                                            <a href="{{ route('backend.geodivisions.show', ['geoDivision' => $supplier->division->uuid, 'slug' => $supplier->division->active_translation?->slug ?? 'null']) }}"
                                               class="badge badge-soft-primary text-decoration-none">
                                                {{ $supplier->division->active_translation?->name ?? '—' }}
                                            </a>
                                        @else
                                            <span class="badge badge-soft-primary">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($supplier->currency)
                                            <a href="{{ route('backend.currencies.show', ['currency' => $supplier->currency->uuid, 'slug' => $supplier->currency->active_translation?->slug ?? 'null']) }}"
                                               class="badge badge-soft-info text-decoration-none">
                                                {{ $supplier->currency->display_name }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>{{ $supplier->default_lead_time_days ?? '—' }}</td>

                                    <td>
                                        <span class="{{ $supplier->status?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $supplier->status?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.product-suppliers.audits', ['productSupplier' => $supplier->uuid]) }}"
                                           class="text-decoration-none">
                                            <span class="badge badge-soft-primary">
                                                <i class="bx bx-file me-1"></i> {{ $supplier->audits_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.product-suppliers.activity-logs', ['productSupplier' => $supplier->uuid]) }}"
                                           class="text-decoration-none">
                                            <span class="badge badge-soft-info">
                                                <i class="bx bx-pulse me-1"></i> {{ $supplier->activity_logs_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]).'#tab_documents' }}"
                                           class="text-decoration-none">
                                            <span class="badge badge-soft-primary">
                                                <i class="bx bx-file me-1"></i> {{ $supplier->documents_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td class="text-muted">
                                        @formatDate($supplier->created_at, 'D MMMM YYYY - HH:mm:ss')
                                    </td>

                                    @if(request()->routeIs('backend.product-suppliers.trashed'))
                                        <td class="text-muted">
                                            @formatDate($supplier->deleted_at, 'D MMMM YYYY - HH:mm:ss')
                                        </td>
                                    @endif

                                    <td>
                                        @if ($supplier->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <form action="{{ route('backend.product-suppliers.restore', ['uuid' => $supplier->uuid]) }}" method="POST" class="d-inline" id="restore-form-{{ $supplier->uuid }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button" class="btn btn-sm btn-soft-success" title="Restaurer" onclick="confirmAction('restore-form-{{ $supplier->uuid }}', 'Restaurer ce fournisseur ?', 'Restaurer', 'success')">
                                                        <i class="bx bx-undo"></i>
                                                    </button>
                                                </form>

                                                <form action="{{ route('backend.product-suppliers.force_destroy', ['uuid' => $supplier->uuid]) }}" method="POST" style="display:inline-block" id="delete-form-{{ $supplier->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" title="Supprimer définitivement" style="width: 32px; height: 32px; padding: 0; overflow: hidden;" onclick="confirmDelete('{{ $supplier->uuid }}', 'Supprimer définitivement ce fournisseur ? Cette action est irréversible.')">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <div class="hstack gap-2 fs-15">
                                                <a href="{{ route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]) }}" class="btn btn-sm btn-light" title="Voir">
                                                    <i class="bx bx-show"></i>
                                                </a>

                                                <a href="{{ route('backend.product-suppliers.edit', ['productSupplier' => $supplier->uuid]) }}" class="btn btn-sm btn-soft-primary" title="Modifier">
                                                    <i class="bx bx-edit"></i>
                                                </a>

                                                @if ($supplier->status === \App\Enums\Products\Suppliers\ProductSupplierStatus::Active)
                                                    <form action="{{ route('backend.product-suppliers.change_status', ['productSupplier' => $supplier->uuid]) }}" method="POST" class="d-inline" id="deactivate-form-{{ $supplier->uuid }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="inactive">
                                                        <button type="button" class="btn btn-sm btn-soft-secondary" title="Désactiver" onclick="confirmAction('deactivate-form-{{ $supplier->uuid }}', 'Désactiver ce fournisseur ?', 'Désactiver', 'warning')">
                                                            <i class="bx bx-toggle-left"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('backend.product-suppliers.change_status', ['productSupplier' => $supplier->uuid]) }}" method="POST" class="d-inline" id="activate-form-{{ $supplier->uuid }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="active">
                                                        <button type="button" class="btn btn-sm btn-soft-success" title="Activer" onclick="confirmAction('activate-form-{{ $supplier->uuid }}', 'Activer ce fournisseur ?', 'Activer', 'success')">
                                                            <i class="bx bx-toggle-right"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('backend.product-suppliers.destroy', ['productSupplier' => $supplier->uuid]) }}" method="POST" class="d-inline" id="delete-form-{{ $supplier->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" onclick="confirmAction('delete-form-{{ $supplier->uuid }}', 'Supprimer ce fournisseur ?', 'Supprimer', 'warning')" title="Supprimer">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ request()->routeIs('backend.product-suppliers.trashed') ? 17 : 16 }}" class="text-center text-muted py-5">
                                        <i class="bx bx-archive fs-3 d-block mb-2"></i>
                                        Aucun fournisseur trouvé.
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
            $('#product-suppliers-table').DataTable({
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