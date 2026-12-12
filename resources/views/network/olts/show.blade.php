<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-hdd-rack-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ $olt->name }}</h1>
                    <p class="small text-muted mb-0">{{ strtoupper($olt->brand) }} {{ $olt->model }} &bull; {{ $olt->ip_address }}</p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="{{ route('network.olts.test', $olt) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-info rounded-pill px-3 py-1 fw-semibold shadow-xs">
                        <i class="bi bi-broadcast me-1"></i>{{ __('Test connection') }}
                    </button>
                </form>
                <a href="{{ route('network.olts.edit', $olt) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-pencil me-1"></i>{{ __('Edit') }}
                </a>
                <a href="{{ route('network.olts.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="card card-outline card-success shadow-xs">
                    <div class="card-header py-2">
                        <h2 class="card-title text-success fs-6 fw-bold mb-0"><i class="bi bi-info-circle me-2"></i>{{ __('Device') }}</h2>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">{{ __('Last test result') }}</span>
                                <span class="badge {{ $olt->status === 'online' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($olt->status ?? 'unknown') }}</span>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">{{ __('Last tested') }}</span>
                                <span>{{ $olt->last_polled_at ? $olt->last_polled_at->diffForHumans() : __('Never') }}</span>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">{{ __('SNMP') }}</span>
                                <span>v{{ $olt->snmp_version }}, {{ __('port') }} {{ $olt->snmp_port }}</span>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">{{ __('Telnet / SSH port') }}</span>
                                <span>{{ $olt->telnet_port ?? '—' }} / {{ $olt->ssh_port ?? '—' }}</span>
                            </li>
                        </ul>
                        @if($olt->last_error)
                            <p class="small text-danger mb-0 mt-2">{{ $olt->last_error }}</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="card card-outline card-info shadow-xs">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-info fs-6 fw-bold mb-0"><i class="bi bi-diagram-3 me-2"></i>{{ __('PON Ports') }}</h2>
                        <span class="badge bg-info-subtle text-info border">{{ $olt->ponPorts->count() }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Port') }}</th>
                                        <th>{{ __('Port Type') }}</th>
                                        <th>{{ __('Oper Status') }}</th>
                                        <th>{{ __('ONUs') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($olt->ponPorts as $port)
                                        <tr>
                                            <td>
                                                <a href="{{ route('network.pons.show', $port) }}" class="fw-bold text-dark font-monospace text-decoration-none" wire:navigate>{{ $port->frame_slot_port }}</a>
                                                <div class="small text-muted">{{ $port->port_name }}</div>
                                            </td>
                                            <td>{{ strtoupper($port->pon_type) }}</td>
                                            <td><span class="badge {{ $port->oper_status === 'up' ? 'bg-success' : 'bg-danger' }}">{{ strtoupper($port->oper_status) }}</span></td>
                                            <td>{{ $port->onus_count }} / {{ $port->max_onus }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('No PON ports recorded for this OLT.') }}</td></tr>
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
