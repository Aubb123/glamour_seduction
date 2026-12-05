@if ($supplier)
    @php($parentUrl = route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]))

    <div class="card border mb-4">
        <div class="card-header bg-light py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="mb-0 fw-bold">
                <i class="bx bx-link me-2 text-primary"></i>{{ __('Fournisseur parent') }}
            </h6>

            <a href="{{ $parentUrl }}" class="btn btn-sm btn-soft-primary">
                <i class="bx bx-show me-1"></i>{{ __('Voir le fournisseur') }}
            </a>
        </div>

        <div class="card-body py-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">

                <div class="flex-grow-1">
                    <a href="{{ $parentUrl }}" class="fw-semibold text-decoration-none d-block">
                        {{ $supplier->display_name }}
                    </a>
                    <small class="text-muted d-block"><code>{{ $supplier->code }}</code> · <code>{{ $supplier->uuid }}</code></small>
                </div>

                <div class="text-end">
                    @if ($supplier->status)
                        <span class="badge {{ $supplier->status->badgeClass() }}">{{ $supplier->status->label() }}</span>
                    @endif
                </div>

            </div>
        </div>
    </div>
@endif