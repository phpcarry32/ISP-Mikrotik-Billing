<div class="zoom-in" wire:init="loadDashboard">
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-router-fill text-primary"></i>
                <span class="fw-semibold">{{ __('MikroTik Router Dashboard') }}</span>
                @if($routerName)
                    <span class="badge text-bg-primary">{{ $routerName }}</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <select class="form-select form-select-sm w-auto" wire:change="selectRouter($event.target.value)">
                    <option value="">{{ __('-- Select Router --') }}</option>
                    @foreach($routers as $r)
                        <option value="{{ $r->id }}" {{ (int)$routerId === (int)$r->id ? 'selected' : '' }}>
                            {{ $r->router_name }} ({{ $r->ip_address }})
                        </option>
                    @endforeach
                </select>
                @if($routerId)
                    <button class="btn btn-sm btn-outline-primary" wire:click="loadDashboard" title="{{ __('Refresh') }}">
                        <i class="bi bi-arrow-clockwise {{ $loading ? 'spin' : '' }}"></i>
                    </button>
                    <a href="{{ route('mikrotik-sync') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Back') }}">
                        <i class="bi bi-list-ul"></i>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    {{-- Error --}}
    @if($error)
        <div class="alert alert-danger d-flex align-items-center justify-content-between p-2 mb-2" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <small>{{ $error }}</small>
            </div>
            <button class="btn btn-sm btn-danger" wire:click="loadDashboard">
                <i class="bi bi-arrow-repeat me-1"></i>{{ __('Retry') }}
            </button>
        </div>
    @endif

    {{-- Loading --}}
    @if($loading && !$connected)
        <div class="card">
            <div class="card-body text-center py-4">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <p class="text-muted mb-0 small">{{ __('Connecting to MikroTik...') }}</p>
            </div>
        </div>
    @endif

    {{-- No router selected --}}
    @if(!$loading && !$connected && !$error)
        <div class="card">
            <div class="card-body text-center py-4">
                <i class="bi bi-router text-muted fs-1 d-block mb-2 opacity-50"></i>
                <p class="text-muted mb-0">{{ __('Select a connected MikroTik router from the dropdown above.') }}</p>
            </div>
        </div>
    @endif

    @if($connected)
        @php
            $res = $systemResource;
            $cpuLoad   = isset($res['cpu-load'])      ? (int)$res['cpu-load']      : 0;
            $totalMem  = isset($res['total-memory'])  ? (int)$res['total-memory']  : 0;
            $freeMem   = isset($res['free-memory'])   ? (int)$res['free-memory']   : 0;
            $usedMem   = $totalMem > 0 ? $totalMem - $freeMem : 0;
            $memPct    = $totalMem > 0 ? round(($usedMem / $totalMem) * 100) : 0;
            $totalHdd  = isset($res['total-hdd-space']) ? (int)$res['total-hdd-space'] : 0;
            $freeHdd   = isset($res['free-hdd-space'])  ? (int)$res['free-hdd-space']  : 0;
            $usedHdd   = $totalHdd > 0 ? $totalHdd - $freeHdd : 0;
            $hddPct    = $totalHdd > 0 ? round(($usedHdd / $totalHdd) * 100) : 0;

            $temp = $voltage = null;
            foreach (($systemHealth ?? []) as $h) {
                if (isset($h['name'])) {
                    $n = strtolower($h['name']);
                    if (str_contains($n, 'temp'))    $temp    = $h['value'] ?? null;
                    if (str_contains($n, 'voltage')) $voltage = $h['value'] ?? null;
                } elseif (isset($h['temperature'])) { $temp    = $h['temperature']; }
                  elseif (isset($h['voltage']))      { $voltage = $h['voltage']; }
            }

            $cpuBarClass = $cpuLoad > 80 ? 'bg-danger' : ($cpuLoad > 50 ? 'bg-warning' : 'bg-primary');
            $memBarClass = $memPct  > 85 ? 'bg-danger' : ($memPct  > 65 ? 'bg-warning' : 'bg-info');
            $hddBarClass = $hddPct  > 85 ? 'bg-danger' : ($hddPct  > 65 ? 'bg-warning' : 'bg-secondary');

            $tVal   = $temp !== null ? (float)$temp : null;
            $tBadge = $tVal === null ? 'text-bg-secondary' : ($tVal > 65 ? 'text-bg-danger' : ($tVal > 50 ? 'text-bg-warning' : 'text-bg-success'));
        @endphp

        {{-- ROW 1: System Identity --}}
        <div class="card card-outline card-primary mb-2">
            <div class="card-header py-2">
                <h3 class="card-title fw-bold fs-6 mb-0">
                    <i class="bi bi-router-fill me-2 text-primary"></i>
                    {{ $systemIdentity['name'] ?? ($res['board-name'] ?? $routerName) }}
                </h3>
                <div class="card-tools">
                    <span class="badge text-bg-secondary me-1">{{ $res['board-name'] ?? 'RouterBOARD' }}</span>
                    <span class="badge text-bg-success me-1">RouterOS v{{ $res['version'] ?? '-' }}</span>
                    @if(!empty($res['architecture-name']))
                        <span class="badge text-bg-info">{{ $res['architecture-name'] }}</span>
                    @endif
                </div>
            </div>
            <div class="card-body p-2">
                <div class="row g-2">
                    <div class="col-6 col-md-3">
                        <div class="info-box mb-0" style="min-height:0">
                            <span class="info-box-icon text-bg-primary shadow-sm" style="width:40px;min-height:0;font-size:1.1rem">
                                <i class="bi bi-cpu-fill"></i>
                            </span>
                            <div class="info-box-content py-1 px-2">
                                <span class="info-box-text small">{{ __('CPU') }}</span>
                                <span class="info-box-number fs-6">{{ $cpuLoad }}<small>%</small></span>
                                <span class="info-box-text text-truncate" style="font-size:.7rem">
                                    {{ $res['cpu'] ?? '' }} {{ $res['cpu-frequency'] ?? '' }}{{ !empty($res['cpu-frequency']) ? ' MHz' : '' }}
                                    · {{ $res['cpu-count'] ?? '1' }} core(s)
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="info-box mb-0" style="min-height:0">
                            <span class="info-box-icon text-bg-info shadow-sm" style="width:40px;min-height:0;font-size:1.1rem">
                                <i class="bi bi-memory"></i>
                            </span>
                            <div class="info-box-content py-1 px-2">
                                <span class="info-box-text small">{{ __('RAM') }}</span>
                                <span class="info-box-number fs-6">{{ $memPct }}<small>%</small></span>
                                <span class="info-box-text text-truncate" style="font-size:.7rem">
                                    {{ round($freeMem/1048576,1) }} / {{ round($totalMem/1048576,1) }} MB free
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="info-box mb-0" style="min-height:0">
                            <span class="info-box-icon text-bg-warning shadow-sm" style="width:40px;min-height:0;font-size:1.1rem">
                                <i class="bi bi-hdd-fill"></i>
                            </span>
                            <div class="info-box-content py-1 px-2">
                                <span class="info-box-text small">{{ __('Storage') }}</span>
                                <span class="info-box-number fs-6">{{ $hddPct }}<small>%</small></span>
                                <span class="info-box-text text-truncate" style="font-size:.7rem">
                                    {{ round($freeHdd/1048576,1) }} / {{ round($totalHdd/1048576,1) }} MB free
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="info-box mb-0" style="min-height:0">
                            <span class="info-box-icon {{ $tBadge }} shadow-sm" style="width:40px;min-height:0;font-size:1.1rem">
                                <i class="bi bi-thermometer-half"></i>
                            </span>
                            <div class="info-box-content py-1 px-2">
                                <span class="info-box-text small">{{ __('Temperature') }}</span>
                                <span class="info-box-number fs-6">
                                    @if($tVal !== null){{ round($tVal) }}<small>°C</small>
                                    @else<small class="text-muted">N/A</small>@endif
                                </span>
                                <span class="info-box-text text-truncate" style="font-size:.7rem">
                                    @if($voltage !== null){{ __('Voltage') }}: {{ $voltage }}V
                                    @else{{ __('No sensor') }}@endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 2: Progress Bars --}}
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-4">
                <div class="card card-outline card-primary h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0"><i class="bi bi-cpu-fill me-1 text-primary"></i>{{ __('CPU Load') }}</h3>
                        <div class="card-tools"><span class="badge {{ $cpuLoad > 80 ? 'text-bg-danger' : ($cpuLoad > 50 ? 'text-bg-warning' : 'text-bg-success') }}">{{ $cpuLoad }}%</span></div>
                    </div>
                    <div class="card-body p-2">
                        <div class="progress progress-sm mb-1">
                            <div class="progress-bar {{ $cpuBarClass }}" role="progressbar"
                                 style="width: {{ min(100, max(3, $cpuLoad)) }}%"
                                 aria-valuenow="{{ $cpuLoad }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:.72rem">
                            <span class="text-muted">{{ $res['cpu'] ?? 'MIPS/ARM' }}</span>
                            <span class="text-muted">{{ $res['cpu-count'] ?? '1' }} core @ {{ $res['cpu-frequency'] ?? '-' }} MHz</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card card-outline card-info h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0"><i class="bi bi-memory me-1 text-info"></i>{{ __('Memory (RAM)') }}</h3>
                        <div class="card-tools"><span class="badge {{ $memPct > 85 ? 'text-bg-danger' : ($memPct > 65 ? 'text-bg-warning' : 'text-bg-info') }}">{{ $memPct }}%</span></div>
                    </div>
                    <div class="card-body p-2">
                        <div class="progress progress-sm mb-1">
                            <div class="progress-bar {{ $memBarClass }}" role="progressbar"
                                 style="width: {{ min(100, max(3, $memPct)) }}%"
                                 aria-valuenow="{{ $memPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:.72rem">
                            <span class="text-muted">{{ __('Free') }}: {{ round($freeMem/1048576,1) }} MB</span>
                            <span class="text-muted">{{ __('Total') }}: {{ round($totalMem/1048576,1) }} MB</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card card-outline card-warning h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0"><i class="bi bi-hdd-fill me-1 text-warning"></i>{{ __('Storage') }}</h3>
                        <div class="card-tools"><span class="badge {{ $hddPct > 85 ? 'text-bg-danger' : ($hddPct > 65 ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ $hddPct }}%</span></div>
                    </div>
                    <div class="card-body p-2">
                        <div class="progress progress-sm mb-1">
                            <div class="progress-bar {{ $hddBarClass }}" role="progressbar"
                                 style="width: {{ min(100, max(3, $hddPct)) }}%"
                                 aria-valuenow="{{ $hddPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:.72rem">
                            <span class="text-muted">{{ __('Free') }}: {{ round($freeHdd/1048576,1) }} MB</span>
                            <span class="text-muted">{{ __('Total') }}: {{ round($totalHdd/1048576,1) }} MB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 3: Uptime / System Info strip --}}
        <div class="card card-outline card-secondary mb-2">
            <div class="card-body py-2 px-3">
                <div class="row g-0 text-center" style="font-size:.8rem">
                    <div class="col border-end py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('Uptime') }}</div>
                        <strong>{{ $res['uptime'] ?? '-' }}</strong>
                    </div>
                    <div class="col border-end py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('RouterOS') }}</div>
                        <strong>{{ $res['version'] ?? '-' }}</strong>
                    </div>
                    <div class="col border-end py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('Architecture') }}</div>
                        <strong>{{ $res['architecture-name'] ?? '-' }}</strong>
                    </div>
                    <div class="col border-end py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('Board') }}</div>
                        <strong>{{ $res['board-name'] ?? '-' }}</strong>
                    </div>
                    <div class="col border-end py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('Active PPP') }}</div>
                        <strong class="text-success">{{ count($activeSessions) }}</strong>
                    </div>
                    <div class="col py-1">
                        <div class="text-muted" style="font-size:.7rem">{{ __('Customers') }}</div>
                        <strong class="text-primary">{{ $customerCount }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 4: Port Chassis Diagram --}}
        <div class="card card-outline card-dark mb-2">
            <div class="card-header py-2">
                <h3 class="card-title fs-6 mb-0">
                    <i class="bi bi-diagram-3-fill me-2 text-secondary"></i>
                    {{ __('Physical Interface Panel') }}
                    <span class="badge text-bg-secondary ms-1">{{ count($interfaces) }} {{ __('ports') }}</span>
                </h3>
                <div class="card-tools d-flex align-items-center gap-2" style="font-size:.72rem">
                    <span><span class="badge text-bg-success">■</span> {{ __('Running') }}</span>
                    <span><span class="badge text-bg-secondary">■</span> {{ __('No Link') }}</span>
                    <span><span class="badge text-bg-danger">■</span> {{ __('Disabled') }}</span>
                </div>
            </div>
            <div class="card-body p-3" style="background:#1a1d23">
                <div class="p-2 rounded-1" style="background:#111417; border:1px solid #2d3748">
                    <div class="d-flex justify-content-between align-items-center pb-2 mb-2" style="border-bottom:1px solid #2d3748; font-size:.72rem">
                        <span style="color:#94a3b8; font-family:monospace; letter-spacing:.05em">
                            {{ strtoupper($res['board-name'] ?? 'ROUTERBOARD') }} · {{ $routerName }}
                        </span>
                        <span style="color:#22c55e; font-size:.7rem">
                            <i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>PWR
                            <i class="bi bi-circle-fill ms-2 me-1 text-info" style="font-size:.5rem"></i>ACT
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse($interfaces as $iface)
                            @php
                                $pName    = $iface['name']     ?? '-';
                                $pType    = $iface['type']     ?? 'ether';
                                $running  = ($iface['running']  ?? 'false') === 'true';
                                $disabled = ($iface['disabled'] ?? 'false') === 'true';

                                $icon = 'bi-ethernet';
                                if (str_contains(strtolower($pType), 'vlan'))   $icon = 'bi-tag';
                                elseif (str_contains(strtolower($pType), 'bridge')) $icon = 'bi-diagram-2';
                                elseif (str_contains(strtolower($pType), 'pppoe')) $icon = 'bi-globe';
                                elseif (str_contains(strtolower($pType), 'wlan') || str_contains(strtolower($pType), 'wifi')) $icon = 'bi-wifi';
                                elseif (str_contains(strtolower($pType), 'sfp'))   $icon = 'bi-hdd-network';

                                if ($disabled)       { $border='#ef4444'; $bg='rgba(239,68,68,.15)';  $led='#ef4444'; $label='DISAB'; }
                                elseif ($running)    { $border='#22c55e'; $bg='rgba(34,197,94,.15)';  $led='#22c55e'; $label='UP'; }
                                else                 { $border='#475569'; $bg='#1e293b';               $led='#64748b'; $label='DOWN'; }
                            @endphp
                            <div class="text-center text-white position-relative"
                                 style="width:72px; background:{{ $bg }}; border:1.5px solid {{ $border }}; border-radius:3px; padding:5px 4px 4px; transition:all .2s"
                                 title="{{ $pName }} ({{ $pType }}) — {{ $label }}">
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:.6rem; color:#94a3b8">
                                    <span class="rounded-circle" style="width:6px;height:6px;background:{{ $led }};box-shadow:0 0 4px {{ $led }}"></span>
                                    <span>{{ $pType }}</span>
                                </div>
                                <div class="mx-auto d-flex align-items-center justify-content-center mb-1"
                                     style="width:34px;height:24px;background:#0a0d12;border:1px solid #334155;border-radius:2px">
                                    <i class="bi {{ $icon }}" style="font-size:.9rem;color:{{ $led }}"></i>
                                </div>
                                <div class="text-truncate fw-semibold" style="font-size:.65rem;max-width:68px">{{ $pName }}</div>
                                <div style="font-size:.58rem;color:{{ $led }};font-weight:700;letter-spacing:.03em">{{ $label }}</div>
                            </div>
                        @empty
                            <span class="text-muted small">{{ __('No interfaces found.') }}</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 5: Interface Table --}}
        <div class="card card-outline card-info mb-2">
            <div class="card-header py-2">
                <h3 class="card-title fs-6 mb-0">
                    <i class="bi bi-table me-2 text-info"></i>{{ __('Interface Details') }}
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size:.8rem">
                        <thead class="table-light">
                            <tr>
                                <th style="width:36px">#</th>
                                <th>{{ __('Port / Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('MAC Address') }}</th>
                                <th>{{ __('MTU') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('TX') }}</th>
                                <th>{{ __('RX') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($interfaces as $idx => $i)
                                @php
                                    $isUp  = ($i['running']  ?? 'false') === 'true';
                                    $isDis = ($i['disabled'] ?? 'false') === 'true';
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <i class="bi bi-ethernet {{ $isUp ? 'text-success' : 'text-secondary' }} me-1"></i>
                                        <strong>{{ $i['name'] ?? '-' }}</strong>
                                        @if(!empty($i['comment']))
                                            <small class="text-muted ms-1">({{ $i['comment'] }})</small>
                                        @endif
                                    </td>
                                    <td><span class="badge text-bg-secondary">{{ $i['type'] ?? '-' }}</span></td>
                                    <td><code>{{ $i['mac-address'] ?? '-' }}</code></td>
                                    <td><small>{{ $i['mtu'] ?? '-' }}</small></td>
                                    <td>
                                        @if($isDis)
                                            <span class="badge text-bg-danger">{{ __('Disabled') }}</span>
                                        @elseif($isUp)
                                            <span class="badge text-bg-success"><i class="bi bi-arrow-up-circle me-1"></i>{{ __('Running') }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ __('No Link') }}</span>
                                        @endif
                                    </td>
                                    <td><small class="text-muted">{{ isset($i['tx-byte']) ? number_format((int)$i['tx-byte']/1048576,1).' MB' : '-' }}</small></td>
                                    <td><small class="text-muted">{{ isset($i['rx-byte']) ? number_format((int)$i['rx-byte']/1048576,1).' MB' : '-' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ROW 6: PPPoE Sessions + Logs --}}
        <div class="row g-2 mb-2">
            <div class="col-12 col-lg-6">
                <div class="card card-outline card-success h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0">
                            <i class="bi bi-people-fill me-2 text-success"></i>{{ __('Active PPP Sessions') }}
                            <span class="badge text-bg-success ms-1">{{ count($activeSessions) }}</span>
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('mikrotik-pppoe-setup') }}" class="btn btn-xs btn-outline-success">{{ __('Manage') }}</a>
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height:260px;overflow-y:auto">
                        @if(empty($activeSessions))
                            <div class="text-center text-muted py-4 small">
                                <i class="bi bi-info-circle me-1"></i>{{ __('No active PPP sessions.') }}
                            </div>
                        @else
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size:.78rem">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('User') }}</th>
                                        <th>{{ __('Service') }}</th>
                                        <th>{{ __('IP') }}</th>
                                        <th>{{ __('Uptime') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(array_slice($activeSessions, 0, 15) as $sess)
                                        <tr>
                                            <td><i class="bi bi-person-fill text-primary me-1"></i><strong>{{ $sess['name'] ?? '-' }}</strong></td>
                                            <td><span class="badge text-bg-secondary">{{ $sess['service'] ?? 'pppoe' }}</span></td>
                                            <td><code>{{ $sess['address'] ?? '-' }}</code></td>
                                            <td><small class="text-muted">{{ $sess['uptime'] ?? '-' }}</small></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="card card-outline card-dark h-100">
                    <div class="card-header py-2">
                        <h3 class="card-title fs-6 mb-0">
                            <i class="bi bi-journal-text me-2 text-secondary"></i>{{ __('RouterOS Logs') }}
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('mikrotik-log-viewer') }}" class="btn btn-xs btn-outline-secondary">{{ __('All Logs') }}</a>
                        </div>
                    </div>
                    <div class="card-body p-2" style="max-height:260px;overflow-y:auto;background:#111417;font-family:monospace;font-size:.75rem;border-radius:0 0 .375rem .375rem">
                        @if(empty($recentLogs))
                            <div class="text-center py-3" style="color:#64748b">{{ __('No log entries.') }}</div>
                        @else
                            @foreach($recentLogs as $log)
                                @php
                                    $topics = $log['topics'] ?? 'info';
                                    $logColor = '#94a3b8';
                                    if (str_contains($topics,'error') || str_contains($topics,'critical')) $logColor = '#f87171';
                                    elseif (str_contains($topics,'warning')) $logColor = '#fbbf24';
                                    elseif (str_contains($topics,'account') || str_contains($topics,'pppoe')) $logColor = '#38bdf8';
                                @endphp
                                <div class="d-flex gap-2 py-1" style="border-bottom:1px solid #1e293b">
                                    <span style="color:#475569;min-width:58px;font-size:.68rem">{{ $log['time'] ?? '' }}</span>
                                    <span class="badge text-bg-secondary px-1 py-0" style="font-size:.65rem;align-self:center">{{ $topics }}</span>
                                    <span class="text-truncate" style="color:{{ $logColor }}">{{ $log['message'] ?? '' }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 7: IP Addresses --}}
        @if(!empty($ipAddresses))
            <div class="card card-outline card-warning mb-2">
                <div class="card-header py-2">
                    <h3 class="card-title fs-6 mb-0">
                        <i class="bi bi-hdd-network me-2 text-warning"></i>{{ __('IP Addresses') }}
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:.8rem">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Address') }}</th>
                                    <th>{{ __('Network') }}</th>
                                    <th>{{ __('Interface') }}</th>
                                    <th>{{ __('Comment') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($ipAddresses as $ip)
                                    <tr>
                                        <td><code>{{ $ip['address'] ?? '-' }}</code></td>
                                        <td><small class="text-muted">{{ $ip['network'] ?? '-' }}</small></td>
                                        <td><span class="badge text-bg-primary">{{ $ip['interface'] ?? '-' }}</span></td>
                                        <td><small class="text-muted">{{ $ip['comment'] ?? '-' }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

    @endif {{-- connected --}}
</div>
