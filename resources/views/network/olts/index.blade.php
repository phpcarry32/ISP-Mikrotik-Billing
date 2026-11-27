<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-hdd-rack-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('OLT Devices') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Manage optical line terminals, connections, and hardware polling') }}</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('network.olts.create') }}" class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" wire:navigate>
                    <i class="bi bi-plus-circle me-1.5"></i>{{ __('Add New OLT') }}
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
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card card-outline card-success shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-success fs-6 fw-bold mb-0">
                    <i class="bi bi-list-columns-reverse me-2"></i>{{ __('Registered OLT Terminals') }}
                </h2>
                <span class="badge bg-success-subtle text-success border">{{ $devices->total() }} {{ __('Total') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Brand / Model') }}</th>
                                <th>{{ __('IP Address') }}</th>
                                <th>{{ __('SNMP / Ports') }}</th>
                                <th>{{ __('PONs') }}</th>
                                <th>{{ __('ONUs (Online)') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Last Polled') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($devices as $dev)
                                <tr>
                                    <td>
                                        <a href="{{ route('network.olts.show', $dev) }}" class="fw-bold text-dark text-decoration-none" wire:navigate>
                                            {{ $dev->name }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark border">{{ strtoupper($dev->brand) }}</span>
                                        <small class="text-muted ms-1">{{ $dev->model ?: 'Generic' }}</small>
                                    </td>
                                    <td><code>{{ $dev->ip_address }}</code></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">Port: {{ $dev->snmp_port }}</span>
                                        <span class="badge bg-light text-muted border">{{ $dev->snmp_community }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('network.pons.index', ['olt_id' => $dev->id]) }}" class="badge bg-info-subtle text-info border text-decoration-none" wire:navigate>
                                            {{ $dev->pon_ports_count }} {{ __('PONs') }}
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ route('network.onus.index', ['search' => $dev->name]) }}" class="badge bg-success-subtle text-success border text-decoration-none" wire:navigate>
                                            {{ $dev->online_onus }} / {{ $dev->onus_count }}
                                        </a>
                                    </td>
                                    <td>
                                        @if($dev->status === 'online')
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>{{ __('Online') }}</span>
                                        @else
                                            <span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>{{ ucfirst($dev->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $dev->last_polled_at ? $dev->last_polled_at->diffForHumans() : __('Never') }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('network.olts.test', $dev) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-info py-0 px-2" title="{{ __('Test Ping / SNMP') }}">
                                                    <i class="bi bi-broadcast"></i> {{ __('Ping') }}
                                                </button>
                                            </form>
                                            <a href="{{ route('network.olts.edit', $dev) }}" class="btn btn-xs btn-outline-primary py-0 px-2" wire:navigate title="{{ __('Edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('network.olts.destroy', $dev) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this OLT?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2" title="{{ __('Delete') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="bi bi-hdd-rack fs-2 d-block mb-2 text-secondary"></i>
                                        <p class="mb-2 fw-semibold">{{ __('No OLT devices added yet.') }}</p>
                                        <a href="{{ route('network.olts.create') }}" class="btn btn-sm btn-primary px-3" wire:navigate>
                                            <i class="bi bi-plus-lg me-1"></i>{{ __('Add Your First OLT') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($devices->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $devices->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>