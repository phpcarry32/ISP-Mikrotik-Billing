<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-cpu-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Configuration & Audit Jobs') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Audit log of dispatched OLT commands, reboots, and automated SNMP polling') }}</p>
                </div>
            </div>
            <div>
                <a href="{{ route('network.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Dashboard') }}
                </a>
            </div>
        </header>

        <div class="card card-outline card-secondary shadow-xs">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h2 class="card-title text-secondary fs-6 fw-bold mb-0">
                    <i class="bi bi-terminal-split me-2"></i>{{ __('Dispatched Command History') }}
                </h2>
                <span class="badge bg-light text-muted border">{{ $jobs->total() }} {{ __('Jobs') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Time') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('Target OLT / Device') }}</th>
                                <th>{{ __('Target ONU') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Output / Execution Log') }}</th>
                                <th>{{ __('Initiated By') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($jobs as $job)
                                <tr>
                                    <td>
                                        <small class="text-muted">{{ $job->created_at->format('d M, h:i A') }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">{{ $job->action }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $job->device ? $job->device->name : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @if($job->onu)
                                            <code>{{ $job->onu->sn }}</code>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($job->status === 'completed')
                                            <span class="badge bg-success-subtle text-success border">{{ __('Completed') }}</span>
                                        @elseif($job->status === 'failed')
                                            <span class="badge bg-danger-subtle text-danger border">{{ __('Failed') }}</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-dark border">{{ ucfirst($job->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <code class="small text-truncate d-inline-block" style="max-width: 320px;">
                                            {{ $job->log_output ?: 'None' }}
                                        </code>
                                    </td>
                                    <td>
                                        <small class="text-secondary">{{ $job->initiated_by ?: 'System' }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-clock-history fs-2 d-block mb-2 text-secondary"></i>
                                        <p class="mb-0 fw-semibold">{{ __('No jobs dispatched yet.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($jobs->hasPages())
                <div class="card-footer py-2 bg-white">
                    {{ $jobs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>