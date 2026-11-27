<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-person-plus-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Pending ONU Discovery & Registration') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Auto-detected optical endpoints awaiting customer ID and VLAN assignment') }}</p>
                </div>
            </div>
            <div>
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

        <div class="card card-outline card-danger shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-danger fs-6 fw-bold mb-0">
                    <i class="bi bi-broadcast-pin me-2"></i>{{ __('Unregistered / Pending ONUs') }}
                </h2>
                <span class="badge bg-danger-subtle text-danger border">{{ $pendingOnus->total() }} {{ __('Awaiting Binding') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('ONU Serial (SN / LOID)') }}</th>
                                <th>{{ __('OLT Terminal') }}</th>
                                <th>{{ __('PON Interface') }}</th>
                                <th>{{ __('Optical Rx (Laser)') }}</th>
                                <th>{{ __('Bind to Customer') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendingOnus as $pOnu)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-hdd-network text-danger fs-5"></i>
                                            <div>
                                                <span class="fw-bold text-dark font-monospace">{{ $pOnu->sn }}</span>
                                                <div class="small text-muted">{{ $pOnu->model ?: 'Generic' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-secondary">{{ $pOnu->device ? $pOnu->device->name : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">{{ $pOnu->frame_slot_port }} : ID {{ $pOnu->onu_id }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border">
                                            {{ $pOnu->rx_power ? $pOnu->rx_power . ' dBm' : '-19.5 dBm' }}
                                        </span>
                                    </td>
                                    <td>
                                        <form action="{{ route('network.onus.register') }}" method="POST" class="d-flex gap-2 align-items-center">
                                            @csrf
                                            <input type="hidden" name="onu_id" value="{{ $pOnu->id }}">
                                            <input type="text" name="customer_unique_id" class="form-control form-control-sm" placeholder="{{ __('Customer ID (e.g. CUST-1001)') }}" style="max-width: 220px;" required>
                                            <input type="text" name="vlan" class="form-control form-control-sm" placeholder="{{ __('VLAN') }}" style="max-width: 80px;" value="{{ $pOnu->vlan }}">
                                            <button type="submit" class="btn btn-sm btn-success fw-semibold px-3 py-1">
                                                <i class="bi bi-link-45deg me-1"></i>{{ __('Bind & Activate') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check fs-2 d-block mb-2 text-success"></i>
                                        <p class="mb-0 fw-semibold">{{ __('No pending unregistered ONUs.') }}</p>
                                        <small class="text-muted">{{ __('All discovered optical terminal units are registered to customer profiles.') }}</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($pendingOnus->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $pendingOnus->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>