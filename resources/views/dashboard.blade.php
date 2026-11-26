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
        <header class="dashboard-heading">
            <div>
                <h1>{{ __('Dashboard') }}</h1>
                <p>{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('create-customer')
                    <a class="btn btn-outline-secondary" href="{{ route('new-customer') }}" wire:navigate><i class="bi bi-person-plus me-2" aria-hidden="true"></i>{{ __('New customer') }}</a>
                @endcan
                @can('payment-collection')
                    <a class="btn btn-primary" href="{{ route('payment-collection') }}" wire:navigate><i class="bi bi-cash-coin me-2" aria-hidden="true"></i>{{ __('Collect payment') }}</a>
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
                    <div class="inner"><p>{{ __('Outstanding dues') }}</p><h2>৳{{ number_format($billInformationData['due_amount'], 0) }}</h2></div>
                    <i class="small-box-icon bi bi-receipt" aria-hidden="true"></i>
                    <div class="dashboard-kpi-foot">{{ __('Monthly rent') }}: ৳{{ number_format($billInformationData['monthly_rent'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-8">
                <section class="card dashboard-card h-100">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('Monthly collections') }}</h2>
                        <div class="btn-group btn-group-sm dashboard-chart-switch" role="group" aria-label="{{ __('Collection chart view') }}">
                            <button class="btn btn-outline-primary active" type="button" data-collection-view="current" aria-pressed="true">{{ $dashboardCharts['currentYear'] }}</button>
                            <button class="btn btn-outline-primary" type="button" data-collection-view="compare" aria-pressed="false">{{ __('Compare years') }}</button>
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
                <section class="card dashboard-card h-100">
                    <div class="card-header"><h2 class="card-title">{{ __('Customer status') }}</h2><span class="text-body-secondary small">{{ number_format($customersData['total']) }} {{ __('total') }}</span></div>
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

        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-8">
                <section class="card dashboard-card h-100">
                    <div class="card-header"><h2 class="card-title">{{ __('Billing by customer status') }}</h2><span class="text-body-secondary small">{{ __('Amounts in BDT') }}</span></div>
                    <div class="card-body"><div class="dashboard-chart-wrap dashboard-billing-chart"><canvas id="dashboard-billing" role="img" aria-label="{{ __('Monthly rent, advance and outstanding amounts by customer status') }}">{{ __('Monthly rent') }}: ৳{{ number_format($billInformationData['monthly_rent']) }}</canvas></div></div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card dashboard-card h-100">
                    <div class="card-header"><h2 class="card-title">{{ __('Billing summary') }}</h2></div>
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

        <div class="row g-3">
            <div class="col-12 col-xl-7">
                <section class="card dashboard-card h-100">
                    <div class="card-header"><h2 class="card-title">{{ __('Recent collections') }}</h2>@can('payment-collection-report')<a href="{{ route('collection-report.index') }}" wire:navigate>{{ __('View report') }}</a>@endcan</div>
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
                <section class="card dashboard-card h-100">
                    <div class="card-header"><h2 class="card-title">{{ __('Router overview') }}</h2>@can('mikrotik-setup')<a href="{{ route('mikrotik-sync') }}" wire:navigate>{{ __('Manage routers') }}</a>@endcan</div>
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
