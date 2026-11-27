<div class="card card-outline card-primary mb-2">
    <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h3 class="card-title fw-bold fs-6 mb-0">
            <i class="bi bi-people-fill me-2 text-primary"></i>
            {{ __('Customers') }}
            <span id="customers_count" class="badge text-bg-secondary ms-2 fw-normal" aria-live="polite"></span>
        </h3>
        <div class="card-tools d-flex align-items-center gap-2 flex-wrap">
            {{-- Router filter --}}
            @if ($routers->count() > 1)
                <select class="form-select form-select-sm" id="router_filter" style="min-width:130px;max-width:160px" title="{{ __('Router') }}">
                    <option value="">{{ __('All routers') }}</option>
                    @foreach ($routers as $router)
                        <option value="{{ $router->router_name }}">{{ $router->router_name }}</option>
                    @endforeach
                </select>
            @endif

            {{-- Reseller filter --}}
            @if ($resellers->isNotEmpty())
                <select class="form-select form-select-sm" id="reseller_filter" style="min-width:140px;max-width:170px" title="{{ __('Reseller') }}">
                    <option value="">{{ __('All resellers') }}</option>
                    <option value="all">{{ __('All reseller customers') }}</option>
                    @foreach ($resellers as $reseller)
                        <option value="{{ $reseller->id }}">{{ $reseller->company ?: ($reseller->user->name ?? __('Reseller')) }}</option>
                    @endforeach
                </select>
                {{-- Hidden radio inputs for DataTables filter logic --}}
                <input type="radio" class="btn-check" name="collection" id="reseller_all" data-reseller-id="" tabindex="-1" aria-hidden="true">
                @foreach ($resellers as $reseller)
                    <input type="radio" class="btn-check" name="collection" id="reseller_{{ $reseller->id }}" data-reseller-id="{{ $reseller->id }}" tabindex="-1" aria-hidden="true">
                @endforeach
            @endif

            {{-- Reset --}}
            <button type="button" id="reset_table" class="btn btn-sm btn-outline-secondary" title="{{ __('Reset filters') }}">
                <i class="bi bi-arrow-counterclockwise"></i>
            </button>

            {{-- Push to MikroTik --}}
            @if (hasAccess(['Super Admin'], ['push-customers']))
                <button type="button" onclick="confirmPushAllCustomers()" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-cloud-arrow-up me-1"></i>{{ __('Push to MikroTik') }}
                </button>
            @endif

            {{-- New Customer --}}
            @can('create-customer')
                <a class="btn btn-sm btn-primary" href="{{ route('new-customer') }}" wire:navigate>
                    <i class="bi bi-person-plus me-1"></i>{{ __('New Customer') }}
                </a>
            @endcan
        </div>
    </div>

    {{-- Status Filter Tabs --}}
    <div class="card-body p-0">
        <div class="d-flex align-items-center flex-wrap gap-1 px-3 py-2 border-bottom bg-light" role="group" aria-label="{{ __('Customer status') }}">
            @foreach ([
                'all_list'               => ['label' => 'All',      'icon' => 'bi-list-ul',          'color' => 'secondary'],
                'all_active_list'        => ['label' => 'Active',   'icon' => 'bi-check-circle-fill','color' => 'success'],
                'collection_list'        => ['label' => 'Paid',     'icon' => 'bi-cash-coin',        'color' => 'primary'],
                'without_collection_list'=> ['label' => 'Unpaid',   'icon' => 'bi-exclamation-circle','color' => 'danger'],
                'pending_customer'       => ['label' => 'Pending',  'icon' => 'bi-clock-fill',       'color' => 'warning'],
                'disable_customer'       => ['label' => 'Disabled', 'icon' => 'bi-slash-circle',     'color' => 'dark'],
                'free_customer'          => ['label' => 'Free',     'icon' => 'bi-gift-fill',        'color' => 'info'],
                'inactive_customer'      => ['label' => 'Inactive', 'icon' => 'bi-moon-fill',        'color' => 'secondary'],
            ] as $filterId => $meta)
                <input type="radio" class="btn-check" name="collection" id="{{ $filterId }}" autocomplete="off"
                    @checked($filterId === 'all_active_list')>
                <label class="btn btn-xs btn-outline-{{ $meta['color'] }} d-flex align-items-center gap-1 py-1 px-2" for="{{ $filterId }}" style="font-size:.78rem">
                    <i class="bi {{ $meta['icon'] }}" style="font-size:.8rem"></i>
                    {{ __($meta['label']) }}
                    <span class="badge text-bg-{{ $meta['color'] }} customer-filter-count" style="font-size:.65rem;min-width:16px"></span>
                </label>
            @endforeach
        </div>
    </div>
</div>
