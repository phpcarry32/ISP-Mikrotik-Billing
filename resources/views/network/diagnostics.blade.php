<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-search-heart-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Customer 360 & Optical Diagnostics') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Cross-lookup Customer Billing, Mikrotik Session, OLT Port, and Stored Laser Signal') }}</p>
                </div>
            </div>
            <div>
                <a href="{{ route('network.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Dashboard') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        {{-- Search Card --}}
        <div class="card card-outline card-primary shadow-xs mb-3">
            <div class="card-body p-3">
                <form action="{{ route('network.diagnostics') }}" method="GET" class="row g-2 justify-content-center">
                    <div class="col-12 col-md-8 col-lg-6">
                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Search Target:') }}</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-primary"></i></span>
                            <input type="text" name="q" class="form-control" placeholder="{{ __('Customer ID, Phone, PPPoE username, or ONU SN...') }}" value="{{ $search }}" autofocus required>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-broadcast-pin me-1"></i>{{ __('Diagnose') }}
                            </button>
                        </div>
                        <div class="form-text small text-muted">
                            {{ __('Examples: Customer ID (e.g. CUST-1001), 017xxxxxxxx, pppoe_user, HWTCxxxx, ZTEGxxxx') }}
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($search)
            @if($customer || $onu)
                <div class="row g-3">
                    {{-- 1. Customer Profile & Billing State --}}
                    <div class="col-12 col-lg-4">
                        <div class="card card-outline card-primary shadow-xs h-100">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title text-primary fs-6 fw-bold mb-0">
                                    <i class="bi bi-person-badge-fill me-2"></i>{{ __('Customer Billing & Account') }}
                                </h3>
                                @if($customer)
                                    <span class="badge bg-primary-subtle text-primary border">{{ $customer->customer_unique_id }}</span>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                @if($customer)
                                    <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom">
                                        <div class="bg-primary-subtle text-primary p-2.5 rounded-circle fs-4 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="bi bi-person-fill"></i>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold mb-0 text-dark">{{ $customer->customer_name }}</h5>
                                            <div class="small text-muted"><i class="bi bi-telephone me-1"></i>{{ $customer->mobile }}</div>
                                            <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $customer->address }}</div>
                                        </div>
                                    </div>


                                    <ul class="list-group list-group-flush small mb-3">
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('PPPoE Username') }}:</span>
                                            <span class="fw-bold text-dark font-monospace">{{ $customer->pppUser->username ?? $onu->pppoe_username ?? 'None' }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('Package / Profile') }}:</span>
                                            <span class="badge bg-info-subtle text-info border">{{ $customer->package->package ?? $customer->pppUser->profile ?? __('Not set') }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('Monthly Rent') }}:</span>
                                            <span class="fw-bold text-dark">৳{{ number_format($customer->billing->monthly_rent ?? 0, 2) }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('Account Status') }}:</span>
                                            <span class="badge {{ $customer->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($customer->status) }}</span>
                                        </li>
                                    </ul>


                                    <div class="d-grid">
                                        <a href="{{ route('customers.show', $customer->id) }}" class="btn btn-sm btn-outline-primary" wire:navigate>
                                            <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Open Full Customer File') }}
                                        </a>
                                    </div>
                                @else
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-person-x fs-2 d-block mb-1"></i>
                                        {{ __('No customer profile linked to this ONU yet.') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 2. Optical Signal & Physical Layer --}}
                    <div class="col-12 col-lg-4">
                        <div class="card card-outline card-success shadow-xs h-100">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title text-success fs-6 fw-bold mb-0">
                                    <i class="bi bi-reception-4 me-2"></i>{{ __('Optical Signal (Laser Health)') }}
                                </h3>
                                @if($onu)
                                    <span class="badge bg-success-subtle text-success border">SN: {{ $onu->sn }}</span>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                @if($onu)
                                    <div class="p-3 mb-3 rounded-3 text-center border {{ (! is_null($onu->rx_power) && $onu->rx_power >= -24.0 && $onu->rx_power <= -10.0) ? 'bg-success-subtle border-success' : 'bg-warning-subtle border-warning' }}">
                                        <div class="small fw-semibold text-secondary text-uppercase mb-1">{{ __('ONU Received Power (Rx)') }}</div>
                                        <div class="fs-2 fw-bold {{ ($onu->rx_power >= -24.0 && $onu->rx_power <= -10.0) ? 'text-success' : 'text-danger' }}">
                                            {{ $onu->rx_power ? $onu->rx_power . ' dBm' : 'No Reading' }}
                                        </div>
                                        <div class="small mt-1 text-dark fw-semibold">
                                            @if(is_null($onu->rx_power))
                                                {{ __('No signal reading stored') }}
                                            @elseif($onu->rx_power >= -24.0 && $onu->rx_power <= -10.0)
                                                <i class="bi bi-shield-check text-success me-1"></i>{{ __('Signal is Optimal & Clean') }}
                                            @elseif($onu->rx_power < -24.0 && $onu->rx_power >= -27.0)
                                                <i class="bi bi-exclamation-triangle text-warning me-1"></i>{{ __('Degraded: Check fiber patch cord or splitter') }}
                                            @elseif($onu->rx_power < -27.0)
                                                <i class="bi bi-x-octagon-fill text-danger me-1"></i>{{ __('Critical Loss: Fiber issue or bend') }}
                                            @else
                                                {{ __('Offline / Unreachable') }}
                                            @endif
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3 text-center">
                                        <div class="col-4">
                                            <div class="border rounded-2 p-1.5 bg-light">
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Tx Power') }}</div>
                                                <div class="fw-bold small text-dark">{{ $onu->tx_power ? $onu->tx_power . ' dBm' : '—' }}</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="border rounded-2 p-1.5 bg-light">
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('OLT Rx') }}</div>
                                                <div class="fw-bold small text-dark">{{ $onu->olt_rx_power ? $onu->olt_rx_power . ' dBm' : '—' }}</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="border rounded-2 p-1.5 bg-light">
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Laser Temp') }}</div>
                                                <div class="fw-bold small text-dark">{{ $onu->temperature ? $onu->temperature . '°C' : '—' }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <form action="{{ route('network.onus.signal-check', $onu) }}" method="POST" class="flex-grow-1">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                                <i class="bi bi-arrow-repeat me-1"></i>{{ __('Read Signal') }}
                                            </button>
                                        </form>
                                        <form action="{{ route('network.onus.reboot', $onu) }}" method="POST" onsubmit="return confirm('Reboot this ONU?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="{{ __('Reboot ONU') }}">
                                                <i class="bi bi-power"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-hdd-network-slash fs-2 d-block mb-1"></i>
                                        {{ __('No ONU linked for this customer.') }}
                                        <div class="mt-2">
                                            <a href="{{ route('network.onus.pending') }}" class="btn btn-xs btn-outline-danger" wire:navigate>
                                                {{ __('Bind ONU Now') }}
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 3. OLT Port & Hardware Topology --}}
                    <div class="col-12 col-lg-4">
                        <div class="card card-outline card-info shadow-xs h-100">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title text-info fs-6 fw-bold mb-0">
                                    <i class="bi bi-diagram-3-fill me-2"></i>{{ __('OLT & Physical Topology') }}
                                </h3>
                                @if($onu && $onu->device)
                                    <span class="badge bg-info-subtle text-info border">{{ $onu->device->brand }}</span>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                @if($onu && $onu->device)
                                    <ul class="list-group list-group-flush small mb-3">
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('OLT Terminal') }}:</span>
                                            <span class="fw-bold text-dark">{{ $onu->device->name }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('OLT IP Address') }}:</span>
                                            <code>{{ $onu->device->ip_address }}</code>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('PON Port') }}:</span>
                                            <span class="badge bg-secondary-subtle text-dark border">{{ $onu->frame_slot_port }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('ONU ID') }}:</span>
                                            <span class="fw-bold text-dark">ID: {{ $onu->onu_id ?? '0' }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('VLAN ID') }}:</span>
                                            <span class="badge bg-light text-dark border">{{ $onu->vlan ?: 'Default' }}</span>
                                        </li>
                                        <li class="list-group-item px-0 py-1.5 d-flex justify-content-between">
                                            <span class="text-muted">{{ __('Last State Change') }}:</span>
                                            <span class="text-muted">{{ $onu->last_online_at ? $onu->last_online_at->diffForHumans() : '—' }}</span>
                                        </li>
                                    </ul>
                                @else
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-hdd-rack fs-2 d-block mb-1"></i>
                                        {{ __('No OLT topology details available.') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Signal History Table --}}
                @if($onu && $onu->opticalHistories->count() > 0)
                    <div class="card card-outline card-secondary shadow-xs mt-3">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center">
                            <h3 class="card-title text-secondary fs-6 fw-bold mb-0">
                                <i class="bi bi-clock-history me-2"></i>{{ __('Optical Signal History (Audit Trail)') }}
                            </h3>
                            <span class="badge bg-light text-muted border">{{ $onu->opticalHistories->count() }} {{ __('Readings') }}</span>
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
                                            <th>{{ __('Temperature') }}</th>
                                            <th>{{ __('Voltage') }}</th>
                                            <th>{{ __('Status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($onu->opticalHistories as $h)
                                            <tr>
                                                <td>{{ $h->checked_at->format('d M Y, h:i:s A') }}</td>
                                                <td><span class="fw-bold">{{ $h->rx_power }} dBm</span></td>
                                                <td>{{ $h->tx_power }} dBm</td>
                                                <td>{{ $h->olt_rx_power ? $h->olt_rx_power . ' dBm' : '—' }}</td>
                                                <td>{{ $h->temperature ? $h->temperature . '°C' : '—' }}</td>
                                                <td>{{ $h->voltage ? $h->voltage . 'V' : '—' }}</td>
                                                <td><span class="badge bg-light text-dark border">{{ $h->status }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <div class="card shadow-xs">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-search fs-1 d-block mb-2 text-secondary"></i>
                        <h5>{{ __('No Matching Records Found') }}</h5>
                        <p class="small text-muted mb-0">
                            {{ __('No customer profile, PPPoE account, or ONU serial matched') }} "<strong>{{ $search }}</strong>".
                        </p>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-app-layout>