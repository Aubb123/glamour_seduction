<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-suppliers.show')) active @endif" href="{{ route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid]) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-suppliers.products')) active @endif" href="{{ route('backend.product-suppliers.products', ['productSupplier' => $supplier->uuid]) }}">
            <i class="bx bx-package me-1"></i> {{ __('Produits') }}
            <span class="badge bg-primary ms-1">{{ $supplier->products_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-suppliers.audits')) active @endif" href="{{ route('backend.product-suppliers.audits', ['productSupplier' => $supplier->uuid]) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $supplier->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-suppliers.activity-logs')) active @endif" href="{{ route('backend.product-suppliers.activity-logs', ['productSupplier' => $supplier->uuid]) }}">
            <i class="bx bx-pulse me-1"></i> {{ __("Logs d'activité") }}
            <span class="badge bg-primary ms-1">{{ $supplier->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>