<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-bell-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Network & Optical Alarms') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Fiber degradation, dying gasp, high attenuation, and critical LOS events') }}</p>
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
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ __('Optical Alarm Log') }}
                </h2>
                <span class="badge bg-danger-subtle text-danger border">{{ $alarms->total() }} {{ __('Total Alarms') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Time') }}</th>
                                <th>{{ __('Severity') }}</th>
                                <th>{{ __('OLT Device') }}</th>
                                <th>{{ __('ONU / Customer') }}</th>
                                <th>{{ __('Alarm Message') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($alarms as $alarm)
                                <tr>
                                    <td>
                                        <small class="text-muted">{{ $alarm->created_at->format('d M, h:i A') }}</small>
                                    </td>
                                    <td>
                                        @if($alarm->severity === 'critical')
                                            <span class="badge bg-danger text-white text-uppercase">{{ $alarm->severity }}</span>
                                        @elseif($alarm->severity === 'warning')
                                            <span class="badge bg-warning text-dark text-uppercase">{{ $alarm->severity }}</span>
                                        @else
                                            <span class="badge bg-info text-white text-uppercase">{{ $alarm->severity }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $alarm->device ? $alarm->device->name : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @if($alarm->onu)
                                            <code>{{ $alarm->onu->sn }}</code>
                                            @if($alarm->onu->customer)
                                                <small class="d-block text-muted">{{ $alarm->onu->customer->customer_name }}</small>
                                            @endif

                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark">{{ $alarm->message }}</span>
                                    </td>
                                    <td>
                                        @if($alarm->is_cleared)
                                            <span class="badge bg-secondary-subtle text-muted border">{{ __('Cleared') }}</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border">{{ __('Active') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if(!$alarm->is_cleared)
                                            <form action="{{ route('network.alarms.clear', $alarm) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-secondary py-0 px-2">
                                                    <i class="bi bi-check2"></i> {{ __('Clear') }}
                                                </button>
                                            </form>
                                        @else
                                            <small class="text-muted">{{ $alarm->cleared_at ? $alarm->cleared_at->diffForHumans() : '' }}</small>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check fs-2 d-block mb-2 text-success"></i>
                                        <p class="mb-0 fw-semibold">{{ __('No alarms recorded.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($alarms->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $alarms->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>