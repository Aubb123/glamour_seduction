<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.enterprises.show')) active @endif" href="{{ route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-info-circle me-1"></i> {{ __('Détails') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.enterprises.audits')) active @endif" href="{{ route('backend.enterprises.audits', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-file me-1"></i> {{ __('Audits') }}
            <span class="badge bg-primary ms-1">{{ $enterprise->audits_count ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('backend.enterprises.activity-logs')) active @endif" href="{{ route('backend.enterprises.activity-logs', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null']) }}">
            <i class="bx bx-pulse me-1"></i> {{ __('Logs d\'activité') }}
            <span class="badge bg-primary ms-1">{{ $enterprise->activity_logs_count ?? 0 }}</span>
        </a>
    </li>
</ul>