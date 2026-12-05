<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-supplier-documents.show')) active @endif" href="{{ route('backend.product-supplier-documents.show', ['productSupplierDocument' => $document->uuid]) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-supplier-documents.audits')) active @endif" href="{{ route('backend.product-supplier-documents.audits', ['productSupplierDocument' => $document->uuid]) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $document->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-supplier-documents.activity-logs')) active @endif" href="{{ route('backend.product-supplier-documents.activity-logs', ['productSupplierDocument' => $document->uuid]) }}">
            <i class="bx bx-pulse me-1"></i> {{ __("Logs d'activité") }}
            <span class="badge bg-primary ms-1">{{ $document->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>