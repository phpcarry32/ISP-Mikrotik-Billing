<div class="customer-profile-page py-3">
    @php
        $customerName = $customer->customer_name ?? __('Unnamed Customer');
        $billing = $customer->billing;
        $ppp = $customer->pppUser;
        $onu = $customer->primaryOnu;
        $reseller = $customer->reseller;
        $package = $customer->package;

        // Status determinations
        $isPaid = $billing ? ($billing->due_amount <= 0) : true;
        $billingBadge = $isPaid ? 'success' : 'danger';
        $billingText = $isPaid ? __('Paid') : __('Due: :amt', ['amt' => number_format($billing->due_amount ?? 0, 2)]);

        $pppStatus = $ppp ? ($ppp->status ?? 'Active') : 'No Secret';
        $pppBadge = ($pppStatus === 'Active' || $pppStatus === '1') ? 'success' : 'secondary';

        $onuStatus = $onu ? ($onu->status ?? 'online') : 'Unassigned';
        $onuBadge = ($onuStatus === 'online' || $onuStatus === 'up') ? 'success' : ($onu ? 'danger' : 'secondary');
    @endphp

    {{-- Breadcrumb & Top Bar --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-secondary" wire:navigate title="{{ __('Back to Customers') }}">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="h5 mb-0 fw-bold text-dark">
                <i class="bi bi-person-badge text-primary me-2"></i>{{ __('Customer Profile') }}: <span class="text-primary">{{ $customerName }}</span>
            </h1>
            <span class="badge text-bg-secondary">{{ $customer->customer_unique_id }}</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button wire:click="openPaymentModal" class="btn btn-sm btn-success">
                <i class="bi bi-cash-coin me-1"></i>{{ __('Record Payment') }}
            </button>
            <button wire:click="openTicketModal" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-ticket-detailed me-1"></i>{{ __('New Ticket') }}
            </button>
            <button wire:click="runDiagnostics" wire:loading.attr="disabled" class="btn btn-sm btn-outline-info">
                <i class="bi bi-activity me-1" wire:loading.remove wire:target="runDiagnostics"></i>
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="runDiagnostics"></span>
                {{ __('Run Diagnostics') }}
            </button>
            <a href="{{ route('customers.edit', $customerId) }}" class="btn btn-sm btn-primary">
                <i class="bi bi-pencil-square me-1"></i>{{ __('Edit Customer') }}
            </a>
        </div>
    </div>

    {{-- 1. Profile Header Card (AdminLTE 4) --}}
    <div class="card card-outline card-primary mb-3">
        <div class="card-body p-3">
            <div class="row align-items-center gy-3">
                <div class="col-auto">
                    <div class="position-relative">
                        @if(!empty($customer->photo_url))
                            <img src="{{ asset($customer->photo_url) }}" alt="{{ $customerName }}" class="rounded-circle border border-2 border-primary" style="width: 80px; height: 80px; object-fit: cover;">
                        @else
                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-3 border border-2 border-primary" style="width: 80px; height: 80px;">
                                {{ strtoupper(substr($customerName, 0, 1)) }}
                            </div>
                        @endif
                        <span class="position-absolute bottom-0 end-0 p-1 bg-{{ $customer->status === 'active' ? 'success' : 'secondary' }} border border-light rounded-circle" style="width: 16px; height: 16px;" title="{{ ucfirst($customer->status) }}"></span>
                    </div>
                </div>

                <div class="col">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <h2 class="h5 fw-bold mb-0 text-dark">{{ $customerName }}</h2>
                        <span class="badge bg-primary">{{ $customer->customer_unique_id }}</span>
                        @if($reseller)
                            <span class="badge text-bg-dark"><i class="bi bi-shop me-1"></i>{{ $reseller->company ?: $reseller->user->name ?? 'Reseller' }}</span>
                        @endif
                    </div>
                    <div class="text-muted small d-flex flex-wrap gap-3 mb-2">
                        <span><i class="bi bi-telephone-fill me-1 text-primary"></i>{{ $customer->mobile ?? __('N/A') }}</span>
                        @if($customer->email)
                            <span><i class="bi bi-envelope-fill me-1 text-primary"></i>{{ $customer->email }}</span>
                        @endif
                        <span><i class="bi bi-geo-alt-fill me-1 text-danger"></i>{{ $customer->address ?? __('No address specified') }}</span>
                        @if($package)
                            <span><i class="bi bi-speedometer2 me-1 text-info"></i>{{ $package->name }} ({{ $package->bandwidth ?? 'N/A' }})</span>
                        @endif
                    </div>

                    {{-- 3 Separate Status Indicators --}}
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="badge text-bg-{{ $billingBadge }} px-2 py-1">
                            <i class="bi bi-cash-stack me-1"></i>{{ __('Billing') }}: {{ $billingText }}
                        </span>
                        <span class="badge text-bg-{{ $pppBadge }} px-2 py-1">
                            <i class="bi bi-router-fill me-1"></i>{{ __('MikroTik') }}: {{ $pppStatus }}
                        </span>
                        <span class="badge text-bg-{{ $onuBadge }} px-2 py-1">
                            <i class="bi bi-hdd-network-fill me-1"></i>{{ __('ONU') }}: {{ ucfirst($onuStatus) }}
                        </span>
                        @if($customer->connection_date)
                            <span class="badge text-bg-light border text-muted px-2 py-1">
                                <i class="bi bi-calendar3 me-1"></i>{{ __('Joined') }}: {{ \Carbon\Carbon::parse($customer->connection_date)->format('d M, Y') }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Nav Tabs inside Card Header / Footer --}}
        <div class="card-footer bg-light p-0 border-top">
            <ul class="nav nav-tabs nav-tabs-bordered border-0 px-3 pt-2" role="tablist">
                <li class="nav-item">
                    <button wire:click="setTab('overview')" class="nav-link py-2 {{ $activeTab === 'overview' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-grid-fill me-1"></i>{{ __('Overview') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('billing')" class="nav-link py-2 {{ $activeTab === 'billing' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-receipt me-1"></i>{{ __('Billing & Ledger') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('mikrotik')" class="nav-link py-2 {{ $activeTab === 'mikrotik' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-router me-1"></i>{{ __('MikroTik Session') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('optical')" class="nav-link py-2 {{ $activeTab === 'optical' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-hdd-network me-1"></i>{{ __('OLT & Optical') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('diagnostics')" class="nav-link py-2 {{ $activeTab === 'diagnostics' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-heart-pulse me-1"></i>{{ __('Diagnostics') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('tickets')" class="nav-link py-2 {{ $activeTab === 'tickets' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-ticket-detailed me-1"></i>{{ __('Support Tickets') }}
                        @if($tickets->count() > 0)
                            <span class="badge text-bg-warning ms-1">{{ $tickets->count() }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('activity')" class="nav-link py-2 {{ $activeTab === 'activity' ? 'active fw-bold text-primary' : 'text-secondary' }}">
                        <i class="bi bi-clock-history me-1"></i>{{ __('Activity & Logs') }}
                    </button>
                </li>
            </ul>
        </div>
    </div>

    {{-- Diagnostic Alert Banner if Log Exists --}}
    @if(!empty($diagnosticLog))
        <div class="card card-outline card-info mb-3">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h3 class="card-title fs-6 mb-0 text-info fw-bold">
                    <i class="bi bi-terminal me-2"></i>{{ __('Diagnostic Results') }}
                </h3>
                <button type="button" class="btn-close" wire:click="$set('diagnosticLog', [])" aria-label="Close"></button>
            </div>
            <div class="card-body p-2 bg-dark text-light font-monospace small" style="max-height: 200px; overflow-y: auto;">
                @foreach($diagnosticLog as $entry)
                    <div class="mb-1">
                        <span class="text-muted">[{{ $entry['time'] }}]</span>
                        @if($entry['type'] === 'success')
                            <span class="text-success fw-bold">[OK]</span>
                        @elseif($entry['type'] === 'danger')
                            <span class="text-danger fw-bold">[FAIL]</span>
                        @elseif($entry['type'] === 'warning')
                            <span class="text-warning fw-bold">[WARN]</span>
                        @else
                            <span class="text-info fw-bold">[INFO]</span>
                        @endif
                        <span>{{ $entry['message'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- TAB CONTENTS --}}

    {{-- TAB 1: OVERVIEW --}}
    @if($activeTab === 'overview')
        {{-- 4 Info-Boxes --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-none border">
                    <span class="info-box-icon text-bg-primary"><i class="bi bi-calendar-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted small text-uppercase fw-semibold">{{ __('Monthly Bill') }}</span>
                        <span class="info-box-number fs-5 fw-bold">{{ number_format($billing->monthly_rent ?? 0, 2) }}</span>
                        <span class="text-muted small">{{ __('Package') }}: {{ $package->name ?? 'Standard' }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-none border">
                    <span class="info-box-icon text-bg-success"><i class="bi bi-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted small text-uppercase fw-semibold">{{ __('Total Paid') }}</span>
                        <span class="info-box-number fs-5 fw-bold text-success">{{ number_format($billing->paid_amount ?? 0, 2) }}</span>
                        <span class="text-muted small">{{ __('Advance') }}: {{ number_format($billing->advance ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-none border">
                    <span class="info-box-icon text-bg-{{ ($billing->due_amount ?? 0) > 0 ? 'danger' : 'secondary' }}"><i class="bi bi-exclamation-triangle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted small text-uppercase fw-semibold">{{ __('Outstanding Due') }}</span>
                        <span class="info-box-number fs-5 fw-bold {{ ($billing->due_amount ?? 0) > 0 ? 'text-danger' : 'text-dark' }}">
                            {{ number_format($billing->due_amount ?? 0, 2) }}
                        </span>
                        <span class="text-muted small">{{ __('Total Bill') }}: {{ number_format($billing->total_amount ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box shadow-none border">
                    <span class="info-box-icon text-bg-info"><i class="bi bi-reception-4"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted small text-uppercase fw-semibold">{{ __('Optical Signal') }}</span>
                        <span class="info-box-number fs-5 fw-bold">
                            @if($onu && $onu->rx_power)
                                <span class="{{ $onu->rx_power < -26 ? 'text-danger' : 'text-success' }}">{{ $onu->rx_power }} dBm</span>
                            @else
                                <span class="text-muted fs-6">{{ __('No Data') }}</span>
                            @endif
                        </span>
                        <span class="text-muted small">{{ __('Tx') }}: {{ $onu->tx_power ?? 'N/A' }} dBm</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Overview Cards Row --}}
        <div class="row g-3">
            {{-- Personal & Connection Info --}}
            <div class="col-12 col-lg-6">
                <div class="card card-outline card-secondary h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0 fw-bold">
                            <i class="bi bi-person-lines-fill me-2 text-secondary"></i>{{ __('Personal & Installation Info') }}
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                <tr>
                                    <th class="w-35 text-muted ps-3">{{ __('Full Name') }}</th>
                                    <td class="fw-semibold">{{ $customer->customer_name }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Customer ID') }}</th>
                                    <td><code>{{ $customer->customer_unique_id }}</code></td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Primary Mobile') }}</th>
                                    <td>{{ $customer->mobile ?? '---' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Alternative Mobile') }}</th>
                                    <td>{{ $customer->alternative_mobile ?? '---' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Email Address') }}</th>
                                    <td>{{ $customer->email ?? '---' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('NID / Identification') }}</th>
                                    <td>{{ $customer->identification_no ?? '---' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Parents / Spouse') }}</th>
                                    <td>{{ $customer->parents_name ?: ($customer->spouse_name ?: '---') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Installation Address') }}</th>
                                    <td>{{ $customer->address ?? '---' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Reseller / Partner') }}</th>
                                    <td>{{ $reseller ? ($reseller->company ?: ($reseller->user->name ?? __('Reseller'))) : __('Direct Customer') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- MikroTik & Network Info --}}
            <div class="col-12 col-lg-6">
                <div class="card card-outline card-secondary h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0 fw-bold">
                            <i class="bi bi-router-fill me-2 text-primary"></i>{{ __('Network & Session Status') }}
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                <tr>
                                    <th class="w-35 text-muted ps-3">{{ __('PPPoE Username') }}</th>
                                    <td class="fw-bold">{{ $ppp->username ?? __('No PPP Account') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('PPPoE Password') }}</th>
                                    <td>
                                        @if($ppp && $ppp->password)
                                            <span class="me-2">{{ $showSecret ? $ppp->password : '••••••••' }}</span>
                                            <button type="button" wire:click="toggleSecret" class="btn btn-xs btn-outline-secondary py-0 px-1" title="Toggle password view">
                                                <i class="bi {{ $showSecret ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                            </button>
                                        @else
                                            <span class="text-muted">---</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Gateway Router') }}</th>
                                    <td>{{ $ppp->router_name ?? __('Default Router') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Profile / Service') }}</th>
                                    <td>{{ $ppp->profile ?? ($package->name ?? '---') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Caller ID / MAC') }}</th>
                                    <td><code>{{ $ppp->caller_id ?? 'Auto / Dynamic' }}</code></td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Assigned Remote IP') }}</th>
                                    <td><code>{{ $ppp->remote_address ?? 'Dynamic IP' }}</code></td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('OLT Device & Port') }}</th>
                                    <td>{{ $onu ? ($onu->device->name ?? 'OLT') . ' (' . ($onu->frame_slot_port ?? 'PON') . ')' : __('Not assigned') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('ONU Serial / Model') }}</th>
                                    <td>{{ $onu ? ($onu->sn . ' [' . ($onu->model ?? 'ONU') . ']') : __('No ONU linked') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted ps-3">{{ __('Auto Disable Date') }}</th>
                                    <td>
                                        @if($customer->billing && $customer->billing->auto_disabled)
                                            <span class="badge text-bg-warning">{{ $customer->billing->auto_disabled }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ __('Disabled') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 2: BILLING & LEDGER --}}
    @if($activeTab === 'billing')
        {{-- Billing Stats & Financial Chart Row --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-5">
                <div class="card card-outline card-success h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0 fw-bold">
                            <i class="bi bi-wallet2 me-2 text-success"></i>{{ __('Billing & Account Summary') }}
                        </h3>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush mb-3">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">{{ __('Monthly Plan Rate') }}</span>
                                <span class="fw-bold">{{ number_format($billing->monthly_rent ?? 0, 2) }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">{{ __('Total Invoiced') }}</span>
                                <span>{{ number_format($billing->total_amount ?? 0, 2) }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">{{ __('Total Collected') }}</span>
                                <span class="text-success fw-bold">{{ number_format($billing->paid_amount ?? 0, 2) }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">{{ __('Current Due') }}</span>
                                <span class="fw-bold {{ ($billing->due_amount ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($billing->due_amount ?? 0, 2) }}
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">{{ __('Advance Balance') }}</span>
                                <span>{{ number_format($billing->advance ?? 0, 2) }}</span>
                            </li>
                        </ul>
                        <button wire:click="openPaymentModal" class="btn btn-success w-100">
                            <i class="bi bi-cash-stack me-1"></i>{{ __('Record Quick Collection') }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card card-outline card-info h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h3 class="card-title fs-6 mb-0 fw-bold">
                            <i class="bi bi-graph-up-arrow me-2 text-info"></i>{{ __('Billing vs Collection Trend') }}
                        </h3>
                        <span class="badge text-bg-light border text-muted">{{ __('Recent Months') }}</span>
                    </div>
                    <div class="card-body p-2">
                        <div id="financialTrendChart" style="min-height: 220px;" wire:ignore></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ledger Table Card with Date Filter --}}
        <div class="card card-outline card-secondary">
            <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-receipt-cutoff me-2 text-secondary"></i>{{ __('Itemized Ledger Transactions') }}
                </h3>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <input type="date" wire:model.live="ledgerStartDate" class="form-control form-control-sm" style="width: 140px;" placeholder="From date">
                    <input type="date" wire:model.live="ledgerEndDate" class="form-control form-control-sm" style="width: 140px;" placeholder="To date">
                    @if($ledgerStartDate || $ledgerEndDate)
                        <button wire:click="$set('ledgerStartDate', ''); $set('ledgerEndDate', '');" class="btn btn-sm btn-outline-secondary py-1" title="Clear filter">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('Date / Time') }}</th>
                                <th>{{ __('Transaction / Month') }}</th>
                                <th>{{ __('Collected By') }}</th>
                                <th class="text-end">{{ __('Collected (Credit)') }}</th>
                                <th class="text-end">{{ __('Discount') }}</th>
                                <th class="text-end pe-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($collections as $col)
                                <tr>
                                    <td class="ps-3 text-muted small">{{ $col->collection_date ? \Carbon\Carbon::parse($col->collection_date)->format('d M, Y H:i') : ($col->created_at ? $col->created_at->format('d M, Y H:i') : '---') }}</td>
                                    <td>
                                        <span class="badge text-bg-primary me-1"><i class="bi bi-cash me-1"></i>{{ __('Payment') }}</span> 
                                        {{ $col->month_year ?? 'Standard Bill' }}
                                    </td>
                                    <td class="small text-muted">{{ $col->collected_by ?? 'Admin' }}</td>
                                    <td class="text-end text-success fw-bold">{{ number_format($col->collection_amount ?? 0, 2) }}</td>
                                    <td class="text-end">{{ number_format($col->discount ?? 0, 2) }}</td>
                                    <td class="text-end pe-3">
                                        <span class="badge text-bg-success">{{ ucfirst($col->payment_status ?? 'Paid') }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted small">
                                        <i class="bi bi-info-circle fs-5 d-block mb-1"></i>
                                        {{ __('No collection entries found for the selected period.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: MIKROTIK SESSION --}}
    @if($activeTab === 'mikrotik')
        <div class="card card-outline card-primary mb-3">
            <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-router-fill me-2 text-primary"></i>{{ __('MikroTik PPP Secret & Live Session') }}
                </h3>
                <div class="d-flex align-items-center gap-2">
                    <button wire:click="fetchMikrotikSession" wire:loading.attr="disabled" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-clockwise me-1" wire:loading.remove wire:target="fetchMikrotikSession"></i>
                        <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="fetchMikrotikSession"></span>
                        {{ __('Refresh Session') }}
                    </button>
                    @if($liveSession && empty($liveSession['isOffline']))
                        <button wire:click="disconnectSession" wire:confirm="Are you sure you want to disconnect this active session?" class="btn btn-sm btn-danger">
                            <i class="bi bi-power me-1"></i>{{ __('Disconnect Session') }}
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if($sessionMessage)
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i>{{ $sessionMessage }}
                    </div>
                @endif

                @if($liveSession && !empty($liveSession['isOffline']))
                    <div class="alert alert-secondary py-2 small mb-3">
                        <i class="bi bi-slash-circle me-1"></i>{{ $liveSession['message'] }}
                    </div>
                @elseif($liveSession && empty($liveSession['isOffline']))
                    <div class="alert alert-success py-2 d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <strong>{{ __('Live Session Active:') }}</strong> {{ __('Uptime') }}: <code>{{ $liveSession['uptime'] }}</code> | {{ __('IP') }}: <code>{{ $liveSession['address'] }}</code>
                        </div>
                        <span class="badge text-bg-success">{{ __('ONLINE') }}</span>
                    </div>
                @endif

                @if($ppp)
                    <div class="row g-3">
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('PPP Username') }}</span>
                                    <span class="fw-bold">{{ $ppp->username }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Router') }}</span>
                                    <span>{{ $ppp->router_name ?? 'Default' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Profile') }}</span>
                                    <span class="badge text-bg-info">{{ $ppp->profile ?? 'default' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Service') }}</span>
                                    <span>{{ $ppp->service ?? 'pppoe' }}</span>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Local IP Address') }}</span>
                                    <code>{{ $ppp->local_address ?? 'Auto' }}</code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Remote IP Address') }}</span>
                                    <code>{{ $ppp->remote_address ?? 'Dynamic Pool' }}</code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Caller ID (Bind MAC)') }}</span>
                                    <code>{{ $ppp->caller_id ?? 'Not bound' }}</code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Last Disconnect Info') }}</span>
                                    <span class="text-muted small">{{ $ppp->comment ?? __('Normal / No event recorded') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ __('No MikroTik PPPoE account is assigned to this customer.') }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB 4: OLT & OPTICAL --}}
    @if($activeTab === 'optical')
        <div class="card card-outline card-info mb-3">
            <div class="card-header py-2">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-hdd-network-fill me-2 text-info"></i>{{ __('OLT & ONU Optical Telemetry') }}
                </h3>
            </div>
            <div class="card-body">
                @if($onu)
                    {{-- Signal Quality Gauge Progress Bar --}}
                    @php
                        $rxVal = (float)($onu->rx_power ?? -30);
                        // Standard GPON Rx ranges: -8 to -27 dBm
                        $rxPercent = max(5, min(100, (($rxVal + 30) / 22) * 100));
                        $rxColor = ($rxVal >= -24 && $rxVal <= -8) ? 'success' : (($rxVal >= -27) ? 'warning' : 'danger');
                    @endphp
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold small text-muted">{{ __('Optical Signal Quality (Rx Power):') }}</span>
                            <span class="badge text-bg-{{ $rxColor }} fs-6">{{ $onu->rx_power ? $onu->rx_power . ' dBm' : 'N/A' }}</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-{{ $rxColor }}" role="progressbar" style="width: {{ $rxPercent }}%;" aria-valuenow="{{ $rxPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between text-muted small mt-1" style="font-size: 0.75rem;">
                            <span>{{ __('Critical (< -27 dBm)') }}</span>
                            <span>{{ __('Warning (-25 to -27 dBm)') }}</span>
                            <span>{{ __('Optimal (-8 to -24 dBm)') }}</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('OLT Device') }}</span>
                                    <span class="fw-bold">{{ $onu->device->name ?? 'OLT Gateway' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('PON Port / Slot') }}</span>
                                    <span>{{ $onu->frame_slot_port ?? 'PON 1' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('ONU ID') }}</span>
                                    <span>#{{ $onu->onu_id ?? '1' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Serial Number (SN)') }}</span>
                                    <code>{{ $onu->sn ?? 'N/A' }}</code>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('ONU Rx Power') }}</span>
                                    <span class="fw-bold text-{{ $rxColor }}">
                                        {{ $onu->rx_power ? $onu->rx_power . ' dBm' : __('N/A') }}
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('ONU Tx Power') }}</span>
                                    <span class="fw-semibold">{{ $onu->tx_power ? $onu->tx_power . ' dBm' : __('N/A') }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('OLT Rx Power') }}</span>
                                    <span class="fw-semibold">{{ $onu->olt_rx_power ? $onu->olt_rx_power . ' dBm' : __('N/A') }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">{{ __('Last Check Time') }}</span>
                                    <span class="text-muted small">{{ $onu->last_signal_check_at ? $onu->last_signal_check_at->format('d M, Y H:i') : __('Never') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                @else
                    <div class="alert alert-secondary mb-0">
                        <i class="bi bi-info-circle me-2"></i>{{ __('No ONU hardware device is linked to this customer profile yet.') }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB 5: DIAGNOSTICS --}}
    @if($activeTab === 'diagnostics')
        <div class="card card-outline card-warning">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-heart-pulse-fill me-2 text-warning"></i>{{ __('Customer Line Diagnostics') }}
                </h3>
                <button wire:click="runDiagnostics" class="btn btn-sm btn-warning">
                    <i class="bi bi-arrow-repeat me-1"></i>{{ __('Start Full Diagnostics') }}
                </button>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    {{ __('Executes reachability checks on Gateway Router, validates PPPoE user status in database, and reads current optical signals without impacting live network traffic.') }}
                </p>

                <div class="border rounded p-3 bg-light">
                    <h6 class="fw-bold mb-2">{{ __('Diagnostic Checkpoints:') }}</h6>
                    <ul class="mb-0 small">
                        <li class="mb-1"><i class="bi bi-check2-circle text-success me-2"></i><strong>{{ __('Customer Ledger Verification:') }}</strong> {{ __('Verifies total charges against collections and balance integrity.') }}</li>
                        <li class="mb-1"><i class="bi bi-check2-circle text-success me-2"></i><strong>{{ __('Gateway Router Reachability:') }}</strong> {{ __('Validates MikroTik server configuration and IP mapping.') }}</li>
                        <li class="mb-1"><i class="bi bi-check2-circle text-success me-2"></i><strong>{{ __('PPPoE Credential Binding:') }}</strong> {{ __('Checks username and password consistency.') }}</li>
                        <li><i class="bi bi-check2-circle text-success me-2"></i><strong>{{ __('OLT & Optical Attenuation:') }}</strong> {{ __('Monitors optical power levels against standard threshold (-8 dBm to -26 dBm).') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 6: SUPPORT TICKETS --}}
    @if($activeTab === 'tickets')
        <div class="card card-outline card-primary">
            <div class="card-header py-2">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-ticket-perforated-fill me-2 text-primary"></i>{{ __('Support Tickets') }}
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('Ticket #') }}</th>
                                <th>{{ __('Subject') }}</th>
                                <th>{{ __('Priority') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $ticket)
                                <tr>
                                    <td class="ps-3 fw-bold">#{{ $ticket->ticket_no }}</td>
                                    <td>{{ $ticket->subject }}</td>
                                    <td><span class="badge text-bg-secondary">{{ ucfirst($ticket->priority) }}</span></td>
                                    <td><span class="badge text-bg-info">{{ ucfirst($ticket->status) }}</span></td>
                                    <td class="text-muted small">{{ $ticket->created_at->format('d M, Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted small">{{ __('No support tickets logged for this customer.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 7: ACTIVITY & LOGS --}}
    @if($activeTab === 'activity')
        <div class="card card-outline card-secondary">
            <div class="card-header py-2">
                <h3 class="card-title fs-6 mb-0 fw-bold">
                    <i class="bi bi-clock-history me-2 text-secondary"></i>{{ __('Audit Trail & Activity Log') }}
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('Timestamp') }}</th>
                                <th>{{ __('Activity') }}</th>
                                <th>{{ __('Details / Description') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td class="ps-3 text-muted small">{{ $log->created_at ? $log->created_at->format('d M, Y H:i:s') : '---' }}</td>
                                    <td><span class="badge text-bg-light border">{{ $log->action ?? __('Action') }}</span></td>
                                    <td class="small">{{ $log->table_name ?? 'Log' }} (ID: {{ $log->record_id }})</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted small">{{ __('No recent activity records found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- QUICK PAYMENT MODAL (AdminLTE 4) --}}
    @if($showPaymentModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-success text-white py-2">
                        <h5 class="modal-title fs-6 fw-bold">
                            <i class="bi bi-cash-stack me-2"></i>{{ __('Record Quick Collection') }} - {{ $customerName }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="closePaymentModal" aria-label="Close"></button>
                    </div>
                    <form wire:submit.prevent="submitPayment">
                        <div class="modal-body p-3">
                            <div class="alert alert-light border small mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>{{ __('Customer Unique ID:') }}</span>
                                    <code>{{ $customer->customer_unique_id }}</code>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>{{ __('Current Outstanding Due:') }}</span>
                                    <strong class="text-danger">{{ number_format($customer->billing->due_amount ?? 0, 2) }}</strong>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Collection Amount') }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="bi bi-currency-exchange"></i></span>
                                    <input type="number" step="0.01" wire:model="paymentAmount" class="form-control" placeholder="0.00" required>
                                </div>
                                @error('paymentAmount') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Discount (Optional)') }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="bi bi-percent"></i></span>
                                    <input type="number" step="0.01" wire:model="paymentDiscount" class="form-control" placeholder="0.00">
                                </div>
                                @error('paymentDiscount') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Next Auto-Disable Date') }}</label>
                                <input type="date" wire:model="paymentAutoDisableDate" class="form-control form-control-sm">
                            </div>

                            <div class="mb-0">
                                <label class="form-label small fw-semibold">{{ __('Note / Collector Method') }}</label>
                                <input type="text" wire:model="paymentNote" class="form-control form-control-sm" placeholder="e.g. Cash / bKash / Office Collection">
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-sm btn-secondary" wire:click="closePaymentModal">{{ __('Cancel') }}</button>
                            <button type="submit" wire:loading.attr="disabled" class="btn btn-sm btn-success">
                                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="submitPayment"></span>
                                <i class="bi bi-check-circle me-1" wire:loading.remove wire:target="submitPayment"></i>
                                {{ __('Confirm Collection') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- CREATE SUPPORT TICKET MODAL --}}
    @if($showTicketModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-primary text-white py-2">
                        <h5 class="modal-title fs-6 fw-bold">
                            <i class="bi bi-ticket-detailed me-2"></i>{{ __('Create Support Ticket') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeTicketModal" aria-label="Close"></button>
                    </div>
                    <form wire:submit.prevent="submitTicket">
                        <div class="modal-body p-3">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Subject / Issue Summary') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="ticketSubject" class="form-control form-control-sm" placeholder="e.g. No Internet / High Latency / Cable Cut" required>
                                @error('ticketSubject') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Priority') }} <span class="text-danger">*</span></label>
                                <select wire:model="ticketPriority" class="form-select form-select-sm" required>
                                    <option value="low">{{ __('Low') }}</option>
                                    <option value="medium">{{ __('Medium') }}</option>
                                    <option value="high">{{ __('High') }}</option>
                                    <option value="urgent">{{ __('Urgent') }}</option>
                                </select>
                            </div>

                            <div class="mb-0">
                                <label class="form-label small fw-semibold">{{ __('Detailed Description') }} <span class="text-danger">*</span></label>
                                <textarea wire:model="ticketDescription" rows="3" class="form-control form-control-sm" placeholder="{{ __('Provide technical details, symptoms or technician notes...') }}" required></textarea>
                                @error('ticketDescription') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-sm btn-secondary" wire:click="closeTicketModal">{{ __('Cancel') }}</button>
                            <button type="submit" wire:loading.attr="disabled" class="btn btn-sm btn-primary">
                                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="submitTicket"></span>
                                <i class="bi bi-plus-circle me-1" wire:loading.remove wire:target="submitTicket"></i>
                                {{ __('Create Ticket') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Financial Chart Integration --}}
    @script
    <script>
        const initFinancialChart = () => {
            const chartEl = document.querySelector('#financialTrendChart');
            if (!chartEl || !window.ApexCharts) return;

            chartEl.innerHTML = '';
            const chartData = @json($chartData);

            const options = {
                series: [
                    { name: 'Billed (Plan)', data: chartData.billed },
                    { name: 'Collected', data: chartData.collected }
                ],
                chart: {
                    type: 'bar',
                    height: 220,
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                colors: ['#0d6efd', '#198754'],
                plotOptions: {
                    bar: { horizontal: false, columnWidth: '45%', borderRadius: 3 }
                },
                dataLabels: { enabled: false },
                stroke: { show: true, width: 2, colors: ['transparent'] },
                xaxis: { categories: chartData.categories },
                yaxis: { title: { text: 'Amount' } },
                fill: { opacity: 1 },
                tooltip: {
                    y: { formatter: (val) => val.toFixed(2) }
                }
            };

            const chart = new ApexCharts(chartEl, options);
            chart.render();
        };

        initFinancialChart();
        document.addEventListener('livewire:navigated', initFinancialChart);
        $wire.on('tabChanged', () => setTimeout(initFinancialChart, 150));
    </script>
    @endscript
</div>
