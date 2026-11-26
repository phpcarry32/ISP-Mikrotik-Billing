<div class="create-customer-page" x-data="{ step: @entangle('step'), isLarge: window.innerWidth >= 992 }" @resize.window="isLarge = window.innerWidth >= 992">
    <header class="customer-form-heading">
        <h1>{{ __('New customer') }}</h1>
        <a href="{{ route(auth()->user()->hasRole('Reseller') ? 'reseller.customers.index' : 'customers.index') }}" wire:navigate class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>{{ __('Customers') }}</a>
    </header>
    @php
        $formSteps = auth()->user()->hasRole('Reseller')
            ? ['Personal', 'Address', 'Billing', 'Office']
            : ['Personal', 'Address', 'Network', 'Billing', 'Office'];
    @endphp
    <nav class="customer-form-steps d-lg-none" aria-label="{{ __('Registration steps') }}">
        @foreach($formSteps as $label)
            <button type="button" :class="{ 'is-active': step === {{ $loop->iteration }} }" :aria-current="step === {{ $loop->iteration }} ? 'step' : null" @click="$wire.validateStepAndGo({{ $loop->iteration }})">{{ __($label) }}</button>
        @endforeach
    </nav>
    <!-- Main Stack Form -->
    <form wire:submit.prevent="save">
        <div class="row g-3">
            <!-- Step 1: Customer Information -->
            <div class="col-12" x-show="isLarge || step === 1" x-transition.opacity>
                <x-customer-form-section>
                    <x-slot name="title">
                        {{ __('Customer Information') }}
                    </x-slot>
                    <x-slot name="aside">
                        <x-mikrotik.form-group
                            label="{{ __('Customer Name') }}"
                            name="customer_name"
                            type="text"
                            placeholder="{{ __('Customer Name (eg. Mr. John Doe)') }}"
                            required="true"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Email Address') }}"
                            name="email"
                            type="text"
                            placeholder="johndoe@example.com"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Identification No') }}"
                            name="identification_no"
                            type="text"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Mobile Number') }}"
                            type="mobile"
                            name="mobile"
                            required="true"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Alternate Mobile Number') }}"
                            type="mobile"
                            name="alternative_mobile"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Profession Details') }}"
                            type="text"
                            name="profession"
                            placeholder="{{ __('eg. Software Engineer, Student, etc.') }}"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Image') }}"
                            type="file"
                            name="photo_url"
                        />
                        @if ($photo_url)
                            <div class="mt-3 d-flex align-items-center gap-2">
                                <div>
                                    <label class="d-block text-muted small">{{ __('Photo Preview:') }}</label>
                                    <img src="{{ $photo_url->temporaryUrl() }}" alt="Image Preview" class="img-thumbnail" style="max-width: 150px; max-height: 150px; border-radius: 8px;">
                                </div>
                                <button type="button" class="btn btn-outline-danger btn-sm px-2" style="border-radius: 6px;" wire:click="removePhoto">
                                    <i class="bi bi-trash-fill"></i> {{ __('Remove') }}
                                </button>
                            </div>
                        @endif
                    </x-slot>

                </x-customer-form-section>
            </div>

            <!-- Step 2: Customer Address -->
            <div class="col-12" x-show="isLarge || step === 2" x-transition.opacity>
                <x-customer-form-section>
                    <x-slot name="title">
                        {{ __('Customer Address') }}
                    </x-slot>
                    <x-slot name="aside">
                        @foreach ($addressFields as $addressField)
                            <x-mikrotik.form-group
                                label="{{ __($addressField['label']) }}"
                                type="{{ $addressField['input_type'] }}"
                                name="address.{{$addressField['label']}}"
                                required="{{$addressField['required'] == 1 ? '*' : ''}}"
                                placeholder="{{$addressField['input_type'] == 'dropdown' ? __('Select Any One') : __($addressField['label'])}}"
                                :options="json_decode($addressField['dropdown_list'])"
                            />
                        @endforeach
                    </x-slot>

                </x-customer-form-section>
            </div>

            <!-- Step 3: Server Information -->
            @if(!auth()->user()->hasRole('Reseller'))
            <div class="col-12" x-show="isLarge || step === 3" x-transition.opacity>
                @can('mikrotik-user-create')
                    <x-customer-form-section>
                        <x-slot name="title">
                            {{ __('Server Information') }}
                        </x-slot>
                        <x-slot name="aside">
                            <x-mikrotik.form-group
                                label="{{ __('Connection Date') }}"
                                type="date"
                                name="connection_date"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Router Name') }}"
                                type="dropdown"
                                name="router_name"
                                wChange="getInterface('router_name')"
                                placeholder="{{ __('Select Any One') }}"
                                :options="$routers->pluck('router_name')->toArray()"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Service Type') }}"
                                type="dropdownKey"
                                name="service"
                                placeholder="{{ __('Select Any One') }}"
                                required="true"
                                :options="['static' => __('Static'), 'pppoe' => __('PPPoE')]"
                                wChange="getInterface('service')"
                                :groupstyle="$router_name != '' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Profile') }}"
                                type="dropdown"
                                name="profile"
                                wChange="packageName('profile')"
                                placeholder="{{ __('Select Any One') }}"
                                required="true"
                                :options="$profileNames"
                                :groupstyle="$service == 'pppoe' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Username/Secrets>Name') }}"
                                type="text"
                                name="username"
                                required="true"
                                placeholder="(eg. FC-40, JohnDoe)"
                                :groupstyle="$service == 'pppoe' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Password') }}"
                                type="text"
                                name="password"
                                :groupstyle="$service == 'pppoe' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('PPPoE Remote IP Address (Optional)') }}"
                                type="text"
                                name="ppp_remote_ip"
                                :groupstyle="$service == 'pppoe' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Interface Name') }}"
                                type="dropdown"
                                name="interface"
                                placeholder="{{ __('Select Any One') }}"
                                required="true"
                                :options="$interfaceNames"
                                :groupstyle="$service == 'static' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Simple Queues > Name') }}"
                                type="text"
                                name="queue_name"
                                required="true"
                                placeholder="(eg. FC-40, JohnDoe)"
                                :groupstyle="$service == 'static' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('IP Address') }}"
                                type="text"
                                name="ip_address"
                                :groupstyle="($router_name && $service == 'static') || !$router_name ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('MAC Address') }}"
                                type="text"
                                name="caller_id"
                                placeholder="(eg. 00:11:22:33:44:55)"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Bandwidth') }}"
                                type="text"
                                name="bandwidth"
                                placeholder="(e.g.,1K/1k, 1K/1M, 1M/1M, 10M/10M)"
                                :required="$service == 'static' ? true : false"
                                :groupstyle="($router_name && $service == 'static') || !$router_name ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Comment') }}"
                                type="text"
                                name="comment"
                            />
                            <x-mikrotik.form-group
                                checkboxLabel="{{ __('Auto Temporary Disable Feature') }}"
                                type="checkbox"
                                column="col-md-4 col-sm-4"
                                name="auto_disable"
                                :groupstyle="$router_name != '' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Expire Date') }}"
                                type="date"
                                column="col-md-4 col-sm-4"
                                name="auto_disable_date"
                                :value="$auto_disable_date"
                                :groupstyle="$router_name != '' ? '' : 'display: none;'"
                            />
                            <x-mikrotik.form-group
                                label="{{ __('Auto Temporary Month') }}"
                                type="dropdownKey"
                                column="col-md-4 col-sm-4"
                                name="auto_disable_month"
                                placeholder="{{ __('Select Any One') }}"
                                :options="['0' => __('Current Month'), '1' => __('1st Month'), '2' => __('2nd Month'), '3' => __('3rd Month') , '4' => __('4th Month'), '5' => __('5th Month'), '6' => __('6th Month'), '7' => __('7th Month'), '8' => __('8th Month'), '9' => __('9th Month'), '10' => __('10th Month'), '11' => __('11th Month'), '12' => __('12th Month')]"
                                selectedValue="0"
                                :groupstyle="$router_name != '' ? '' : 'display: none;'"
                            />
                        </x-slot>

                    </x-customer-form-section>
                @endcan
            </div>
            @endif

            <!-- Step 4 / 3 (Reseller): Billing Information -->
            <div class="col-12" x-show="isLarge || step === @if(!auth()->user()->hasRole('Reseller')) 4 @else 3 @endif" x-transition.opacity>
                <x-customer-form-section>
                    <x-slot name="title">
                        {{ __('Billing Information') }}
                    </x-slot>
                    <x-slot name="aside">
                        <x-mikrotik.form-group
                            label="{{ __('Package Name') }}"
                            type="dropdown"
                            name="package_name"
                            wChange="calculateTotal('package_name')"
                            placeholder="{{ __('Select Any One') }}"
                            required="true"
                            :options="$packages->pluck('package')->toArray()"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Monthly Charge') }}"
                            type="number"
                            name="monthly_rent"
                            wInput="calculateTotal('monthly_rent')"
                            required="true"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Due Amount') }}"
                            type="number"
                            wInput="calculateTotal('due_amount')"
                            name="due_amount"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Additional Charge') }}"
                            type="number"
                            wInput="calculateTotal('additional_charge')"
                            name="additional_charge"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Discount') }}"
                            type="number"
                            wInput="calculateTotal('discount')"
                            name="discount"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Advance') }}"
                            type="number"
                            wInput="calculateTotal('advance')"
                            name="advance"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Vat (%)') }}"
                            type="number"
                            wInput="calculateTotal('vat')"
                            name="vat"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Total Amount') }}"
                            type="number"
                            name="total_amount"
                            readonly
                        />
                    </x-slot>

                </x-customer-form-section>
            </div>

            <!-- Step 5 / 4 (Reseller): Office Information -->
            <div class="col-12" x-show="isLarge || step === @if(!auth()->user()->hasRole('Reseller')) 5 @else 4 @endif" x-transition.opacity>
                <x-customer-form-section>
                    <x-slot name="title">
                        {{ __('Office Information') }}
                    </x-slot>
                    <x-slot name="aside">
                        <x-mikrotik.form-group
                            label="{{ __('Billing Type') }}"
                            type="radio"
                            column="col-md-4 col-sm-4"
                            name="billing_type"
                            :options="['prepaid' => __('Prepaid'), 'postpaid' => __('Postpaid')]"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Type of Connection') }}"
                            type="radio"
                            column="col-md-4 col-sm-4"
                            name="connection_type"
                            :options="['fiber' => __('Fiber'), 'wired' => __('Wired'), 'wireless' => __('Wireless')]"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Type of Connectivity') }}"
                            type="radio"
                            column="col-md-4 col-sm-4"
                            name="connectivity_type"
                            :options="['shared' => __('Shared'), 'dedicated' => __('Dedicated')]"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Type of Client') }}"
                            type="dropdownKey"
                            name="client_type"
                            placeholder="{{ __('Select Any One') }}"
                            :options="['home' => __('Home'),'commercial' => __('Commercial'),'Corporate' => __('Corporate'), 'business' => __('Business')]"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Distribution Location Point') }}"
                            type="dropdownKey"
                            name="distribution_location"
                            placeholder="{{ __('Select Any One') }}"
                            :options="['DC' => 'DC', 'NOC' => 'NOC', 'POP'=>'POP']"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Description') }}"
                            type="text"
                            name="description"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Note') }}"
                            type="text"
                            name="note"
                        />
                        @php
                            $usersData =[];
                            if (auth()->user()->hasRole('Super Admin')) {
                                foreach ($users as $user) {
                                    $usersData[$user->id] = $user->name;
                                }
                            } else {
                                $usersData[auth()->id()] = auth()->user()->name;
                            }
                        @endphp
                        <x-mikrotik.form-group
                            label="{{ __('Connected By') }}"
                            type="dropdownKey"
                            name="connected_by"
                            placeholder="{{ __('Select Any One') }}"
                            required="true"
                            :options="$usersData"
                        />
                        <x-mikrotik.form-group
                            label="{{ __('Security Deposit') }}"
                            type="text"
                            name="security_deposit"
                        />
                    </x-slot>

                </x-customer-form-section>
            </div>

            <div class="col-12">
                <div class="customer-form-actions">
                    <a href="{{ route('new-customer') }}" wire:navigate class="btn btn-outline-secondary">{{ __('Clear form') }}</a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary d-lg-none" x-show="step > 1" @click="$wire.validateStepAndGo(step - 1)" wire:loading.attr="disabled">{{ __('Back') }}</button>
                        <button type="button" class="btn btn-primary d-lg-none" x-show="step < {{ count($formSteps) }}" @click="$wire.validateStepAndGo(step + 1)" wire:loading.attr="disabled">{{ __('Next') }}<i class="bi bi-arrow-right ms-2"></i></button>
                        <button type="submit" class="btn btn-primary" x-show="isLarge || step === {{ count($formSteps) }}" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">{{ __('Create customer') }}</span>
                            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@script
<script>
    $wire.on('mikrotikError', (interfaces) => {
        Swal.fire({
            title: @js(__('Create customer without router connection?')),
            text: typeof interfaces === 'string' ? interfaces : (interfaces.message || Object.values(interfaces).join(' ')),
            icon: 'warning', showCancelButton: true,
            confirmButtonText: @js(__('Create customer'))
        }).then(result => { if (result.isConfirmed) $wire.createUser(); });
    });
</script>
@endscript
