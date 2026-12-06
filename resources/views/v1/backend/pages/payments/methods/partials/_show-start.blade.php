<div class="row">
        <div class="col-sm-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="card-title mb-0">
                        {{ __('Moyen de paiement') }} — <code>{{ Str::limit($paymentMethod->active_translation?->name ?? '', 30) }}</code>
                    </h5>

                    <div class="hstack gap-2 flex-wrap">

                        <a href="{{ route('backend.payment-methods.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bx bx-arrow-back me-1"></i> {{ __('Retour') }}
                        </a>

                        <div class="dropdown">
                            <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bx bx-cog me-1"></i> {{ __('Actions') }}
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 13rem;">

                                <li>
                                    <a href="{{ route('backend.payment-methods.edit', ['paymentMethod' => $paymentMethod->uuid]) }}" class="dropdown-item">
                                        <i class="bx bx-edit me-2 text-primary"></i> {{ __('Modifier') }}
                                    </a>
                                </li>

                                <li><hr class="dropdown-divider"></li>

                                @if ($paymentMethod->status === \App\Enums\Payments\Methods\PaymentMethodStatus::Active)
                                    <li>
                                        <form action="{{ route('backend.payment-methods.deactivate', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" id="deactivate-form-{{ $paymentMethod->uuid }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="button" class="dropdown-item" onclick="confirmAction('deactivate-form-{{ $paymentMethod->uuid }}', '{{ __('Désactiver ce moyen de paiement ?') }}', 'Désactiver', 'warning')">
                                                <i class="bx bx-toggle-left me-2 text-warning"></i> {{ __('Désactiver') }}
                                            </button>
                                        </form>
                                    </li>
                                @else
                                    <li>
                                        <form action="{{ route('backend.payment-methods.activate', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" id="activate-form-{{ $paymentMethod->uuid }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="button" class="dropdown-item" onclick="confirmAction('activate-form-{{ $paymentMethod->uuid }}', '{{ __('Activer ce moyen de paiement ?') }}', 'Activer', 'success')">
                                                <i class="bx bx-toggle-right me-2 text-success"></i> {{ __('Activer') }}
                                            </button>
                                        </form>
                                    </li>
                                @endif

                                @if ($paymentMethod->isOnline())
                                    <li><hr class="dropdown-divider"></li>
                                    @if ($paymentMethod->mode === \App\Enums\Payments\Methods\PaymentMethodMode::Live)
                                        <li>
                                            <form action="{{ route('backend.payment-methods.change_mode', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" id="mode-test-form-{{ $paymentMethod->uuid }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="mode" value="test">
                                                <button type="button" class="dropdown-item" onclick="confirmAction('mode-test-form-{{ $paymentMethod->uuid }}', '{{ __('Repasser ce moyen de paiement en mode test ?') }}', 'Mode test', 'warning')">
                                                    <i class="bx bx-test-tube me-2 text-warning"></i> {{ __('Passer en test') }}
                                                </button>
                                            </form>
                                        </li>
                                    @else
                                        <li>
                                            <form action="{{ route('backend.payment-methods.change_mode', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" id="mode-live-form-{{ $paymentMethod->uuid }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="mode" value="live">
                                                <button type="button" class="dropdown-item text-danger" onclick="confirmAction('mode-live-form-{{ $paymentMethod->uuid }}', '{{ __('Passer ce moyen de paiement en mode PRODUCTION ? Les paiements réels seront activés.') }}', 'Production', 'danger')">
                                                    <i class="bx bx-broadcast me-2 text-danger"></i> {{ __('Passer en production') }}
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                @endif

                                <li><hr class="dropdown-divider"></li>

                                <li>
                                    <form action="{{ route('backend.payment-methods.destroy', ['paymentMethod' => $paymentMethod->uuid]) }}" method="POST" id="delete-form-{{ $paymentMethod->uuid }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="dropdown-item" onclick="confirmAction('delete-form-{{ $paymentMethod->uuid }}', '{{ __('Supprimer ce moyen de paiement ?') }}', 'Supprimer', 'warning')">
                                            <i class="bx bx-trash me-2 text-danger"></i> {{ __('Supprimer') }}
                                        </button>
                                    </form>
                                </li>

                                <li><hr class="dropdown-divider"></li>

                                <li>
                                    <a href="{{ route('backend.payment-method-translations.trashed', ['paymentMethod' => $paymentMethod->uuid]) }}"
                                        class="dropdown-item text-warning">
                                        <i class="bx bx-trash me-2"></i> {{ __('Corbeille des traductions') }}
                                    </a>
                                </li>

                            </ul>
                        </div>

                    </div>

                </div>

                <div class="card-body">

                    @include('v1.backend.pages.payments.methods.partials._show-navigation', ['paymentMethod' => $paymentMethod])