<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-locations.show')) active @endif" href="{{ route('backend.product-shop-locations.show', ['productShopLocation' => $location->uuid, 'slug' => $location->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-locations.audits')) active @endif" href="{{ route('backend.product-shop-locations.audits', ['productShopLocation' => $location->uuid, 'slug' => $location->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $location->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-locations.activity-logs')) active @endif" href="{{ route('backend.product-shop-locations.activity-logs', ['productShopLocation' => $location->uuid, 'slug' => $location->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-pulse me-1"></i> {{ __("Logs d'activité") }}
            <span class="badge bg-primary ms-1">{{ $location->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>