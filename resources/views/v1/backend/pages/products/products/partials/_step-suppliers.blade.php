{{--
    Étape « Fournisseurs » du formulaire produit (relation many-to-many).
    - Un bouton « Ajouter un fournisseur » fait apparaître une ligne avec 2 champs :
        * le fournisseur (select) ;
        * le prix minimum d'achat chez ce fournisseur.
    - Chaque ligne peut être retirée.
    Variables attendues :
        $suppliers         : collection des fournisseurs actifs (pour les options du select)
        $selectedSuppliers : fournisseurs déjà liés (édition) — optionnel
        $stepNumber        : numéro de l'étape (défaut 6)
--}}
@php
    $stepNumber = $stepNumber ?? 6;

    // Lignes à pré-remplir : on privilégie les données soumises (old) en cas d'erreur,
    // sinon les fournisseurs déjà liés au produit (édition).
    $supplierRows = old('suppliers');
    if (! is_array($supplierRows)) {
        $supplierRows = [];
        foreach (($selectedSuppliers ?? []) as $row) {
            $supplierRows[] = [
                'supplier_id' => $row->id ?? ($row['supplier_id'] ?? null),
                'min_price'   => $row->pivot->min_price ?? ($row['min_price'] ?? null),
            ];
        }
    }
@endphp

<div class="step-content d-none" data-step-content="{{ $stepNumber }}">
    <div class="d-flex align-items-start justify-content-between mb-3 gap-2">
        <div>
            <h6 class="mb-1">{{ __('Fournisseurs du produit') }}</h6>
            <small class="text-muted">
                {{ __('Ajoutez un ou plusieurs fournisseurs et le prix minimum auquel le produit est acheté chez chacun.') }}
            </small>
        </div>
        <button type="button" class="btn btn-primary btn-sm flex-shrink-0" id="btn-add-supplier">
            <i class="bx bx-plus me-1"></i> {{ __('Ajouter un fournisseur') }}
        </button>
    </div>

    <div id="suppliers-rows" class="d-flex flex-column gap-3">
        @forelse ($supplierRows as $i => $row)
            <div class="supplier-row row g-2 align-items-end border rounded p-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Fournisseur') }} <span class="text-danger">*</span></label>
                    <select name="suppliers[{{ $i }}][supplier_id]" class="form-select supplier-select" required>
                        <option value="">{{ __('— Sélectionner un fournisseur —') }}</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (string) ($row['supplier_id'] ?? '') === (string) $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->display_name }} ({{ $supplier->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label">{{ __('Prix minimum d\'achat') }} <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="suppliers[{{ $i }}][min_price]" class="form-control supplier-price"
                           placeholder="0.00" value="{{ $row['min_price'] ?? '' }}" required />
                </div>

                <div class="col-md-1 d-flex justify-content-end">
                    <button type="button" class="btn btn-sm btn-soft-danger btn-remove-supplier" title="{{ __('Retirer ce fournisseur') }}">
                        <i class="bx bx-trash"></i>
                    </button>
                </div>
            </div>
        @empty
            {{-- Aucune ligne au départ : l'utilisateur clique sur « Ajouter un fournisseur ». --}}
        @endforelse
    </div>

    @error('suppliers.*.supplier_id') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
    @error('suppliers.*.min_price') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
</div>

{{-- Modèle de ligne réutilisé par le bouton « Ajouter un fournisseur ». --}}
<template id="supplier-row-template">
    <div class="supplier-row row g-2 align-items-end border rounded p-3">
        <div class="col-md-6">
            <label class="form-label">{{ __('Fournisseur') }} <span class="text-danger">*</span></label>
            <select name="suppliers[__IDX__][supplier_id]" class="form-select supplier-select" required>
                <option value="">{{ __('— Sélectionner un fournisseur —') }}</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->display_name }} ({{ $supplier->code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label">{{ __('Prix minimum d\'achat') }} <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" name="suppliers[__IDX__][min_price]" class="form-control supplier-price" placeholder="0.00" required />
        </div>
        <div class="col-md-1 d-flex justify-content-end">
            <button type="button" class="btn btn-sm btn-soft-danger btn-remove-supplier" title="{{ __('Retirer ce fournisseur') }}">
                <i class="bx bx-trash"></i>
            </button>
        </div>
    </div>
</template>

@push('scripts')
    <script>
        (function () {
            const container = document.getElementById('suppliers-rows');
            const template = document.getElementById('supplier-row-template');
            const addBtn = document.getElementById('btn-add-supplier');
            if (!container || !template || !addBtn) return;

            // Calcule le prochain index libre en analysant les champs déjà présents.
            function nextIndex() {
                let max = -1;
                container.querySelectorAll('[name^="suppliers["]').forEach(function (el) {
                    const m = el.name.match(/suppliers\[(\d+)\]/);
                    if (m) max = Math.max(max, parseInt(m[1], 10));
                });
                return max + 1;
            }

            function bindRemove(row) {
                const btn = row.querySelector('.btn-remove-supplier');
                if (btn) btn.addEventListener('click', function () { row.remove(); });
            }

            // Rend les lignes existantes (édition) retirables.
            container.querySelectorAll('.supplier-row').forEach(bindRemove);

            addBtn.addEventListener('click', function () {
                const html = template.innerHTML.replace(/__IDX__/g, nextIndex());
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                const row = wrapper.firstElementChild;
                container.appendChild(row);
                bindRemove(row);
            });
        })();
    </script>
@endpush