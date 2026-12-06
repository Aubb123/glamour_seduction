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
            'label' => __('Méthodes'),
            'value' => $paymentMethods->count(),
            'icon'  => 'bx bx-credit-card',
            'color' => 'primary',
        ],
        [
            'label' => __('Actives'),
            'value' => $paymentMethods->where('status', \App\Enums\Payments\Methods\PaymentMethodStatus::Active)->count(),
            'icon'  => 'bx bx-check-circle',
            'color' => 'success',
        ],
        [
            'label' => __('En ligne'),
            'value' => $paymentMethods->where('type', \App\Enums\Payments\Methods\PaymentMethodType::Online)->count(),
            'icon'  => 'bx bx-globe',
            'color' => 'info',
        ],
        [
            'label' => __('Espèces'),
            'value' => $paymentMethods->where('type', \App\Enums\Payments\Methods\PaymentMethodType::Cash)->count(),
            'icon'  => 'bx bx-money',
            'color' => 'warning',
        ],
        [
            'label' => __('Audits'),
            'value' => $paymentMethods->sum('audits_count'),
            'icon'  => 'bx bx-file',
            'color' => 'danger',
        ],
        [
            'label' => __('Activités'),
            'value' => $paymentMethods->sum('activity_logs_count'),
            'icon'  => 'bx bx-pulse',
            'color' => 'secondary',
        ],
    ],
])

<div class="row">
    <div class="col-xl-12">
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0">{{ __('Moyens de paiement') }}</h5>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('Actions') }}
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end text-nowrap">
                        @include('v1.backend.layouts.partials._card_actions_menu', [
                            'actions' => [
                                ['label' => __('Créer un moyen de paiement'), 'icon' => 'bx bx-plus', 'route' => 'backend.payment-methods.create'],
                                ['label' => __('Liste des moyens de paiement'), 'icon' => 'bx bx-list-ul', 'route' => 'backend.payment-methods.index'],
                                ['label' => __('Corbeille'), 'icon' => 'bx bx-trash', 'route' => 'backend.payment-methods.trashed'],
                            ]
                        ])
                    </ul>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-centered text-nowrap" id="payment-methods-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">{{ __('Nom') }}</th>
                                <th scope="col">{{ __('Code') }}</th>
                                <th scope="col">{{ __('Type') }}</th>
                                <th scope="col">{{ __('Driver') }}</th>
                                <th scope="col">{{ __('Mode') }}</th>
                                <th scope="col">{{ __('Audits') }}</th>
                                <th scope="col">{{ __('Logs') }}</th>
                                <th scope="col">{{ __('Statut') }}</th>
                                <th scope="col">{{ __('Créé le') }}</th>
                                @if(request()->routeIs('backend.payment-methods.trashed'))
                                    <th scope="col">{{ __('Supprimé le') }}</th>
                                @endif
                                <th scope="col">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                             @forelse ($paymentMethods as $paymentMethod)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td class="fw-bold">
                                        <a href="{{ route('backend.payment-methods.show', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}" class="text-decoration-none text-nowrap">
                                            {{ Str::limit($paymentMethod->active_translation?->name ?? __('Sans nom'), 40) }}
                                        </a>
                                    </td>

                                    <td>
                                        <code>{{ $paymentMethod->code }}</code>
                                    </td>

                                    <td>
                                        <span class="{{ $paymentMethod->type?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $paymentMethod->type?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td>
                                        @if($paymentMethod->driver)
                                            <span class="badge badge-soft-primary">{{ $paymentMethod->driver?->label() ?? $paymentMethod->driver }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="{{ $paymentMethod->mode?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $paymentMethod->mode?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.payment-methods.audits', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-primary">
                                                <i class="bx bx-file me-1"></i> {{ $paymentMethod->audits_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <a href="{{ route('backend.payment-methods.activity-logs', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}" class="text-decoration-none">
                                            <span class="badge badge-soft-info">
                                                <i class="bx bx-pulse me-1"></i> {{ $paymentMethod->activity_logs_count ?? 0 }}
                                            </span>
                                        </a>
                                    </td>

                                    <td>
                                        <span class="{{ $paymentMethod->status?->badgeClass() ?? 'badge badge-soft-secondary' }}">
                                            {{ $paymentMethod->status?->label() ?? '—' }}
                                        </span>
                                    </td>

                                    <td class="text-muted">
                                        @formatDate($paymentMethod->created_at, 'D MMMM YYYY - HH:mm:ss')
                                    </td>

                                    @if(request()->routeIs('backend.payment-methods.trashed'))
                                        <td class="text-muted">
                                            @formatDate($paymentMethod->deleted_at, 'D MMMM YYYY - HH:mm:ss')
                                        </td>
                                    @endif

                                    <td>
                                        @if ($paymentMethod->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <form action="{{ route('backend.payment-methods.restore', ['uuid' => $paymentMethod->uuid]) }}" method="POST" style="display:inline-block" id="restore-form-{{ $paymentMethod->uuid }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button" class="btn btn-sm btn-soft-success" title="{{ __('Restaurer') }}" onclick="confirmAction('restore-form-{{ $paymentMethod->uuid }}', '{{ __('Restaurer ce moyen de paiement ?') }}', 'Restaurer', 'success')">
                                                        <i class="bx bx-undo"></i>
                                                    </button>
                                                </form>

                                                <form action="{{ route('backend.payment-methods.force_destroy', ['uuid' => $paymentMethod->uuid]) }}" method="POST" style="display:inline-block" id="delete-form-{{ $paymentMethod->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" title="{{ __('Supprimer définitivement') }}" onclick="confirmDelete('{{ $paymentMethod->uuid }}', '{{ __('Supprimer définitivement ce moyen de paiement ? Cette action est irréversible.') }}')">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        @if(!$paymentMethod->trashed())
                                            <div class="hstack gap-2 fs-15">
                                                <a href="{{ route('backend.payment-methods.show', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}" class="btn btn-sm btn-light" title="{{ __('Voir') }}">
                                                    <i class="bx bx-show"></i>
                                                </a>

                                                <a href="{{ route('backend.payment-methods.edit', ['paymentMethod' => $paymentMethod->uuid]) }}" class="btn btn-sm btn-soft-primary" title="{{ __('Modifier') }}">
                                                    <i class="bx bx-edit"></i>
                                                </a>

                                                @if($paymentMethod->status === \App\Enums\Payments\Methods\PaymentMethodStatus::Active)
                                                    <form action="{{ route('backend.payment-methods.deactivate', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" class="d-inline" id="deactivate-form-{{ $paymentMethod->uuid }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="button" class="btn btn-sm btn-soft-warning" title="{{ __('Désactiver') }}" onclick="confirmAction('deactivate-form-{{ $paymentMethod->uuid }}', '{{ __('Désactiver ce moyen de paiement ?') }}', 'Désactiver', 'warning')">
                                                            <i class="bx bx-toggle-left"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('backend.payment-methods.activate', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" class="d-inline" id="activate-form-{{ $paymentMethod->uuid }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="button" class="btn btn-sm btn-soft-success" title="{{ __('Activer') }}" onclick="confirmAction('activate-form-{{ $paymentMethod->uuid }}', '{{ __('Activer ce moyen de paiement ?') }}', 'Activer', 'success')">
                                                            <i class="bx bx-toggle-right"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('backend.payment-methods.destroy', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" class="d-inline" id="delete-form-{{ $paymentMethod->uuid }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-soft-danger" onclick="confirmAction('delete-form-{{ $paymentMethod->uuid }}', '{{ __('Supprimer ce moyen de paiement ?') }}', 'Supprimer', 'warning')" title="{{ __('Supprimer') }}">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ request()->routeIs('backend.payment-methods.trashed') ? 12 : 11 }}" class="text-center text-muted py-5">
                                        <i class="bx bx-archive fs-3 d-block mb-2"></i>
                                        {{ __('Aucun moyen de paiement trouvé.') }}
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
            $('#payment-methods-table').DataTable({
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