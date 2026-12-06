<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.payment-methods.show')) active @endif" href="{{ route('backend.payment-methods.show', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.payment-methods.audits')) active @endif" href="{{ route('backend.payment-methods.audits', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $paymentMethod->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.payment-methods.activity-logs')) active @endif" href="{{ route('backend.payment-methods.activity-logs', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-pulse me-1"></i> {{ __('Logs d\'activité') }}
            <span class="badge bg-primary ms-1">{{ $paymentMethod->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>