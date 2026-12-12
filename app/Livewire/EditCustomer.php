<?php

namespace App\Livewire;

use App\Http\Controllers\MikrotikController;
use App\Http\Controllers\ScheduledTasksController;
use App\Models\AddressField;
use App\Models\BillingInfo;
use App\Models\CustomersAddress;
use App\Models\CustomersInfo;
use App\Models\OfficialInfo;
use App\Models\PackageList;
use App\Models\PPPSecrets;
use App\Models\Reseller;
use App\Models\RouterList;
use App\Models\User;
use App\Rules\ValidPhoneDigits;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class EditCustomer extends Component
{
    use WithFileUploads;

    /**
     * What the form can edit, by section. The section and column name come from the browser, so
     * nothing outside this list is written. pppUser is shown to staff only, reseller_id needs create-reseller.
     */
    private const EDITABLE = [
        'customer' => ['customer_name', 'contact_person', 'parents_name', 'spouse_name', 'mobile', 'alternative_mobile', 'email', 'identification_no', 'profession'],
        'pppUser' => ['connection_date', 'package_name', 'username', 'password', 'profile', 'caller_id', 'comment', 'ppp_remote_ip', 'bandwidth', 'auto_disable_date', 'auto_disable_month'],
        'official' => ['service_charge', 'security_deposit', 'client_type', 'billing_type', 'connection_type', 'connectivity_type', 'distribution_location', 'description', 'note', 'connected_by', 'reseller_id', 'status'],
    ];

    private const CHECKBOXES = [
        'pppUser' => ['auto_disable'],
        'official' => ['bill_sms', 'continue_bill', 'bill_create'],
    ];

    #[Locked]
    public $customerId;

    public $fields = [];

    public $tempFields = [];

    #[Locked]
    public $ppp_user_id;

    public $routers;

    public $router_name;

    public $interface;

    public $ip_address;

    public $bandwidth;

    public $caller_id;

    public $profile;

    public $profileNames;

    public $service;

    public $queue_name;

    public $auto_disable_date;

    public $username;

    public $password;

    public $data = [];

    public $auto_disable;

    public $tempValue;

    public $ppp_remote_ip;

    public $comment;

    // public $dropdownOptions = [
    //     'customer_type' => ['Individual', 'Corporate'],
    //     'billing_status' => ['Active', 'Inactive', 'Pending'],
    // ];
    public $customerAddress = [];

    public $addressFields;

    public $packageLists;

    public $photo_url;

    public $userLists;

    public $resellersList = [];

    public $interfaceNames = [];

    public function mount($customerId)
    {
        $this->customerId = $customerId;
        $customer = $this->editableCustomer();

        $this->addressFields = AddressField::all();
        $this->routers = RouterList::all();
        $this->userLists = User::select('id', 'name', 'email')->get();
        if (hasAccess(['Super Admin'], ['create-reseller'])) {
            $this->resellersList = Reseller::with('user')->get();
        }
        $this->loadCustomerData();
        if (! $this->isReseller()) {
            $this->loadInterfaceNames();
        }

        // Load packages based on the customer's router or reseller mapping
        $this->loadPackageLists($customer);
    }

    private function isReseller(): bool
    {
        $user = auth()->user();

        return $user->hasRole('Reseller') || $user->reseller !== null;
    }

    /**
     * The customer being edited, after checking that this user may edit them. Every action goes
     * through here, because Livewire actions can be called without opening the page again.
     */
    private function editableCustomer(bool $staffOnly = false): CustomersInfo
    {
        $allowed = $this->isReseller()
            ? ! $staffOnly && auth()->user()->reseller?->isActive()
            : hasAccess(['Super Admin'], ['edit-customer']);
        abort_unless($allowed, 403, 'Unauthorized action.');

        $customer = CustomersInfo::where('customer_unique_id', decrypt($this->customerId))
            ->with('customerAddress', 'billing', 'official', 'pppUser', 'package')
            ->first();
        abort_unless($customer, 404, 'Customer not found.');
        abort_if($this->isReseller() && (int) $customer->reseller_id !== (int) auth()->user()->reseller->id, 403, 'Unauthorized action.');

        return $customer;
    }

    private function loadPackageLists($customer)
    {
        if ($customer && $customer->reseller_id) {
            $reseller = Reseller::find($customer->reseller_id);
            if ($reseller) {
                $this->packageLists = PackageList::where(function ($q) use ($reseller) {
                    $q->whereIn('id', $reseller->assignedPackages->pluck('id'))
                        ->orWhere('reseller_id', $reseller->id);
                })
                    ->pluck('package');
                return;
            }
        }
        
        $routerName = $this->fields['pppUser']['router_name'] ?? null;
        $this->packageLists = PackageList::where('router_name', ! empty($routerName) ? $routerName : null)
            ->pluck('package');
    }

    private function loadInterfaceNames()
    {
        if ($this->fields['pppUser']['router_name'] ?? false) {
            $routerName = $this->fields['pppUser']['router_name'];

            // Router details
            $router = RouterList::where('router_name', $routerName)->first();

            if ($router && $router->action === 'connected') {
                // Clear profileNames before updating (fix: was incorrectly writing to interfaceNames)
                $this->profileNames = [];

                try {
                    $results = app(MikrotikController::class)->singleRead(
                        $routerName,
                        '/ppp/profile/print',
                        '/ppp profile print without-paging terse'
                    );
                } catch (\Throwable $e) {
                    // The customer must stay editable while the router is down.
                    flash()->warning('Router: '.$e->getMessage());
                    $results = [];
                }

                foreach ($results as $item) {
                    if (is_array($item) && isset($item['name'])) {
                        $this->profileNames[] = $item['name'];
                    }
                }
            }
        }
    }

    private function loadCustomerData()
    {
        $customer = $this->editableCustomer();

        $addressFields = $this->addressFields; // Retrieve all AddressField entries

        $customerAddresses = $addressFields->mapWithKeys(function ($field) use ($customer) {
            $matchedValue = ''; // Default value

            // Loop through each address and find the first non-empty value for each field label
            foreach ($customer->customerAddress as $address) {
                $inputTypeKey = 'input_type_'.$field->input_type;

                // Check if the address field has a value for the current label
                if (! empty($address->{$inputTypeKey}) && $address->label_name === $field->label) {
                    $matchedValue = $address->{$inputTypeKey};
                    break; // Stop after finding the first non-empty matching value
                }
            }

            return [$field->label => $matchedValue];
        })->toArray();

        $this->ppp_user_id = $customer->ppp_user_id;
        // Initialize fields for the customer and related data
        $this->fields = [
            'customer' => [
                'customer_unique_id' => $customer->customer_unique_id ?? '',
                'customer_name' => $customer->customer_name ?? '',
                'contact_person' => $customer->contact_person ?? '',
                'parents_name' => $customer->parents_name ?? '',
                'spouse_name' => $customer->spouse_name ?? '',
                'mobile' => $customer->mobile ?? '',
                'alternative_mobile' => $customer->alternative_mobile ?? '',
                'email' => $customer->email ?? '',
                'identification_no' => $customer->identification_no ?? '',
                'profession' => $customer->profession ?? '',
                'created_at' => Carbon::parse($customer->created_at)->format('d M Y, h:i:s A') ?? '',
                'photo_url' => $customer->photo_url ?? '',
            ],
            'billing' => [
                'monthly_rent' => $customer->billing->monthly_rent ?? '',
                'additional_charge' => $customer->billing->additional_charge ?? '',
                'discount' => $customer->billing->discount ?? '',
                'advance' => $customer->billing->advance ?? '',
                'previous_due' => $customer->billing->previous_due ?? '',
                'vat' => $customer->billing->vat ?? '',
                'total_amount' => $customer->billing->total_amount ?? '',
                'billing_type' => $customer->billing->billing_type ?? '',
                // Add more billing-related fields
            ],
            'customerAddress' => $customerAddresses, // This will be an array of addresses

            'pppUser' => array_merge([
                'connection_date' => Carbon::parse($customer->connection_date)->format('d M Y') ?? '',
                'package_name' => $customer->package?->package ?? '',
                'ppp_user_id' => $this->ppp_user_id ?? '',
                // Resellers do not see the server section, so do not send them the PPP password either.
            ], $this->ppp_user_id !== null && ! $this->isReseller() ? [
                'router_name' => $customer->pppUser->router_name ?? '',
                'username' => $customer->pppUser->username ?? '',
                'password' => $customer->pppUser->password ?? '',
                'service' => $customer->pppUser->service ?? '',
                'profile' => $customer->pppUser->profile ?? '',
                'caller_id' => $customer->pppUser->caller_id ?? '',
                'comment' => $customer->pppUser->comment ?? '',
                'ppp_remote_ip' => $customer->pppUser->ppp_remote_ip ?? '',
                'bandwidth' => $customer->pppUser->bandwidth ?? '',
            ] : [],
                [
                    'auto_disable_date' => $customer->billing?->auto_disable_date ? Carbon::parse($customer->billing->auto_disable_date)->format('d M Y') : '',
                    'auto_disable_month' => $customer->billing?->auto_disable_month ? $customer->billing->auto_disable_month.' Month' : '',
                    'auto_disable' => $customer->billing->auto_disable ?? '',
                ]
            ),

            'official' => array_merge(
                [
                    'service_charge' => $customer->official->service_charge ?? '',
                    'security_deposit' => $customer->official->security_deposit ?? '',
                    'client_type' => $customer->official->client_type ?? '',
                    'billing_type' => $customer->official->billing_type ?? '',
                    'connection_type' => $customer->official->connection_type ?? '',
                    'connectivity_type' => $customer->official->connectivity_type ?? '',
                    'distribution_location' => $customer->official->distribution_location ?? '',
                    // 'bill_create' => $customer->official->bill_create ?? '',
                    'bill_sms' => $customer->official->bill_sms ?? '',
                    'continue_bill' => $customer->official->continue_bill ?? '',
                    'description' => $customer->official->description ?? '',
                    'note' => $customer->official->note ?? '',
                    'connected_by' => $customer->official?->connected_by ? ($this->userLists->where('id', $customer->official->connected_by)->first()->name ?? '') : '',
                ],
                hasAccess(['Super Admin'], ['create-reseller']) ? ['reseller_id' => $customer->reseller_id && $customer->reseller ? ($customer->reseller->company ? $customer->reseller->company . ' (' . $customer->reseller->user->name . ')' : $customer->reseller->user->name) : ''] : [],
                [
                    'status' => $customer->status ?? '',
                ]
            ),
        ];

        // Initialize class-level properties linked to the UI
        $this->router_name = $customer->pppUser->router_name ?? '';
        $this->service = $customer->pppUser->service ?? '';
        $this->auto_disable = $customer->billing->auto_disable ?? true;
        $this->auto_disable_date = $customer->billing->auto_disable_date ?? null;
    }

    public function resetPPPUser()
    {
        $this->auto_disable_date = $this->ip_address = $this->interface = $this->queue_name = $this->profile = $this->username = $this->password = $this->ppp_remote_ip = $this->caller_id = $this->bandwidth = $this->service = null;
    }

    public function deletePPPUser()
    {
        $customer = $this->editableCustomer(staffOnly: true);
        if (! $customer->pppUser) {
            flash()->error('This customer has no PPP user.');

            return;
        }

        $reseller = $customer->reseller;
        $oldStatus = $customer->status;

        try {
            DB::transaction(function () use ($customer) {
                $customer->pppUser->delete();
                $customer->update([
                    'ppp_user_id' => null,
                    'status' => 'inactive',
                    'reseller_id' => null,
                ]);

                // Last: if the router keeps the user they stay online, and our record must still say so.
                // A user that is already gone from the router is not an error.
                $customer->removeFromRouter();
            });
        } catch (\Throwable $e) {
            \Log::error('deletePPPUser failed for '.$customer->customer_unique_id.': '.$e->getMessage());
            flash()->error('PPP user was not deleted: '.$e->getMessage());

            return;
        }

        if ($reseller) {
            $resellerName = $reseller->user?->name ?? 'N/A';
            if ($reseller->company) {
                $resellerName = $reseller->company.' ('.$resellerName.')';
            }

            activity()
                ->performedOn($customer)
                ->causedBy(auth()->user())
                ->withProperties([
                    'Reseller Info' => [
                        'customer_unique_id' => $customer->customer_unique_id,
                        'customer_name' => $customer->customer_name,
                        'customer_mobile' => $customer->mobile,
                        'reseller_id' => $reseller->id,
                        'reseller_name' => $resellerName,
                        'customer_status' => $oldStatus,
                    ],
                ])
                ->log("Deleted PPP User for customer {$customer->customer_name} (ID: {$customer->customer_unique_id}) and unmapped from reseller {$resellerName}.");
        }
        flash()->warning('Customer PPP User deleted successfully!');
        $this->loadCustomerData();
    }

    public function getInterface($propertyName)
    {
        $this->editableCustomer(staffOnly: true);

        if (in_array($propertyName, ['service', 'router_name'])) {
            $this->data = [
                'service' => $this->service,
                'router_name' => $this->router_name,
            ];
            // Proceed only if service is static and router_name is set
            // auto disable date will be set only if router_name is set
            $normalizedRouterName = ! empty($this->router_name) ? $this->router_name : null;
            if ($normalizedRouterName) {
                $this->auto_disable = true;
                $this->auto_disable_date = now()->addDays(30)->format('Y-m-d');
            } else {
                $this->auto_disable = false;
                $this->auto_disable_date = $this->ip_address = $this->interface = $this->queue_name = $this->profile = $this->username = $this->password = $this->ppp_remote_ip = $this->caller_id = $this->bandwidth = $this->service = null;
            }
            // Proceed only if service is static and router_name is set than fetch interfaces and profile
            if ($this->service == 'static' && $normalizedRouterName) {
                try {
                    // Load physical interfaces via pooled/cached controller
                    $this->interfaceNames = [];
                    $results = app(MikrotikController::class)->singleRead(
                        $normalizedRouterName,
                        '/interface/print',
                        '/interface print without-paging terse where type="ether" or type="vlan"'
                    );
                    foreach ($results as $item) {
                        if (is_array($item) && isset($item['name'])) {
                            $this->interfaceNames[] = $item['name'];
                        }
                    }
                } catch (\Exception $e) {
                    flash()->error('Router '.$e->getMessage().' is not connected!');
                }

                $this->profileNames = [];
                $this->username = $this->password = $this->ppp_remote_ip = $this->caller_id = null;

                return;
            } elseif ($this->service == 'pppoe' && $normalizedRouterName) {
                // Proceed only if service is pppoe and router_name is set
                try {
                    // Load PPP profiles via pooled/cached controller
                    $this->profileNames = [];
                    $results = app(MikrotikController::class)->singleRead(
                        $normalizedRouterName,
                        '/ppp/profile/print',
                        '/ppp profile print without-paging terse'
                    );
                    foreach ($results as $item) {
                        if (is_array($item) && isset($item['name'])) {
                            $this->profileNames[] = $item['name'];
                        }
                    }
                } catch (\Exception $e) {
                    flash()->error('Router '.$e->getMessage().' is not connected!');
                }

                $this->interfaceNames = [];
                $this->ip_address = $this->queue_name = $this->caller_id = $this->bandwidth = null;

                return;
            } else {
                $this->interfaceNames = $this->profileNames = [];
                $this->auto_disable_date = $this->ip_address = $this->queue_name = $this->username = $this->password = $this->ppp_remote_ip = $this->caller_id = $this->bandwidth = $this->service = null;

                return;
            }
        }
    }

    public function rules()
    {
        return [
            'router_name' => 'required|required_with:service',
            'service' => 'nullable|required_with:router_name|in:static,pppoe',
            'interface' => 'nullable|required_if:service,static',
            'ip_address' => 'nullable|required_if:service,static|ip',
            'bandwidth' => 'nullable|required_if:service,static|regex:/^\d+(M|K)\/\d+(M|K)$/',
            'caller_id' => 'nullable|mac_address',
            'queue_name' => 'nullable|required_if:service,static|string|max:25',
            'profile' => 'nullable|required_if:service,pppoe|string|max:25',
            // 'username' => 'nullable|required_if:service,pppoe|string|max:25|unique:p_p_p_secrets,username',
            'username' => [
                'nullable',
                'required_if:service,pppoe',
                'string',
                'max:25',
                function ($attribute, $value, $fail) {
                    $customer = CustomersInfo::with('pppUser')
                        ->where('customer_unique_id', decrypt($this->customerId))
                        ->first();

                    if ($customer && $customer->pppUser) {
                        // Check if the new username is different from the current one
                        $currentUsername = $customer->pppUser->username ?? null;

                        if ($currentUsername !== $value) {
                            $exists = CustomersInfo::whereHas('pppUser', function ($query) use ($value) {
                                $query->where('username', $value);
                            })->exists();

                            if ($exists) {
                                $fail("The username '{$value}' is already taken within PPP users.");
                            }
                        }
                    }
                },
            ],
        ];
    }

    public function savePPPUser()
    {
        $customer = $this->editableCustomer(staffOnly: true);
        if ($customer->pppUser) {
            flash()->error('This customer already has a PPP user.');

            return;
        }

        try {
            $this->validate();

            DB::transaction(function () use ($customer) {
                $pppUser = PPPSecrets::firstOrNew([
                    'router_name' => $this->router_name,
                    'username' => ($this->username != '') ? $this->username : $this->queue_name,
                ]);

                // Check if the same PPP user ID is already linked to another customer
                $owner = $pppUser->exists ? CustomersInfo::where('ppp_user_id', $pppUser->id)->first() : null;
                if ($owner) {
                    throw new \RuntimeException("This PPP User ID is already assigned to another customer. {$owner->customer_name} ({$owner->customer_unique_id})!");
                }

                $pppUser->fill([
                    'password' => (string) $this->password,
                    'service' => $this->service,
                    'profile' => ($this->profile != '') ? $this->profile : $this->interface,
                    'bandwidth' => $this->bandwidth,
                    'comment' => $this->comment,
                    'caller_id' => $this->caller_id,
                    'status' => 'active',
                    'ppp_remote_ip' => ($this->ppp_remote_ip != '') ? $this->ppp_remote_ip : $this->ip_address,
                ])->save();

                if ($this->service === 'pppoe') {
                    BillingInfo::where('customer_bill_unique_id', $customer->customer_unique_id)->update([
                        'auto_disable_date' => $this->auto_disable_date ? Carbon::parse($this->auto_disable_date) : Carbon::now()->addDays(30),
                    ]);
                }

                $customer->status = 'active';
                $customer->pppUser()->associate($pppUser);
                $customer->save();

                // Last, so that a router failure undoes the local records.
                $customer->createOnRouter(disabled: false);
            });

            flash()->success('Customer PPP User created successfully!');

            // Reload customer data and reset form
            $this->loadCustomerData();
            $this->resetPPPUser();
        } catch (ValidationException $e) {
            // Validation failed, extract error messages
            $errors = $e->validator->errors()->all();

            // Loop through the errors and dispatch each as a toast notification
            foreach ($errors as $error) {
                flash()->error($error);
            }

            // Re-throw the validation exception to allow @error directive to work
            throw $e;
        } catch (\Throwable $e) {
            \Log::error('savePPPUser failed for '.$customer->customer_unique_id.': '.$e->getMessage());
            flash()->error('Error: '.$e->getMessage());
        }
    }

    public function removePhoto()
    {
        $this->photo_url = null;
        flash()->warning('Image Removed successfully!');
    }

    public function deletePhoto()
    {
        $customer = $this->editableCustomer();

        // Only ever delete an uploaded customer photo, whatever path the record holds.
        if (preg_match('#^customer-images/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$#D', (string) $customer->photo_url) && is_file(public_path($customer->photo_url))) {
            unlink(public_path($customer->photo_url));
        }
        $customer->update([
            'photo_url' => null,
        ]);
        $this->fields['customer']['photo_url'] = null;
        flash()->warning('Image Removed successfully!');
    }

    public function savePhoto()
    {
        $customer = $this->editableCustomer();

        if ($this->photo_url) {
            $this->validate(['photo_url' => 'image|mimes:jpeg,png,jpg,gif|max:2048']);

            $path = 'customer-images/'.uniqid().'.jpg';
            $manager = new ImageManager(new Driver);
            $image = $manager->read($this->photo_url->getRealPath());
            $image->resize(300, 300);
            $image->save(public_path($path));

            $customer->update([
                'photo_url' => $path,
            ]);
            flash()->success('Image uploaded successfully!');
        }
    }

    public function startEditing($field)
    {
        // Store the current value of the field being edited in tempFields
        data_set($this->tempFields, $field, data_get($this->fields, $field));
    }

    public function cancelEditing($field)
    {
        // Restore the value of the field from tempFields if editing is canceled
        if (data_get($this->tempFields, $field) !== null) {
            data_set($this->fields, $field, data_get($this->tempFields, $field));
            unset($this->tempFields[$field]); // Clear temp value after cancel
        }
    }

    public function checkboxUpdated($propertyName)
    {
        // Save the updated checkbox state to the database
        [$root, $group, $field] = array_pad(explode('.', (string) $propertyName), 3, null);
        $customer = $this->editableCustomer(staffOnly: $group === 'pppUser');
        abort_unless($root === 'fields' && in_array($field, self::CHECKBOXES[$group] ?? [], true), 403, 'Unauthorized action.');

        $record = $group === 'pppUser' ? $customer->billing : $customer->official;
        if ($record?->update([$field => ! empty($this->fields[$group][$field])])) {
            flash()->success('Data updated successfully!');
        }
    }

    protected $messages = [
        'mobile.regex' => 'Mobile number must start with "880" and be 11 digits long',
        'alternative_mobile.regex' => 'Mobile number must start with "880" and be 11 digits long',
        'identification_no.regex' => 'NID No must e number and it less than 9 or grater than 17 digit',
        'password.required' => 'Password is required. No Blank or Null Value Allowed.',
    ];

    public function updateCustomer($field, $value)
    {
        $customer = $this->editableCustomer();

        [$section, $attribute] = str_contains((string) $field, '.') ? explode('.', $field, 2) : ['customer', (string) $field];
        $addressField = $section === 'customerAddress' ? AddressField::where('label', $attribute)->first() : null;

        abort_unless($addressField || in_array($attribute, self::EDITABLE[$section] ?? [], true), 403, 'Unauthorized action.');
        abort_if($section === 'pppUser' && $this->isReseller(), 403, 'Unauthorized action.');
        abort_if($attribute === 'reseller_id' && ! hasAccess(['Super Admin'], ['create-reseller']), 403, 'Unauthorized action.');

        if ($section === 'official' && $attribute === 'status' && $value === 'free' && $this->isReseller()) {
            flash()->error('Unauthorized to set status to free.');

            return;
        }

        $rules = [
            'customer_name' => 'required|min:3|max:255',
            'mobile' => ['required', 'string', new ValidPhoneDigits],
            'email' => 'nullable|email',
            'alternative_mobile' => ['nullable', 'string', new ValidPhoneDigits],
            'identification_no' => 'nullable|regex:/^\d{9,17}$/',
            'bandwidth' => 'nullable|regex:/^\d+(M|K)\/\d+(M|K)$/',
            'caller_id' => 'nullable|mac_address',
            'profile' => 'nullable|string|max:25',
            'password' => ($customer->pppUser?->service === 'pppoe') ? 'required|string|min:3|max:25' : 'nullable|string|min:3|max:25',
            'username' => [
                'required',
                'string',
                'max:25',
                function ($attribute, $value, $fail) use ($customer) {
                    if ($customer->pppUser && $customer->pppUser->username !== $value) {
                        $exists = CustomersInfo::whereHas('pppUser', function ($query) use ($value) {
                            $query->where('username', $value);
                        })->exists();

                        if ($exists) {
                            $fail("The username '{$value}' is already taken within PPP users.");
                        }
                    }
                },
            ],
            'connected_by' => 'required|exists:users,id',
            'billing_type' => 'required|in:prepaid,postpaid',
            'connection_type' => 'required|in:fiber,wired,wireless',
            'connectivity_type' => 'required|in:shared,dedicated',
            'service_charge' => 'nullable|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'reseller_id' => 'nullable|exists:resellers,id',
            // pending and inactive are set by registration and by removing the PPP user, not here
            'status' => 'required|in:active,disable,free',
            'connection_date' => 'required|date',
            'auto_disable_month' => 'required|integer|between:0,12',
            'auto_disable_date' => 'required|date',
        ];

        $rule = $addressField
            ? ($addressField->required ? 'required|string|min:2' : 'nullable|string')
            : ($rules[$attribute] ?? 'nullable|string|max:255');
        $key = $addressField ? 'value' : $attribute; // an address label may contain a dot, which the validator would split
        $validation = Validator::make([$key => $value], [$key => $rule], $this->messages, [$key => str_replace('_', ' ', $attribute)]);

        if ($validation->fails()) {
            // If validation fails, show error message
            flash()->error($validation->errors()->first());

            return;
        }

        try {
            $saved = match (true) {
                $section === 'customerAddress' => $this->updateAddress($customer, $addressField, $value),
                $section === 'pppUser' => $this->updateServerField($customer, $attribute, $value),
                $section === 'official' => $this->updateOfficialField($customer, $attribute, $value),
                default => $customer->update([$attribute => $value]),
            };
        } catch (\Throwable $e) {
            \Log::error("Updating {$field} of {$customer->customer_unique_id} failed: ".$e->getMessage());
            flash()->error('Update failed, nothing was changed: '.$e->getMessage());

            return;
        }

        if (! $saved) {
            flash()->error('Related record not found.');

            return;
        }

        if ($attribute === 'reseller_id') {
            $this->loadCustomerData();
            $this->loadPackageLists($customer);
        } else {
            $shown = $attribute === 'connected_by' ? ($this->userLists->firstWhere('id', $value)->name ?? '') : $value;
            $this->fields[$section][$attribute] = $shown;
        }

        flash()->success(ucwords(str_replace('_', ' ', $attribute === 'reseller_id' ? 'reseller' : $attribute)).' updated successfully!');
    }

    private function updateAddress(CustomersInfo $customer, AddressField $field, $value): bool
    {
        return (bool) CustomersAddress::updateOrCreate(
            ['customer_address_unique_id' => $customer->customer_unique_id, 'label_name' => $field->label],
            ['input_type_'.$field->input_type => $value],
        );
    }

    /**
     * Server section: package and dates are ours alone, the rest mirrors the router.
     */
    private function updateServerField(CustomersInfo $customer, string $attribute, $value): bool
    {
        if ($attribute === 'connection_date') {
            return $customer->update(['connection_date' => date('Y-m-d', strtotime($value))]);
        }

        if ($attribute === 'package_name') {
            $query = PackageList::where('package', $value);
            if ($customer->reseller_id && ($reseller = Reseller::find($customer->reseller_id))) {
                $query->where(function ($q) use ($reseller) {
                    $q->whereIn('id', $reseller->assignedPackages->pluck('id'))
                        ->orWhere('reseller_id', $reseller->id);
                });
            } else {
                $query->where('router_name', $customer->pppUser?->router_name ?: null);
            }

            $packageId = $query->value('id');

            return ($packageId || ! $value) && $customer->update(['package_id' => $packageId]);
        }

        if ($attribute === 'auto_disable_date') {
            return (bool) $customer->billing?->update(['auto_disable_date' => date('Y-m-d', strtotime($value))]);
        }

        if ($attribute === 'auto_disable_month') {
            return (bool) $customer->billing?->update(['auto_disable_month' => $value]);
        }

        return $this->updateRouterUser($customer, $attribute, $value);
    }

    /**
     * Change the secret or queue here and on the router, or in neither place.
     */
    private function updateRouterUser(CustomersInfo $customer, string $attribute, $value): bool
    {
        $secret = $customer->pppUser;
        if (! $secret) {
            return false;
        }

        // The RouterOS name of our column; columns without one are kept locally only.
        $static = $secret->service === 'static';
        $property = ($static
            ? ['username' => 'name', 'bandwidth' => 'max-limit', 'ppp_remote_ip' => 'target', 'comment' => 'comment']
            : ['username' => 'name', 'password' => 'password', 'profile' => 'profile', 'caller_id' => 'caller-id', 'comment' => 'comment', 'ppp_remote_ip' => 'remote-address']
        )[$attribute] ?? null;

        // A suspended customer sits on the expired profile. Enabling them applies the new one.
        if ($attribute === 'profile' && in_array($customer->status, ['disable', 'inactive'], true)) {
            $property = null;
        }

        return DB::transaction(function () use ($secret, $attribute, $value, $property, $static) {
            $username = $secret->username;
            $secret->update([$attribute => $value]);

            if ($property && ! empty($secret->router_name)) {
                $router = app(MikrotikController::class);
                if ($static) {
                    $router->singleWrite($secret->router_name, '/queue simple set [find name='.$router->mtQuote($username).'] '.$property.'='.$router->mtQuote((string) $value));
                } else {
                    $router->updatePPPSecret($secret->router_name, $username, $property, (string) $value);
                }
            }

            return true;
        });
    }

    private function updateOfficialField(CustomersInfo $customer, string $attribute, $value): bool
    {
        if ($attribute === 'status') {
            return $this->updateStatus($customer, $value);
        }

        if ($attribute === 'reseller_id') {
            return $customer->update(['reseller_id' => $value ?: null]);
        }

        if ($attribute === 'billing_type') {
            $customer->billing?->update(['billing_type' => $value]);
        }

        return (bool) $customer->official?->update([$attribute => $value]);
    }

    private function updateStatus(CustomersInfo $customer, string $status): bool
    {
        return DB::transaction(function () use ($customer, $status) {
            $wasConnected = in_array($customer->status, ['active', 'free'], true) && $customer->pppUser?->status === 'active';

            if ($customer->pppUser && $status === 'active') {
                // Generate bill if not already generated, and reset BillingInfo only when newly generated
                ScheduledTasksController::generateBillForActivation($customer->customer_unique_id);
            }

            $customer->update(['status' => $status]);

            // "Free" is service without a bill: someone who was cut off has to be connected again.
            if ($customer->pppUser && ($status !== 'free' || ! $wasConnected)) {
                $connected = in_array($status, ['active', 'free'], true);
                $customer->pppUser->update(['status' => $connected ? 'active' : $status]);

                // Last: a refusal by the router undoes everything above.
                $customer->setRouterAccess($connected);
            }

            return true;
        });
    }

    public function render()
    {
        return view('livewire.edit-customer')->layout('layouts.app');
    }
}
