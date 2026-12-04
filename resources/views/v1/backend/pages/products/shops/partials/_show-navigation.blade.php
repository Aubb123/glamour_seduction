<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shops.show')) active @endif" href="{{ route('backend.product-shops.show', ['productShop' => $shop->uuid, 'slug' => $shop->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shops.locations')) active @endif" href="{{ route('backend.product-shops.locations', ['productShop' => $shop->uuid, 'slug' => $shop->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-map-pin me-1"></i> {{ __('Emplacements') }}
            <span class="badge bg-primary ms-1">{{ $shop->locations_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shops.audits')) active @endif" href="{{ route('backend.product-shops.audits', ['productShop' => $shop->uuid, 'slug' => $shop->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $shop->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shops.activity-logs')) active @endif" href="{{ route('backend.product-shops.activity-logs', ['productShop' => $shop->uuid, 'slug' => $shop->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-pulse me-1"></i> {{ __("Logs d'activité") }}
            <span class="badge bg-primary ms-1">{{ $shop->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>