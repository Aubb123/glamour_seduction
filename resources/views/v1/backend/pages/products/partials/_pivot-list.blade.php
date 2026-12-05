{{--
    Liste partagée d'une relation fournisseur ↔ produit (table pivot).
    Affiche, pour chaque ligne : le nom (fournisseur ou produit) cliquable vers sa fiche détail,
    le prix minimum d'achat, et un bouton d'action « Retirer ce fournisseur de ce produit ».

    Variable attendue :
        $rows : array d'éléments normalisés :
            [
                'label'      => string,   // nom affiché
                'url'        => string,   // lien vers la fiche détail
                'price'      => float|null,
                'currency'   => Currency|null,
                'detach_url' => string,   // route de détachement (DELETE)
                'detach_id'  => string,   // identifiant unique pour le formulaire
            ]
    Variables optionnelles : $title, $emptyMessage
--}}
@php($rows = $rows ?? [])

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0">{{ $title ?? __('Liste') }}</h5>
        <span class="badge bg-primary">{{ count($rows) }}</span>
    </div>
    <div class="card-body">
        @forelse ($rows as $row)
            <div class="d-flex align-items-center justify-content-between border-bottom py-2 gap-2">
                <div>
                    <a href="{{ $row['url'] }}" class="fw-semibold text-decoration-none">{{ $row['label'] }}</a>
                </div>
                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <span class="fw-bold">
                        {{ ($row['price'] ?? null) !== null ? displayPrice((float) $row['price'], $row['currency'] ?? null) : '—' }}
                    </span>
                    <form action="{{ $row['detach_url'] }}" method="POST" id="detach-form-{{ $row['detach_id'] }}" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-sm btn-soft-danger"
                                title="{{ __('Retirer ce fournisseur de ce produit') }}"
                                onclick="confirmAction('detach-form-{{ $row['detach_id'] }}', '{{ __('Retirer ce fournisseur de ce produit ?') }}', '{{ __('Retirer') }}', 'warning')">
                            <i class="bx bx-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-muted mb-0">{{ $emptyMessage ?? __('Aucun élément.') }}</p>
        @endforelse
    </div>
</div>