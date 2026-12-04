<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-stocks.show')) active @endif" href="{{ route('backend.product-shop-stocks.show', ['productShopStock' => $productShopStock->uuid]) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-stocks.audits')) active @endif" href="{{ route('backend.product-shop-stocks.audits', ['productShopStock' => $productShopStock->uuid]) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $productShopStock->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.product-shop-stocks.activity-logs')) active @endif" href="{{ route('backend.product-shop-stocks.activity-logs', ['productShopStock' => $productShopStock->uuid]) }}">
            <i class="bx bx-pulse me-1"></i> {{ __("Logs d'activité") }}
            <span class="badge bg-primary ms-1">{{ $productShopStock->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>