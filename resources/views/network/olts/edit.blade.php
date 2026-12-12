<x-app-layout>
    <div class="container-fluid px-3 py-2">
        <header class="d-flex flex-wrap justify-content-between align-items-center py-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary text-white p-2 rounded-3 shadow-xs">
                    <i class="bi bi-hdd-rack-fill fs-5"></i>
                </span>
                <div>
                    <h1 class="fs-4 fw-bold mb-0 text-dark">{{ __('Edit OLT Device') }}</h1>
                    <p class="small text-muted mb-0">{{ __('Configure connection parameters for SNMP / Telnet / SSH polling') }}</p>
                </div>
            </div>
            <div>
                <a href="{{ route('network.olts.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold shadow-xs" wire:navigate>
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </header>

        @include('network.partials.olt-status')

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card card-outline card-primary shadow-xs">
                    <div class="card-header py-2">
                        <h3 class="card-title text-primary fs-6 fw-bold mb-0">
                            <i class="bi bi-gear-wide-connected me-2"></i>{{ __('OLT Hardware & Network Details') }}
                        </h3>
                    </div>
                    <form action="{{ route('network.olts.update', $olt) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="card-body p-3">
                            {{-- Row 1: Name, Brand, Model --}}
                            <div class="row g-2 mb-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-dark mb-1">{{ __('OLT Identifier / Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror" placeholder="e.g. Core-OLT-Huawei-01" value="{{ old('name', $olt->name) }}" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-dark mb-1">{{ __('Brand') }} <span class="text-danger">*</span></label>
                                    <select name="brand" class="form-select form-select-sm" required>
                                        <option value="huawei" @selected(old('brand', $olt->brand) === 'huawei')>Huawei (MA5608T / MA5800)</option>
                                        <option value="zte" @selected(old('brand', $olt->brand) === 'zte')>ZTE (C300 / C320)</option>
                                        <option value="vsol" @selected(old('brand', $olt->brand) === 'vsol')>V-SOL (EPON / GPON)</option>
                                        <option value="bdcom" @selected(old('brand', $olt->brand) === 'bdcom')>BDCOM</option>
                                        <option value="generic" @selected(old('brand', $olt->brand) === 'generic')>Generic SNMP GPON/EPON</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-dark mb-1">{{ __('Model / Chassis') }}</label>
                                    <input type="text" name="model" class="form-control form-control-sm" placeholder="e.g. MA5608T" value="{{ old('model', $olt->model) }}">
                                </div>
                            </div>

                            {{-- Row 2: IP Address & SNMP Settings --}}
                            <div class="p-2.5 mb-3 bg-light rounded-2 border">
                                <h6 class="fw-bold text-dark small mb-2 d-flex align-items-center">
                                    <i class="bi bi-broadcast text-info me-2"></i>{{ __('SNMP Polling (For Optical Rx/Tx Signal & Alarms)') }}
                                </h6>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('IP Address') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="ip_address" class="form-control form-control-sm @error('ip_address') is-invalid @enderror" placeholder="192.168.1.10" value="{{ old('ip_address', $olt->ip_address) }}" required>
                                        @error('ip_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('SNMP Port') }}</label>
                                        <input type="number" name="snmp_port" class="form-control form-control-sm" value="{{ old('snmp_port', $olt->snmp_port) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Community String') }}</label>
                                        <input type="text" name="snmp_community" class="form-control form-control-sm" value="{{ old('snmp_community', $olt->snmp_community) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Version') }}</label>
                                        <select name="snmp_version" class="form-select form-select-sm">
                                            <option value="2c" @selected(old('snmp_version', $olt->snmp_version) === '2c')>SNMP v2c</option>
                                            <option value="1" @selected(old('snmp_version', $olt->snmp_version) === '1')>SNMP v1</option>
                                            <option value="3" @selected(old('snmp_version', $olt->snmp_version) === '3')>SNMP v3</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- Row 3: CLI Management (Telnet / SSH for Configuration & Reboot) --}}
                            <div class="p-2.5 mb-2 bg-light rounded-2 border">
                                <h6 class="fw-bold text-dark small mb-2 d-flex align-items-center">
                                    <i class="bi bi-terminal text-success me-2"></i>{{ __('CLI Credentials (For Registration & Reboots)') }}
                                </h6>
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Telnet Port') }}</label>
                                        <input type="number" name="telnet_port" class="form-control form-control-sm" value="{{ old('telnet_port', $olt->telnet_port) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('SSH Port') }}</label>
                                        <input type="number" name="ssh_port" class="form-control form-control-sm" value="{{ old('ssh_port', $olt->ssh_port) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Username') }}</label>
                                        <input type="text" name="username" class="form-control form-control-sm" placeholder="root / admin" value="{{ old('username', $olt->username) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">{{ __('Password') }}</label>
                                        <input type="password" name="password" class="form-control form-control-sm" placeholder="{{ $olt->getRawOriginal('password') ? __('Saved. Leave blank to keep.') : '' }}" autocomplete="new-password">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer py-2 d-flex justify-content-end gap-2 bg-white">
                            <a href="{{ route('network.olts.index') }}" class="btn btn-xs btn-outline-secondary px-3 py-1" wire:navigate>{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-xs btn-success px-4 py-1 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i>{{ __('Update OLT Device') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>