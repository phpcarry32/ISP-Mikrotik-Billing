<ul class="nav sidebar-menu flex-column mb-3" id="networkVerticalNav">
    {{-- Workspace Switcher Back to Billing --}}
    <li class="nav-item mb-2">
        <a class="nav-link bg-primary text-white rounded-2 mx-2 p-2 shadow-sm d-flex align-items-center justify-content-between" href="{{ route('dashboard') }}" wire:navigate>
            <div class="d-flex align-items-center">
                <i class="bi bi-arrow-left-circle-fill me-2 fs-5"></i>
                <span class="fw-bold small">{{ __('Back to Billing') }}</span>
            </div>
            <i class="bi bi-box-arrow-left small"></i>
        </a>
    </li>

    {{-- ── Network Operations Section ── --}}
    <li class="nav-item">
        <div class="nav-header navbar-vertical-label-wrapper">
            <div class="col-auto navbar-vertical-label text-info fw-bold">{{ __('Network Operations') }}</div>
            <div class="col ps-0">
                <hr class="mb-0 navbar-vertical-divider" />
            </div>
        </div>

        {{-- 1. Network Dashboard --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.dashboard') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-speedometer2 text-primary" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('Network Dashboard') }}</span>
            </div>
        </a>

        {{-- 2. OLT Devices --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.olts.index') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-hdd-rack-fill text-success" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('OLT Devices') }}</span>
            </div>
        </a>

        {{-- 3. PON Ports --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.pons.index') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-diagram-3-fill text-info" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('PON Ports') }}</span>
            </div>
        </a>

        {{-- 4. ONU / ONT List --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.onus.index') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-hdd-network-fill text-warning" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('ONU / ONT List') }}</span>
            </div>
        </a>

        {{-- 5. Pending ONU Registration --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.onus.pending') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-person-plus-fill text-danger" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('Pending Registration') }}</span>
            </div>
        </a>
    </li>

    {{-- ── Diagnostics & Monitoring ── --}}
    <li class="nav-item">
        <div class="nav-header navbar-vertical-label-wrapper">
            <div class="col-auto navbar-vertical-label text-secondary fw-semibold">{{ __('Diagnostics & Logs') }}</div>
            <div class="col ps-0">
                <hr class="mb-0 navbar-vertical-divider" />
            </div>
        </div>

        {{-- 6. Customer Diagnostics --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.diagnostics') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-search-heart-fill text-primary" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('Customer Diagnostics') }}</span>
            </div>
        </a>

        {{-- 7. Signal & Alarm History --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.alarms') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-bell-fill text-danger" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('Signal & Alarms') }}</span>
            </div>
        </a>

        {{-- 8. Configuration Jobs --}}
        <a wire:navigate.hover wire:current.exact="active" class="nav-link" href="{{ route('network.jobs') }}">
            <div class="d-flex align-items-center">
                <span class="nav-link-icon nav-icon"><i class="bi bi-cpu-fill text-secondary" aria-hidden="true"></i></span>
                <span class="nav-link-text ps-1">{{ __('Config & Audit Jobs') }}</span>
            </div>
        </a>
    </li>
</ul>