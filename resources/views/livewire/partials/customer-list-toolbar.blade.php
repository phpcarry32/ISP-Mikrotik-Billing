<header class="customers-heading">
    <div class="customers-title"><h1>{{ __('Customers') }}</h1><span id="customers_count" aria-live="polite"></span></div>
    <div class="customers-actions">
        @if (hasAccess(['Super Admin'], ['push-customers']))
            <button type="button" onclick="confirmPushAllCustomers()" class="btn btn-outline-secondary"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>{{ __('Push to MikroTik') }}</button>
        @endif
        @can('create-customer')
            <a class="btn btn-primary" href="{{ route('new-customer') }}" wire:navigate><i class="bi bi-person-plus" aria-hidden="true"></i>{{ __('New customer') }}</a>
        @endcan
    </div>
</header>
<section class="customers-filters" aria-label="{{ __('Customer filters') }}">
    <div class="customer-status-tabs" role="group" aria-label="{{ __('Customer status') }}">
        @foreach ([
            'all_list' => 'All customers', 'all_active_list' => 'Active', 'collection_list' => 'Paid',
            'without_collection_list' => 'Unpaid', 'pending_customer' => 'Pending', 'disable_customer' => 'Disabled',
            'free_customer' => 'Free', 'inactive_customer' => 'Inactive',
        ] as $filterId => $filterLabel)
            <input type="radio" class="btn-check" name="collection" id="{{ $filterId }}" autocomplete="off" @checked($filterId === 'all_active_list')>
            <label class="customer-filter-tab" for="{{ $filterId }}">{{ __($filterLabel) }}<span class="customer-filter-count"></span></label>
        @endforeach
    </div>
    <div class="customer-extra-filters">
        @if ($routers->count() > 1)
            <div class="customer-select-filter"><label for="router_filter">{{ __('Router') }}</label><select class="form-select form-select-sm" id="router_filter"><option value="">{{ __('All routers') }}</option>@foreach ($routers as $router)<option value="{{ $router->router_name }}">{{ $router->router_name }}</option>@endforeach</select></div>
        @endif
        @if ($resellers->isNotEmpty())
            <div class="customer-select-filter">
                <label for="reseller_filter">{{ __('Reseller') }}</label>
                <select class="form-select form-select-sm" id="reseller_filter"><option value="">{{ __('Select reseller') }}</option><option value="all">{{ __('All reseller customers') }}</option>@foreach ($resellers as $reseller)<option value="{{ $reseller->id }}">{{ $reseller->company ?: ($reseller->user->name ?? __('Reseller')) }}</option>@endforeach</select>
                <input type="radio" class="btn-check" name="collection" id="reseller_all" data-reseller-id="" tabindex="-1" aria-hidden="true">
                @foreach ($resellers as $reseller)<input type="radio" class="btn-check" name="collection" id="reseller_{{ $reseller->id }}" data-reseller-id="{{ $reseller->id }}" tabindex="-1" aria-hidden="true">@endforeach
            </div>
        @endif
        <button type="button" id="reset_table" class="btn btn-outline-secondary customer-reset"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>{{ __('Reset filters') }}</button>
    </div>
</section>
