<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark p-2 rounded-3 shadow-xs">
                    <i class="bi bi-hdd-network-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('ONU') }} {{ $onu->sn }}</h1>
                    <p class="small text-muted mb-0">{{ $onu->device?->name ?? __('OLT deleted') }} &bull; {{ $onu->frame_slot_port }} : {{ $onu->onu_id ?? '—' }}</p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="{{ route('network.onus.signal-check', $onu) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold shadow-xs">
                        <i class="bi bi-activity me-1"></i>{{ __('Read Signal') }}
                    </button>
                </form>
                <form action="{{ route('network.onus.reboot', $onu) }}" method="POST" onsubmit="return confirm(@js(__('Reboot this ONU?')));">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1 fw-semibold shadow-xs">
                        <i class="bi bi-arrow-repeat me-1"></i>{{ __('Reboot ONU') }}
                    </button>
                </form>
                <a href="{{ route('network.onus.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        <div class="row g-3">
            <div class="col-12 col-lg-5">
                <div class="card card-outline card-warning shadow-xs">
                    <div class="card-header py-2">
                        <h2 class="card-title text-dark fs-6 fw-bold mb-0"><i class="bi bi-info-circle text-warning me-2"></i>{{ __('Stored details') }}</h2>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush small">
                            @foreach([
                                __('Status') => ucfirst($onu->status),
                                __('Model') => $onu->model,
                                __('VLAN ID') => $onu->vlan,
                                __('Rx Power (ONU)') => is_null($onu->rx_power) ? null : $onu->rx_power.' dBm',
                                __('Tx Power') => is_null($onu->tx_power) ? null : $onu->tx_power.' dBm',
                                __('OLT Rx') => is_null($onu->olt_rx_power) ? null : $onu->olt_rx_power.' dBm',
                                __('Temperature') => is_null($onu->temperature) ? null : $onu->temperature.' °C',
                                __('Voltage') => is_null($onu->voltage) ? null : $onu->voltage.' V',
                                __('Last reading') => $onu->last_signal_check_at?->diffForHumans(),
                                __('PPPoE Username') => $onu->customer?->pppUser?->username ?? $onu->pppoe_username,
                            ] as $label => $value)
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">{{ $label }}</span>
                                    <span class="fw-semibold text-dark">{{ filled($value) ? $value : '—' }}</span>
                                </li>
                            @endforeach
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">{{ __('Customer') }}</span>
                                @if($onu->customer)
                                    <a href="{{ route('customers.show', $onu->customer->id) }}" class="fw-semibold text-decoration-none" wire:navigate>{{ $onu->customer->customer_name }} ({{ $onu->customer_unique_id }})</a>
                                @else
                                    <a href="{{ route('network.onus.pending') }}" class="text-decoration-none" wire:navigate>{{ __('Link Customer') }}</a>
                                @endif
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-7">
                <div class="card card-outline card-secondary shadow-xs">
                    <div class="card-header py-2">
                        <h2 class="card-title text-secondary fs-6 fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>{{ __('Stored signal readings') }}</h2>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0" style="font-size: 0.8rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Timestamp') }}</th>
                                        <th>{{ __('Rx Power (ONU)') }}</th>
                                        <th>{{ __('Tx Power') }}</th>
                                        <th>{{ __('OLT Rx') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($onu->opticalHistories as $h)
                                        <tr>
                                            <td>{{ $h->checked_at->format('d M Y, h:i A') }}</td>
                                            <td>{{ is_null($h->rx_power) ? '—' : $h->rx_power.' dBm' }}</td>
                                            <td>{{ is_null($h->tx_power) ? '—' : $h->tx_power.' dBm' }}</td>
                                            <td>{{ is_null($h->olt_rx_power) ? '—' : $h->olt_rx_power.' dBm' }}</td>
                                            <td>{{ $h->status }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center py-4 text-muted">{{ __('No readings stored.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
