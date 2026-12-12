<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-info text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('PON Port') }} {{ $pon->frame_slot_port }}</h1>
                    <p class="small text-muted mb-0">{{ $pon->device?->name ?? __('OLT deleted') }}{{ $pon->port_name ? ' • '.$pon->port_name : '' }}</p>
                </div>
            </div>
            <div>
                <a href="{{ route('network.pons.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        <div class="card card-outline card-info shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-info fs-6 fw-bold mb-0"><i class="bi bi-hdd-network me-2"></i>{{ __('ONUs on this port') }}</h2>
                <span class="badge bg-info-subtle text-info border">{{ $pon->onus->count() }} / {{ $pon->max_onus }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('ONU ID') }}</th>
                                <th>{{ __('ONU Serial / Model') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Rx Power (ONU)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pon->onus as $onu)
                                <tr>
                                    <td>{{ $onu->onu_id ?? '—' }}</td>
                                    <td>
                                        <a href="{{ route('network.onus.show', $onu) }}" class="fw-bold text-dark text-decoration-none" wire:navigate><code>{{ $onu->sn }}</code></a>
                                        <div class="small text-muted">{{ $onu->model }}</div>
                                    </td>
                                    <td>
                                        @if($onu->customer)
                                            <a href="{{ route('customers.show', $onu->customer->id) }}" class="text-primary text-decoration-none" wire:navigate>{{ $onu->customer->customer_name }}</a>
                                            <div class="small text-muted">{{ $onu->customer_unique_id }}</div>
                                        @else
                                            <span class="badge bg-secondary-subtle text-muted border">{{ __('Unassigned') }}</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $onu->status === 'online' ? 'bg-success' : ($onu->status === 'los' ? 'bg-danger' : 'bg-secondary') }}">{{ ucfirst($onu->status) }}</span></td>
                                    <td>{{ is_null($onu->rx_power) ? '—' : $onu->rx_power.' dBm' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">{{ __('No ONUs recorded on this port.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
