<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-info text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('PON Ports Directory') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Physical fiber trunks, SFP module status, and connected ONU loads') }}</p>
                </div>
            </div>
            <div>
                <a href="{{ route('network.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Dashboard') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        <div class="card card-outline card-info shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-info fs-6 fw-bold mb-0">
                    <i class="bi bi-list-nested me-2"></i>{{ __('All PON Interfaces') }}
                </h2>
                <span class="badge bg-info-subtle text-info border">{{ $ports->total() }} {{ __('Ports') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Port Name / Identifier') }}</th>
                                <th>{{ __('OLT Device') }}</th>
                                <th>{{ __('Port Type') }}</th>
                                <th>{{ __('Oper Status') }}</th>
                                <th>{{ __('Admin State') }}</th>
                                <th>{{ __('Connected ONUs') }}</th>
                                <th>{{ __('Max Capacity') }}</th>
                                <th>{{ __('Tx Power (SFP)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ports as $port)
                                <tr>
                                    <td>
                                        <a href="{{ route('network.pons.show', $port) }}" class="fw-bold text-dark font-monospace text-decoration-none" wire:navigate>{{ $port->frame_slot_port }}</a>
                                        @if($port->port_name)
                                            <div class="small text-muted">{{ $port->port_name }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-secondary">{{ $port->device ? $port->device->name : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ strtoupper($port->pon_type) }}</span>
                                    </td>
                                    <td>
                                        @if($port->oper_status === 'up')
                                            <span class="badge bg-success"><i class="bi bi-arrow-up me-1"></i>UP</span>
                                        @else
                                            <span class="badge bg-danger"><i class="bi bi-arrow-down me-1"></i>DOWN</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border">{{ ucfirst($port->admin_status) }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('network.onus.index', ['search' => $port->frame_slot_port]) }}" class="badge bg-primary-subtle text-primary border text-decoration-none" wire:navigate>
                                            {{ $port->onus_count }} {{ __('ONUs') }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                @php
                                                    $pct = $port->max_onus > 0 ? min(100, round(($port->onus_count / $port->max_onus) * 100)) : 0;
                                                @endphp
                                                <div class="progress-bar bg-info" style="width: {{ $pct }}%"></div>
                                            </div>
                                            <small class="text-muted" style="font-size: 0.7rem;">{{ $port->max_onus }} max</small>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="fw-bold text-dark">{{ $port->tx_power ? $port->tx_power . ' dBm' : '—' }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-diagram-3 fs-2 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0 fw-semibold">{{ __('No PON ports discovered yet.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($ports->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $ports->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>