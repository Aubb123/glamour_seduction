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
            'label' => __('Entreprises'),
            'value' => $enterprises->count(),
            'icon'  => 'bx bx-building',
            'color' => 'primary',
        ],
        [
            'label' => __('Actives'),
            'value' => $enterprises->where('status', \App\Enums\Enterprises\EnterpriseStatus::Active)->count(),
            'icon'  => 'bx bx-check-circle',
            'color' => 'success',
        ],
        [
            'label' => __('En attente'),
            'value' => $enterprises->where('status', \App\Enums\Enterprises\EnterpriseStatus::Pending)->count(),
            'icon'  => 'bx bx-time-five',
            'color' => 'warning',
        ],
        [
            'label' => __('Suspendues'),
            'value' => $enterprises->where('status', \App\Enums\Enterprises\EnterpriseStatus::Suspended)->count(),
            'icon'  => 'bx bx-error-circle',
            'color' => 'danger',
        ],
        [
            'label' => __('Audits'),
            'value' => $enterprises->sum('audits_count'),
            'icon'  => 'bx bx-file',
            'color' => 'info',
        ],
        [
            'label' => __('Activités'),
            'value' => $enterprises->sum('activity_logs_count'),
            'icon'  => 'bx bx-pulse',
            'color' => 'secondary',
        ],
    ],
])

<div class="row">
    <div class="col-xl-12">
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0">{{ __('Entreprises') }}</h5>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('Actions') }}
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end text-nowrap">
                        @include('v1.backend.layouts.partials._card_actions_menu', [
                            'actions' => [
                                ['label' => __('Créer une entreprise'), 'icon' => 'bx bx-plus', 'route' => 'backend.enterprises.create'],
                                ['label' => __('Liste des entreprises'), 'icon' => 'bx bx-list-ul', 'route' => 'backend.enterprises.index'],
                                ['label' => __('Corbeille'), 'icon' => 'bx bx-trash', 'route' => 'backend.enterprises.trashed'],
                            ]
                        ])
                    </ul>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-centered text-nowrap" id="enterprises-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">{{ __('Nom') }}</th>
                                <th scope="col">{{ __('Code') }}</th>
                                <th scope="col">{{ __('Division') }}</th>
                                <th scope="col">{{ __('Audits') }}</th>
                                <th scope="col">{{ __('Logs') }}</th>
                                <th scope="col">{{ __('Statut') }}</th>
                                <th scope="col">{{ __('Créé le') }}</th>
                                @if(request()->routeIs('backend.enterprises.trashed'))
                                    <th scope="col">{{ __('Supprimé le') }}</th>
                                @endif
                                <th scope="col">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                             @forelse ($enterprises as $enterprise)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td class="fw-bold">
                                        <a href="{{ route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}" class="text-decoration-none text-nowrap">
                                            {{ Str::limit($enterprise->active_translation?->name ?? __('Sans nom'), 40) }}
                                        </a>
                                    </td>

                                    <td>
                                        <code>{{ $enterprise->code }}</code>
                                    </td>

                                    <td>
                                        {{ $enterprise->division?->active_translation?->name ?? '—' }}
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.enterprises.audits', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-primary">
                                                <i class="bx bx-file me-1"></i> {{ $enterprise->audits_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.enterprises.activity-logs', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-info">
                                                <i class="bx bx-pulse me-1"></i> {{ $enterprise->activity_logs_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <span class="{{ $enterprise->status?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $enterprise->status?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td class="text-muted">
                                        @formatDate($enterprise->created_at, 'D MMMM YYYY - HH:mm:ss')
                                    </td>

                                    @if(request()->routeIs('backend.enterprises.trashed'))
                                        <td class="text-muted">
                                            @formatDate($enterprise->deleted_at, 'D MMMM YYYY - HH:mm:ss')
                                        </td>
                                    @endif

                                    <td>
                                        @if ($enterprise->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <form action="{{ route('backend.enterprises.restore', ['uuid' => $enterprise->uuid]) }}" method="POST" style="display:inline-block" id="restore-form-{{ $enterprise->uuid }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button" class="btn btn-sm btn-soft-success" title="{{ __('Restaurer') }}" onclick="confirmAction('restore-form-{{ $enterprise->uuid }}', '{{ __('Restaurer cette entreprise ?') }}', 'Restaurer', 'success')">
                                                        <i class="bx bx-undo"></i>
                                                    </button>
                                                </form>

                                                <form action="{{ route('backend.enterprises.force_destroy', ['uuid' => $enterprise->uuid]) }}" method="POST" style="display:inline-block" id="delete-form-{{ $enterprise->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" title="{{ __('Supprimer définitivement') }}" onclick="confirmDelete('{{ $enterprise->uuid }}', '{{ __('Supprimer définitivement cette entreprise ? Cette action est irréversible.') }}')">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        @if(!$enterprise->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <a href="{{ route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}" class="btn btn-sm btn-light" title="{{ __('Voir') }}">
                                                    <i class="bx bx-show"></i>
                                                </a>

                                                <a href="{{ route('backend.enterprises.edit', ['enterprise' => $enterprise->uuid]) }}" class="btn btn-sm btn-soft-primary" title="{{ __('Modifier') }}">
                                                    <i class="bx bx-edit"></i>
                                                </a>

                                                <form action="{{ route('backend.enterprises.destroy', ['enterprise' => $enterprise->uuid]) }}" method="POST" class="d-inline" id="delete-form-{{ $enterprise->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" onclick="confirmAction('delete-form-{{ $enterprise->uuid }}', '{{ __('Supprimer cette entreprise ?') }}', 'Supprimer', 'warning')" title="{{ __('Supprimer') }}">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ request()->routeIs('backend.enterprises.trashed') ? 10 : 9 }}" class="text-center text-muted py-5">
                                        <i class="bx bx-archive fs-3 d-block mb-2"></i>
                                        {{ __('Aucune entreprise trouvée.') }}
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
            $('#enterprises-table').DataTable({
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