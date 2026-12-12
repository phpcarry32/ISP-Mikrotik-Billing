<x-app-layout>
    @php
        $yearCollected = array_sum($dashboardCharts['collections']);
        $lastYearCollected = array_sum($dashboardCharts['previousCollections']);
        $statusColors = ['#198754', '#f0ad00', '#0dcaf0', '#6f42c1', '#dc3545', '#6c757d'];
        $billingSummary = [
            __('Monthly rent') => $billInformationData['monthly_rent'],
            __('Previous due') => $billInformationData['previous_due'],
            __('Advance balance') => $billInformationData['advance'],
            __('PPPoE collections') => $billInformationData['paid_amount'],
            __('Hotspot sales') => $billInformationData['hotspot_total'],
        ];
    @endphp
    <section class="isp-dashboard" data-dashboard-root>
        <header class="dashboard-heading py-2 mb-3">
            <div>
                <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Dashboard') }}</h1>
                <p class="small text-muted mb-0"><i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @can('create-customer')
                    <a class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" href="{{ route('new-customer') }}" wire:navigate>
                        <i class="bi bi-person-plus-fill text-primary me-1.5" aria-hidden="true"></i>{{ __('New customer') }}
                    </a>
                @endcan
                @can('payment-collection')
                    <a class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center shadow-xs" href="{{ route('payment-collection') }}" wire:navigate>
                        <i class="bi bi-cash-coin me-1.5" aria-hidden="true"></i>{{ __('Collect payment') }}
                    </a>
                @endcan
            </div>
        </header>

        <div class="row g-3 dashboard-kpis">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="small-box text-bg-primary">
                    <div class="inner"><p>{{ __('Active customers') }}</p><h2>{{ number_format($customersData['active']) }} <small>/ {{ number_format($customersData['total']) }}</small></h2></div>
                    <i class="small-box-icon bi bi-people" aria-hidden="true"></i>
                    <div class="dashboard-kpi-foot">{{ number_format($customersData['recent']) }} {{ __('new this month') }}</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="small-box text-bg-success">
                    <div class="inner"><p>{{ __('PPPoE collection today') }}</p><h2>৳{{ number_format($billInformationData['today_paid_amount'], 0) }}</h2></div>
                    <i class="small-box-icon bi bi-wallet2" aria-hidden="true"></i>
                    <div class="dashboard-kpi-foot">{{ __('Total collected') }}: ৳{{ number_format($billInformationData['paid_amount'], 0) }}</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="small-box text-bg-info">
                    <div class="inner"><p>{{ __('Hotspot sales today') }}</p><h2>৳{{ number_format($billInformationData['hotspot_today'], 0) }}</h2></div>
                    <i class="small-box-icon bi bi-wifi" aria-hidden="true"></i>
                    <div class="dashboard-kpi-foot">{{ __('Total sales') }}: ৳{{ number_format($billInformationData['hotspot_total'], 0) }}</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="small-box text-bg-warning">
                    <div class="inner"><p>{{ __('Outstanding dues') }}</p><h2>৳{{ number_format(-1 * $billInformationData['due_amount'], 0) }}</h2></div>
                    <i class="small-box-icon bi bi-receipt" aria-hidden="true"></i>
                    <div class="dashboard-kpi-foot">{{ __('Monthly rent') }}: ৳{{ number_format($billInformationData['monthly_rent'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-8">
                <section class="card dashboard-card card-outline card-primary h-100">
                    <div class="card-header py-2">
                        <h2 class="card-title text-primary fs-6 fw-bold mb-0"><i class="bi bi-graph-up-arrow me-2"></i>{{ __('Monthly collections') }}</h2>
                        <div class="btn-group btn-group-sm dashboard-chart-switch" role="group" aria-label="{{ __('Collection chart view') }}">
                            <button class="btn btn-outline-primary btn-sm py-0.5 px-2 active" type="button" data-collection-view="current" aria-pressed="true">{{ $dashboardCharts['currentYear'] }}</button>
                            <button class="btn btn-outline-primary btn-sm py-0.5 px-2" type="button" data-collection-view="compare" aria-pressed="false">{{ __('Compare') }}</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="dashboard-chart-summary">
                            <div><strong>৳{{ number_format($yearCollected, 0) }}</strong><span>{{ __('Collected in') }} {{ $dashboardCharts['currentYear'] }}</span></div>
                            <p><span class="dashboard-legend-line"></span>{{ __('PPPoE and hotspot payments') }}</p>
                        </div>
                        <div class="dashboard-chart-wrap dashboard-revenue-chart"><canvas id="dashboard-collections" role="img" aria-label="{{ __('Monthly PPPoE and hotspot collections') }}">{{ __('Annual collections') }}: ৳{{ number_format($yearCollected, 0) }}</canvas></div>
                    </div>
                    <div class="card-footer dashboard-chart-footer"><span>{{ __('Previous year') }} ({{ $dashboardCharts['previousYear'] }})</span><strong>৳{{ number_format($lastYearCollected, 0) }}</strong></div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card dashboard-card card-outline card-info h-100">
                    <div class="card-header py-2"><h2 class="card-title text-info fs-6 fw-bold mb-0"><i class="bi bi-pie-chart-fill me-2"></i>{{ __('Customer status') }}</h2><span class="badge bg-info-subtle text-info border">{{ number_format($customersData['total']) }} {{ __('total') }}</span></div>
                    <div class="card-body">
                        <div class="dashboard-chart-wrap dashboard-customer-chart"><canvas id="dashboard-customers" role="img" aria-label="{{ __('Customer counts by connection status') }}">{{ __('Total customers') }}: {{ $customersData['total'] }}</canvas></div>
                        <ul class="dashboard-status-list">
                            @foreach ($dashboardCharts['customerLabels'] as $index => $label)
                                @if ($index < 5 || $dashboardCharts['customerValues'][$index] > 0)
                                    <li><span><i style="--status-color: {{ $statusColors[$index] }}" aria-hidden="true"></i>{{ $label }}</span><strong>{{ number_format($dashboardCharts['customerValues'][$index]) }}</strong></li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </section>
            </div>
        </div>

        <div class="row g-3 dashboard-resellers mb-3">
            @foreach ([
                ['Total Resellers', $resellerData['total_resellers'], 'people', 'primary', false],
                ['Reseller Customers', $resellerData['total_customers'], 'person-vcard', 'info', false],
                ['Wallet Balances', $resellerData['total_balance'], 'wallet2', 'success', true],
                ['Total Commissions', $resellerData['total_commission'], 'percent', 'warning', true],
            ] as [$label, $value, $icon, $color, $money])
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon text-bg-{{ $color }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                        <div class="info-box-content"><span class="info-box-text">{{ __($label) }}</span><span class="info-box-number">{{ $money ? '৳' : '' }}{{ number_format($value, $money ? 2 : 0) }}</span></div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Operations & Finance Widgets (Expenses, Support Tickets & Top Plans) -->
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box mb-0">
                    <span class="info-box-icon text-bg-danger"><i class="bi bi-wallet-fill" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Expenses (This Month)') }}</span>
                        <span class="info-box-number text-danger">৳{{ number_format($expenseData['month'], 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box mb-0">
                    <span class="info-box-icon text-bg-secondary"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Expenses (Today)') }}</span>
                        <span class="info-box-number">৳{{ number_format($expenseData['today'], 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box mb-0">
                    <span class="info-box-icon text-bg-warning"><i class="bi bi-headset" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Open Support Tickets') }}</span>
                        <span class="info-box-number">{{ number_format($ticketData['open']) }} <small class="text-body-secondary fw-normal">/ {{ number_format($ticketData['total']) }}</small></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box mb-0">
                    <span class="info-box-icon text-bg-success"><i class="bi bi-patch-check-fill" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ __('Tickets Resolved') }}</span>
                        <span class="info-box-number text-success">{{ number_format($ticketData['resolved']) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-8">
                <section class="card dashboard-card card-outline card-primary h-100">
                    <div class="card-header py-2"><h2 class="card-title text-primary fs-6 fw-bold mb-0"><i class="bi bi-bar-chart-line-fill me-2"></i>{{ __('Billing by customer status') }}</h2><span class="badge bg-primary-subtle text-primary border">{{ __('BDT') }}</span></div>
                    <div class="card-body"><div class="dashboard-chart-wrap dashboard-billing-chart"><canvas id="dashboard-billing" role="img" aria-label="{{ __('Monthly rent, advance and outstanding amounts by customer status') }}">{{ __('Monthly rent') }}: ৳{{ number_format($billInformationData['monthly_rent']) }}</canvas></div></div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card dashboard-card card-outline card-success h-100">
                    <div class="card-header py-2"><h2 class="card-title text-success fs-6 fw-bold mb-0"><i class="bi bi-cash-stack me-2"></i>{{ __('Billing summary') }}</h2></div>
                    <div class="card-body">
                        <dl class="dashboard-billing-list">
                            @foreach ($billingSummary as $label => $amount)
                                <div><dt>{{ $label }}</dt><dd>৳{{ number_format($amount, 2) }}</dd></div>
                            @endforeach
                        </dl>
                        <div class="dashboard-billing-total"><span>{{ __('Total revenue') }}</span><strong>৳{{ number_format($billInformationData['paid_amount'] + $billInformationData['hotspot_total'], 2) }}</strong></div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Recent Support Tickets & Top Packages row -->
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-6">
                <section class="card dashboard-card card-outline card-warning h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-warning fs-6 fw-bold mb-0"><i class="bi bi-headset me-2"></i>{{ __('Support tickets') }}</h2>
                        <a href="{{ route('admin-tickets') }}" wire:navigate class="badge bg-warning-subtle text-dark border text-decoration-none">{{ __('View all') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table dashboard-table mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('Subject') }}</th>
                                    <th>{{ __('Priority') }}</th>
                                    <th class="text-end">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentTickets as $ticket)
                                    <tr>
                                        <td>
                                            <strong>{{ $ticket->customer?->customer_name ?? __('Customer') }}</strong>
                                            <small>{{ $ticket->customer?->customer_unique_id ?? '#' . $ticket->id }}</small>
                                        </td>
                                        <td>{{ Str::limit($ticket->subject ?? __('No subject'), 28) }}</td>
                                        <td>
                                            @php
                                                $priorityBadge = match(strtolower($ticket->priority ?? '')) {
                                                    'high', 'urgent' => 'danger',
                                                    'medium' => 'warning',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge text-bg-{{ $priorityBadge }}">{{ ucfirst($ticket->priority ?? 'normal') }}</span>
                                        </td>
                                        <td class="text-end">
                                            @php
                                                $statusBadge = match(strtolower($ticket->status ?? '')) {
                                                    'resolved', 'closed' => 'success',
                                                    'in_progress' => 'info',
                                                    'open' => 'warning',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge text-bg-{{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $ticket->status ?? 'open')) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="dashboard-empty">
                                                <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                                                <strong>{{ __('No support tickets') }}</strong>
                                                <span>{{ __('New customer tickets will be tracked here.') }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card dashboard-card card-outline card-info h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-info fs-6 fw-bold mb-0"><i class="bi bi-box-seam-fill me-2"></i>{{ __('Popular Internet Plans') }}</h2>
                        <a href="{{ route('package-list-setup') }}" wire:navigate class="badge bg-info-subtle text-info border text-decoration-none">{{ __('Manage') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table dashboard-table mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Package') }}</th>
                                    <th>{{ __('Speed') }}</th>
                                    <th>{{ __('Price') }}</th>
                                    <th class="text-end">{{ __('Subscribers') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($popularPackages as $pkg)
                                    <tr>
                                        <td>
                                            <strong>{{ $pkg->package }}</strong>
                                            @if($pkg->plan_label)
                                                <small>{{ $pkg->plan_label }}</small>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $pkg->speed ?: 'N/A' }}</span></td>
                                        <td class="fw-semibold">৳{{ number_format($pkg->price, 0) }}</td>
                                        <td class="text-end">
                                            <span class="badge bg-primary-subtle text-primary border px-2 py-1">{{ number_format($pkg->customers_count) }} {{ __('users') }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="dashboard-empty">
                                                <i class="bi bi-box-seam" aria-hidden="true"></i>
                                                <strong>{{ __('No packages found') }}</strong>
                                                <span>{{ __('Configure packages to see popularity metrics.') }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-xl-7">
                <section class="card dashboard-card card-outline card-success h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-success fs-6 fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>{{ __('Recent collections') }}</h2>
                        @can('payment-collection-report')
                            <a href="{{ route('collection-report.index') }}" wire:navigate class="badge bg-success-subtle text-success border text-decoration-none">{{ __('View report') }}</a>
                        @endcan
                    </div>
                    <div class="table-responsive">
                        <table class="table dashboard-table mb-0">
                            <thead><tr><th scope="col">{{ __('Customer') }}</th><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Method') }}</th><th scope="col" class="text-end">{{ __('Amount') }}</th></tr></thead>
                            <tbody>
                                @forelse ($recentCollections as $collection)
                                    <tr><td><strong>{{ $collection->customer?->customer_name ?? $collection->customer_collection_unique_id }}</strong><small>{{ $collection->customer_collection_unique_id }}</small></td><td>{{ \Carbon\Carbon::parse($collection->collection_date)->format('d M Y') }}</td><td>{{ $collection->payment_method ?: __('Not specified') }}</td><td class="text-end fw-semibold">৳{{ number_format($collection->collection_amount, 2) }}</td></tr>
                                @empty
                                    <tr><td colspan="4"><div class="dashboard-empty"><i class="bi bi-receipt" aria-hidden="true"></i><strong>{{ $canViewCollections ? __('No collections yet') : __('Payment history restricted') }}</strong><span>{{ $canViewCollections ? __('Collected payments will appear here.') : __('You need payment history access to view collections.') }}</span></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card dashboard-card card-outline card-primary h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h2 class="card-title text-primary fs-6 fw-bold mb-0"><i class="bi bi-router-fill me-2"></i>{{ __('Router overview') }}</h2>
                        @can('mikrotik-setup')
                            <a href="{{ route('mikrotik-sync') }}" wire:navigate class="badge bg-primary-subtle text-primary border text-decoration-none">{{ __('Manage') }}</a>
                        @endcan
                    </div>
                    <div class="card-body dashboard-router-list">
                        @forelse ($routers as $router)
                            @php
                                $snapshot = $systemOverview[$router->router_name] ?? [];
                                $connected = (bool) ($snapshot['status'] ?? false);
                                $info = $snapshot['data'][0] ?? $snapshot['data'] ?? [];
                                $cpu = $connected ? min(100, max(0, (int) filter_var($info['cpu-load'] ?? 0, FILTER_SANITIZE_NUMBER_INT))) : null;
                                $memoryTotal = (int) ($info['total-memory'] ?? 0);
                                $memory = $memoryTotal > 0 ? round(($memoryTotal - (int) ($info['free-memory'] ?? 0)) / $memoryTotal * 100) : null;
                                $routerStatus = $connected ? __('Connected') : ($router->action === 'connected' ? __('Unreachable') : __('Not monitored'));
                            @endphp
                            <article class="dashboard-router">
                                <div class="dashboard-router-heading"><div><strong><i class="bi bi-router me-2" aria-hidden="true"></i>{{ $router->router_name }}</strong><span>{{ $router->ip_address }}</span></div><span class="badge text-bg-{{ $connected ? 'success' : 'secondary' }}">{{ $routerStatus }}</span></div>
                                @if ($connected)
                                    <div class="dashboard-resource"><span>CPU</span><div class="progress" role="progressbar" aria-label="{{ __('CPU usage') }}" aria-valuenow="{{ $cpu }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $cpu }}%"></div></div><strong>{{ $cpu }}%</strong></div>
                                    @if ($memory !== null)<div class="dashboard-resource"><span>{{ __('Memory') }}</span><div class="progress" role="progressbar" aria-label="{{ __('Memory usage') }}" aria-valuenow="{{ $memory }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-info" style="width: {{ $memory }}%"></div></div><strong>{{ $memory }}%</strong></div>@endif
                                    <p class="small text-body-secondary mb-0">{{ __('Uptime') }}: {{ $info['uptime'] ?? __('Unavailable') }} @if(!empty($info['version'])) / RouterOS {{ $info['version'] }} @endif</p>
                                @else
                                    <p class="small text-body-secondary mb-0">{{ $router->action === 'connected' ? __('No resource reading available. Check the router connection.') : __('Enable this router to view its resource usage.') }}</p>
                                @endif
                            </article>
                        @empty
                            <div class="dashboard-empty"><i class="bi bi-router" aria-hidden="true"></i><strong>{{ __('No routers configured') }}</strong><span>{{ __('Add a MikroTik router to view its resource usage.') }}</span></div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
        <script type="application/json" id="isp-dashboard-data">{!! json_encode($dashboardCharts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    </section>
</x-app-layout>
