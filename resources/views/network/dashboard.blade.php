<x-app-layout>
    <div class="container-fluid px-3 py-2">
        {{-- Top Navigation & Quick Action Bar --}}
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-info text-white p-2 rounded-3 shadow-xs">
                        <i class="bi bi-hdd-network-fill fs-5"></i>
                    </span>
                    <div>
                        <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Network Operations (OLT)') }}</h1>
                        <p class="small text-muted mb-0">
                            <i class="bi bi-broadcast-pin text-success me-1"></i>{{ __('Centralized Fiber & Optical Infrastructure Workspace') }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" href="{{ route('network.diagnostics') }}" wire:navigate>
                    <i class="bi bi-search-heart text-primary me-1.5"></i>{{ __('Customer Diagnostics') }}
                </a>
                <a class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" href="{{ route('network.olts.index') }}" wire:navigate>
                    <i class="bi bi-plus-circle-fill me-1.5"></i>{{ __('Add OLT Device') }}
                </a>
                <a class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" href="{{ route('dashboard') }}" wire:navigate>
                    <i class="bi bi-arrow-left-circle me-1.5"></i>{{ __('Billing Dashboard') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        {{-- Row 1: High-level KPI Info-Boxes --}}
        <div class="row g-2 mb-3">
            {{-- OLTs --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-xs border rounded-3 p-2 d-flex align-items-center h-100 bg-white">
                    <span class="info-box-icon bg-primary text-white rounded-3 p-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-hdd-rack-fill fs-4"></i>
                    </span>
                    <div class="info-box-content flex-grow-1">
                        <span class="info-box-text text-secondary fw-semibold small d-block">{{ __('Total OLTs') }}</span>
                        <span class="info-box-number fs-5 fw-bold text-dark">{{ $totalOlts }}</span>
                        <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                            <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>{{ $onlineOlts }} {{ __('Online') }}</span>
                            @if($offlineOlts > 0)
                                <span class="text-danger ms-2 fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i>{{ $offlineOlts }} {{ __('Offline') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- PON Ports --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-xs border rounded-3 p-2 d-flex align-items-center h-100 bg-white">
                    <span class="info-box-icon bg-info text-white rounded-3 p-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-diagram-3-fill fs-4"></i>
                    </span>
                    <div class="info-box-content flex-grow-1">
                        <span class="info-box-text text-secondary fw-semibold small d-block">{{ __('PON Ports') }}</span>
                        <span class="info-box-number fs-5 fw-bold text-dark">{{ $totalPons }}</span>
                        <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                            <span class="text-info fw-semibold"><i class="bi bi-activity me-1"></i>{{ $activePons }} {{ __('Active') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ONUs Online / Total --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-xs border rounded-3 p-2 d-flex align-items-center h-100 bg-white">
                    <span class="info-box-icon bg-success text-white rounded-3 p-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-hdd-network-fill fs-4"></i>
                    </span>
                    <div class="info-box-content flex-grow-1">
                        <span class="info-box-text text-secondary fw-semibold small d-block">{{ __('Active ONUs') }}</span>
                        <span class="info-box-number fs-5 fw-bold text-dark">{{ $onlineOnus }} <small class="text-muted fs-6 fw-normal">/ {{ $totalOnus }}</small></span>
                        <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                            @if($offlineOnus > 0)
                                <span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>{{ $offlineOnus }} {{ __('Offline') }}</span>
                            @else
                                <span class="text-success fw-semibold"><i class="bi bi-check-all me-1"></i>{{ $totalOnus > 0 ? __('100% Online') : __('None recorded') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Optical Health Alert --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-xs border rounded-3 p-2 d-flex align-items-center h-100 bg-white">
                    <span class="info-box-icon {{ $criticalSignal > 0 ? 'bg-danger' : 'bg-warning' }} text-white rounded-3 p-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-lightning-charge-fill fs-4"></i>
                    </span>
                    <div class="info-box-content flex-grow-1">
                        <span class="info-box-text text-secondary fw-semibold small d-block">{{ __('Critical Optical Signals') }}</span>
                        <span class="info-box-number fs-5 fw-bold {{ $criticalSignal > 0 ? 'text-danger' : 'text-dark' }}">{{ $criticalSignal }}</span>
                        <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                            <span class="text-warning fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $warningSignal }} {{ __('Degraded (-24~27 dBm)') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 2: Optical Signal Health Spectrum & OLT Summary --}}
        <div class="row g-3 mb-3">
            {{-- Optical Health Bar & Categories --}}
            <div class="col-12 col-xl-7">
                <div class="card card-outline card-success shadow-xs h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-success fs-6 fw-bold mb-0">
                            <i class="bi bi-reception-4 me-2"></i>{{ __('Optical Signal Health Spectrum (Rx Power)') }}
                        </h2>
                        <span class="badge bg-success-subtle text-success border">{{ $totalOnus }} {{ __('Monitored') }}</span>
                    </div>
                    <div class="card-body p-3">
                        @php
                            $optPct = $totalOnus > 0 ? round(($optimalSignal / $totalOnus) * 100) : 0;
                            $warnPct = $totalOnus > 0 ? round(($warningSignal / $totalOnus) * 100) : 0;
                            $critPct = $totalOnus > 0 ? round(($criticalSignal / $totalOnus) * 100) : 0;
                            $offPct = $totalOnus > 0 ? round(($offlineOnus / $totalOnus) * 100) : 0;
                        @endphp
                        
                        <!-- Progress spectrum bar -->
                        <div class="progress mb-3" style="height: 18px; border-radius: 9px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $optPct }}%" title="Optimal: {{ $optimalSignal }}">
                                @if($optPct > 10){{ $optPct }}%@endif
                            </div>
                            <div class="progress-bar bg-warning text-dark" role="progressbar" style="width: {{ $warnPct }}%" title="Degraded: {{ $warningSignal }}">
                                @if($warnPct > 10){{ $warnPct }}%@endif
                            </div>
                            <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $critPct }}%" title="Critical: {{ $criticalSignal }}">
                                @if($critPct > 5){{ $critPct }}%@endif
                            </div>
                            <div class="progress-bar bg-secondary" role="progressbar" style="width: {{ $offPct }}%" title="Offline: {{ $offlineOnus }}">
                                @if($offPct > 10){{ $offPct }}%@endif
                            </div>
                        </div>

                        <div class="row g-2 text-center">
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded-2 bg-success-subtle border-success">
                                    <div class="fw-bold text-success fs-6">{{ $optimalSignal }}</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 0.75rem;">{{ __('Optimal') }}</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">-10 to -24 dBm</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded-2 bg-warning-subtle border-warning">
                                    <div class="fw-bold text-warning fs-6">{{ $warningSignal }}</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 0.75rem;">{{ __('Warning') }}</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">-24 to -27 dBm</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded-2 bg-danger-subtle border-danger">
                                    <div class="fw-bold text-danger fs-6">{{ $criticalSignal }}</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 0.75rem;">{{ __('Critical (Loss)') }}</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">&lt; -27 dBm</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded-2 bg-body-secondary border-secondary">
                                    <div class="fw-bold text-secondary fs-6">{{ $offlineOnus }}</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 0.75rem;">{{ __('Offline / LOS') }}</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">Dying Gasp / Unreach</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Diagnostics Jump Card --}}
            <div class="col-12 col-xl-5">
                <div class="card card-outline card-primary shadow-xs h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-primary fs-6 fw-bold mb-0">
                            <i class="bi bi-search me-2"></i>{{ __('Quick Customer Optical Check') }}
                        </h2>
                    </div>
                    <div class="card-body p-3">
                        <form action="{{ route('network.diagnostics') }}" method="GET">
                            <label class="form-label small fw-semibold text-dark mb-1">{{ __('Find ONU / Optical Signal by Customer:') }}</label>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control" placeholder="{{ __('Customer ID, Mobile, PPPoE User or ONU SN') }}" required>
                                <button type="submit" class="btn btn-primary px-3 fw-semibold">
                                    <i class="bi bi-arrow-right-circle me-1"></i>{{ __('Check Signal') }}
                                </button>
                            </div>
                        </form>
                        <div class="small text-muted mt-2 d-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-info-circle text-info me-1.5 fs-6"></i>
                            <span>{{ __('Shows the stored Rx/Tx power and laser state, OLT frame/slot/port, customer bill & Mikrotik status on one screen.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 3: OLT Hardware Status & Active Optical Alarms --}}
        <div class="row g-3">
            {{-- OLT Devices Table --}}
            <div class="col-12 col-xl-7">
                <div class="card card-outline card-info shadow-xs h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-info fs-6 fw-bold mb-0">
                            <i class="bi bi-hdd-rack me-2"></i>{{ __('Configured OLT Devices') }}
                        </h2>
                        <a href="{{ route('network.olts.index') }}" wire:navigate class="badge bg-info-subtle text-info border text-decoration-none">{{ __('Manage Devices') }}</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('OLT Name') }}</th>
                                        <th>{{ __('Brand / Model') }}</th>
                                        <th>{{ __('IP Address') }}</th>
                                        <th>{{ __('PONs') }}</th>
                                        <th>{{ __('ONUs (Online)') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($oltDevices as $device)
                                        <tr>
                                            <td>
                                                <span class="fw-bold text-dark">{{ $device->name }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-dark border">{{ strtoupper($device->brand) }}</span>
                                                <small class="text-muted ms-1">{{ $device->model ?: 'Auto' }}</small>
                                            </td>
                                            <td><code>{{ $device->ip_address }}</code></td>
                                            <td><span class="badge bg-info-subtle text-info border">{{ $device->pon_ports_count }}</span></td>
                                            <td>
                                                <span class="badge bg-success-subtle text-success border">{{ $device->online_onus }} / {{ $device->onus_count }}</span>
                                            </td>
                                            <td>
                                                @if($device->status === 'online')
                                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>{{ __('Online') }}</span>
                                                @else
                                                    <span class="badge bg-secondary"><i class="bi bi-circle me-1"></i>{{ ucfirst($device->status) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                <i class="bi bi-hdd-rack fs-4 d-block mb-1 text-secondary"></i>
                                                {{ __('No OLT devices added yet.') }}
                                                <div class="mt-2">
                                                    <a href="{{ route('network.olts.index') }}" wire:navigate class="btn btn-xs btn-primary px-3 py-1">
                                                        <i class="bi bi-plus-lg me-1"></i>{{ __('Add First OLT') }}
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Recent Network Alarms --}}
            <div class="col-12 col-xl-5">
                <div class="card card-outline card-danger shadow-xs h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-danger fs-6 fw-bold mb-0">
                            <i class="bi bi-bell me-2"></i>{{ __('Active Network Alarms') }}
                        </h2>
                        <a href="{{ route('network.alarms') }}" wire:navigate class="badge bg-danger-subtle text-danger border text-decoration-none">{{ __('View All') }}</a>
                    </div>
                    <div class="card-body p-2">
                        @if($activeAlarms->count() > 0)
                            <div class="d-flex flex-column gap-1.5" style="max-height: 280px; overflow-y: auto;">
                                @foreach($activeAlarms as $alarm)
                                    <div class="p-2 border rounded-2 bg-light shadow-xs d-flex align-items-center justify-content-between" style="font-size: 0.8rem;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-exclamation-triangle-fill text-danger fs-6"></i>
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $alarm->message }}</div>
                                                <div class="small text-muted" style="font-size: 0.7rem;">
                                                    {{ $alarm->device ? $alarm->device->name : 'Network' }} &bull; {{ $alarm->created_at->diffForHumans() }}
                                                </div>
                                            </div>
                                        </div>
                                        <span class="badge bg-danger text-white text-uppercase" style="font-size: 0.65rem;">{{ $alarm->severity }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>
                                <span class="small fw-semibold text-success">{{ __('No active alarms recorded.') }}</span>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">{{ __('Alarms are only raised from stored signal readings.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>