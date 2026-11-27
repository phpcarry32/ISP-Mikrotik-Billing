<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark p-2 rounded-3 shadow-xs">
                    <i class="bi bi-hdd-network-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('ONU / ONT Directory & Optical Signals') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Live laser levels (Rx/Tx dBm), temperature, voltage, and customer binding') }}</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('network.onus.pending') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" wire:navigate>
                    <i class="bi bi-person-plus me-1.5"></i>{{ __('Pending Registration') }}
                </a>
                <a href="{{ route('network.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Dashboard') }}
                </a>
            </div>
        </header>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Filter Bar --}}
        <div class="card card-outline card-primary shadow-xs mb-3">
            <div class="card-body p-2">
                <form action="{{ route('network.onus.index') }}" method="GET" class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="{{ __('Search SN, Cust ID, PPPoE user...') }}" value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="signal" class="form-select form-select-sm">
                            <option value="">{{ __('All Optical Ranges') }}</option>
                            <option value="optimal" {{ request('signal') == 'optimal' ? 'selected' : '' }}>Optimal (-10 to -24 dBm)</option>
                            <option value="warning" {{ request('signal') == 'warning' ? 'selected' : '' }}>Warning (-24 to -27 dBm)</option>
                            <option value="critical" {{ request('signal') == 'critical' ? 'selected' : '' }}>Critical (&lt; -27 dBm)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">{{ __('All Connection States') }}</option>
                            <option value="online" {{ request('status') == 'online' ? 'selected' : '' }}>Online</option>
                            <option value="offline" {{ request('status') == 'offline' ? 'selected' : '' }}>Offline</option>
                            <option value="los" {{ request('status') == 'los' ? 'selected' : '' }}>LOS (Fiber Cut)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">{{ __('Filter') }}</button>
                        @if(request()->hasAny(['search', 'signal', 'status']))
                            <a href="{{ route('network.onus.index') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Clear') }}">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- ONU List Card --}}
        <div class="card card-outline card-warning shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-dark fs-6 fw-bold mb-0">
                    <i class="bi bi-list-check text-warning me-2"></i>{{ __('Monitored Optical Endpoints') }}
                </h2>
                <span class="badge bg-warning-subtle text-dark border">{{ $onus->total() }} {{ __('ONUs') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.83rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('ONU Serial / Model') }}</th>
                                <th>{{ __('OLT & Port') }}</th>
                                <th>{{ __('Customer Binding') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Rx Power (ONU)') }}</th>
                                <th>{{ __('Tx Power') }}</th>
                                <th>{{ __('Temp / Volt') }}</th>
                                <th>{{ __('Last Tested') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($onus as $onu)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-1.5">
                                            <i class="bi bi-hdd-network text-secondary"></i>
                                            <div>
                                                <a href="{{ route('network.onus.show', $onu) }}" class="fw-bold text-dark text-decoration-none" wire:navigate>
                                                    <code>{{ $onu->sn }}</code>
                                                </a>
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $onu->model ?: 'Generic ONT' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $onu->device ? $onu->device->name : 'N/A' }}</span>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            <i class="bi bi-diagram-2 me-1"></i>{{ $onu->frame_slot_port }} : ID {{ $onu->onu_id ?? '0' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if($onu->customer)
                                            <a href="{{ route('customers.show', $onu->customer->id) }}" class="fw-semibold text-primary text-decoration-none" wire:navigate>
                                                {{ $onu->customer->customer_name }}
                                            </a>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                <span class="badge bg-light text-dark border">{{ $onu->customer_unique_id }}</span>
                                                @if($onu->pppoe_username)
                                                    <span class="ms-1 text-secondary">PPPoE: {{ $onu->pppoe_username }}</span>
                                                @endif
                                            </div>
                                        @else

                                            <span class="badge bg-secondary-subtle text-muted border">{{ __('Unassigned') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($onu->status === 'online')
                                            <span class="badge bg-success-subtle text-success border"><i class="bi bi-check-circle-fill me-1"></i>Online</span>
                                        @elseif($onu->status === 'los')
                                            <span class="badge bg-danger text-white"><i class="bi bi-exclamation-octagon-fill me-1"></i>LOS</span>
                                        @else
                                            <span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>Offline</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!is_null($onu->rx_power))
                                            @php
                                                $rx = (float) $onu->rx_power;
                                                $badgeClass = ($rx >= -24.0 && $rx <= -10.0) ? 'bg-success-subtle text-success border-success' : (($rx < -24.0 && $rx >= -27.0) ? 'bg-warning-subtle text-warning border-warning' : 'bg-danger text-white');
                                            @endphp
                                            <span class="badge {{ $badgeClass }} fs-7 px-2 py-1">
                                                <i class="bi bi-broadcast me-1"></i>{{ $onu->rx_power }} dBm
                                            </span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-dark fw-semibold">{{ $onu->tx_power ? $onu->tx_power . ' dBm' : '—' }}</small>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            {{ $onu->temperature ? $onu->temperature . '°C' : '—' }} / {{ $onu->voltage ? $onu->voltage . 'V' : '—' }}
                                        </small>
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $onu->last_signal_check_at ? $onu->last_signal_check_at->diffForHumans() : 'Never' }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('network.onus.signal-check', $onu) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-success py-0 px-1.5" title="{{ __('Query Real-Time Laser/Optical Signal') }}">
                                                    <i class="bi bi-activity"></i> {{ __('Laser Check') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('network.onus.reboot', $onu) }}" method="POST" class="d-inline" onsubmit="return confirm('Reboot this ONU remotely?');">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-warning py-0 px-1.5" title="{{ __('Reboot ONU') }}">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="bi bi-hdd-network fs-2 d-block mb-2 text-secondary"></i>
                                        <p class="mb-2 fw-semibold">{{ __('No ONUs discovered or recorded yet.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($onus->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $onus->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>