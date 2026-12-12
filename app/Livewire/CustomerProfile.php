<?php

namespace App\Livewire;

use App\Models\CustomersInfo;
use App\Models\BillingInfo;
use App\Models\PPPSecrets;
use App\Models\OltOnu;
use App\Models\SupportTicket;
use App\Models\LogTable;
use App\Models\PaymentSummary;
use App\Models\CollectionSummary;
use App\Models\RouterList;
use App\Models\PackageList;
use App\Models\InventoryItem;
use App\Models\CustomerEquipment;
use App\Http\Controllers\MikrotikController;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;
use Carbon\Carbon;

#[Layout('layouts.app')]
class CustomerProfile extends Component
{
    private const VIEW = ['all-customer', 'view-customer', 'edit-customer'];
    private const EDIT = ['edit-customer'];
    private const PAY = ['payment-collection'];
    private const NETWORK = ['edit-customer', 'mikrotik-user-edit'];
    private const EQUIPMENT = ['edit-customer', 'manage-inventory'];
    private const SECRET = ['edit-customer', 'customer-server-info'];

    #[Locked]
    public $customerId;
    #[Locked]
    public $customerUniqueId;
    public $activeTab = 'overview';

    // Diagnostic & Action states
    public $isDiagnosing = false;
    public $diagnosticLog = [];
    #[Locked]
    public $showSecret = false;

    // Payment Modal State
    public $showPaymentModal = false;
    public $paymentAmount = 0;
    public $paymentDiscount = 0;
    public $paymentNote = '';
    public $paymentAutoDisableDate = '';

    // Live MikroTik Session State
    public $isPollingSession = false;
    public $liveSession = null;
    public $sessionMessage = null;

    // Support Ticket Modal State
    public $showTicketModal = false;
    public $ticketSubject = '';
    public $ticketPriority = 'medium';
    public $ticketDescription = '';

    // Change Package Modal State
    public $showPackageModal = false;
    public $selectedPackageId = '';
    public $packageNote = '';

    // Date Filter for Ledger
    public $ledgerStartDate = '';
    public $ledgerEndDate = '';

    // Equipment Assignment Modal State
    public bool $showAssignEquipmentModal = false;
    public ?int $selectedInventoryItemId = null;
    public string $equipmentType = 'onu';
    public string $equipmentDeviceName = '';
    public string $equipmentSerial = '';
    public string $equipmentMac = '';
    public string $equipmentOwnership = 'company_provided';
    public $equipmentDeposit = 0;
    public string $equipmentNotes = '';

    public function mount($id)
    {
        $this->authorizeAccess(self::VIEW);

        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            // The network pages link with the plain primary key.
        }

        $visible = fn () => CustomersInfo::visibleTo(auth()->user());
        $customer = $visible()->where('customer_unique_id', $id)->first() ?? $visible()->where('id', $id)->first();
        abort_unless($customer, 404, __('Customer not found'));

        $this->customerUniqueId = $customer->customer_unique_id;
        $this->customerId = Crypt::encrypt($customer->customer_unique_id);
    }

    /**
     * Every action checks for itself: Livewire actions can be called without reopening the page.
     */
    private function can(array $permissions, bool $staffOnly = false): bool
    {
        $user = auth()->user();
        $isReseller = $user && ($user->hasRole('Reseller') || $user->reseller);
        if ($isReseller && ($staffOnly || ! $user->reseller?->isActive())) {
            return false;
        }

        return hasAccess(['Super Admin'], $permissions);
    }

    private function authorizeAccess(array $permissions, bool $staffOnly = false): void
    {
        abort_unless($this->can($permissions, $staffOnly), 403, 'Unauthorized action.');
    }

    public function setTab($tab)
    {
        $validTabs = ['overview', 'billing', 'mikrotik', 'traffic', 'optical', 'diagnostics', 'tickets', 'equipment', 'notifications', 'activity'];
        if (in_array($tab, $validTabs)) {
            $this->activeTab = $tab;
            if (in_array($tab, ['mikrotik', 'traffic'])) {
                $this->fetchMikrotikSession();
            }
            if ($tab === 'billing') {
                $this->dispatch('tabChanged'); // draws the chart, which exists on this tab only
            }
        }
    }

    public function toggleSecret()
    {
        $this->authorizeAccess(self::SECRET, staffOnly: true);
        $this->showSecret = !$this->showSecret;
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // QUICK PAYMENT LOGIC
    // ─────────────────────────────────────────────────────────────────────────────
    public function openPaymentModal()
    {
        $this->authorizeAccess(self::PAY);
        $customer = $this->getCustomerProperty();
        $this->paymentAmount = $customer->billing ? max(0, $customer->billing->due_amount) : 0;
        $this->paymentDiscount = 0;
        $this->paymentNote = 'Cash Collection via Profile';
        $this->showPaymentModal = true;
    }

    public function closePaymentModal()
    {
        $this->showPaymentModal = false;
    }

    public function submitPayment()
    {
        $this->authorizeAccess(self::PAY);
        $this->validate([
            'paymentAmount' => 'required|numeric|min:0.01',
            'paymentDiscount' => 'nullable|numeric|min:0',
            'paymentAutoDisableDate' => 'nullable|date',
        ]);

        $customer = $this->getCustomerProperty();
        if (!$customer || !$customer->billing) {
            flash()->error('No billing record exists for this customer.');
            return;
        }

        try {
            app(\App\Services\PaymentService::class)->recordManualCollection($customer, (float) $this->paymentAmount, [
                'discount' => (float) ($this->paymentDiscount ?: 0),
                'expire_date' => $this->paymentAutoDisableDate,
                'collected_by' => auth()->user()->email,
            ]);

            $this->showPaymentModal = false;
            flash()->success('Payment collected successfully.');
            $this->dispatch('tabChanged'); // redraws the chart
        } catch (\Throwable $th) {
            report($th);
            flash()->error('Payment failed: ' . e($th->getMessage()));
        }
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // MIKROTIK LIVE SESSION & ACTIONS
    // ─────────────────────────────────────────────────────────────────────────────
    public function fetchMikrotikSession()
    {
        $this->isPollingSession = true;
        $this->sessionMessage = null;
        $this->liveSession = null;

        $customer = $this->getCustomerProperty();
        if (!$customer->pppUser) {
            $this->sessionMessage = 'No PPPoE user linked.';
            $this->isPollingSession = false;
            return;
        }

        $router = RouterList::where('router_name', $customer->pppUser->router_name)->where('action', 'connected')->first();
        if (!$router) {
            $this->sessionMessage = 'Gateway router is not configured or not connected.';
            $this->isPollingSession = false;
            return;
        }

        try {
            $mikrotik = app(MikrotikController::class);
            $actives = $mikrotik->singleRead(
                $router->router_name,
                '/ppp/active/print',
                '/ppp active print without-paging terse where name='.$mikrotik->mtQuote($customer->pppUser->username),
                ['name' => $customer->pppUser->username],
                bypassCache: true,
            );

            if (!empty($actives) && isset($actives[0])) {
                $act = $actives[0];
                $this->liveSession = [
                    'activeId' => $act['.id'] ?? null,
                    'address' => $act['address'] ?? 'N/A',
                    'uptime' => $act['uptime'] ?? 'N/A',
                    'callerId' => $act['caller-id'] ?? 'N/A',
                    'service' => $act['service'] ?? 'pppoe',
                    'sessionId' => $act['session-id'] ?? 'N/A',
                ];

                if ($this->activeTab === 'traffic') {
                    $this->liveSession += $this->currentRates($router->router_name, '<'.$this->liveSession['service'].'-'.$customer->pppUser->username.'>');
                }
            } else {
                $this->liveSession = [
                    'isOffline' => true,
                    'message' => 'User is currently offline (no active session on ' . $router->router_name . ').',
                ];
            }
        } catch (\Throwable $th) {
            $this->sessionMessage = 'Could not reach router: ' . $th->getMessage();
        }

        $this->isPollingSession = false;
    }

    /**
     * Current speed in Mbps, or nothing when the router did not answer.
     */
    private function currentRates(string $routerName, string $interface): array
    {
        $traffic = app(MikrotikController::class)->getLiveTraffic($routerName, $interface);
        // A failed read comes back as zeros without the interface name.
        if (! isset($traffic['name'])) {
            return [];
        }

        // Seen from the router: it sends (tx) what the customer downloads.
        return [
            'download' => number_format($traffic['tx-bits-per-second'] / 1_000_000, 2),
            'upload' => number_format($traffic['rx-bits-per-second'] / 1_000_000, 2),
        ];
    }

    public function disconnectSession()
    {
        $this->authorizeAccess(self::NETWORK);
        $secret = $this->getCustomerProperty()->pppUser;
        if (!$secret || empty($secret->router_name)) return;

        $result = app(MikrotikController::class)->kickPppActiveSession($secret->router_name, $secret->username);
        if (!$result['status']) {
            flash()->error('Disconnect failed: ' . e($result['message']));
            return;
        }

        flash()->success('Active PPPoE session disconnected successfully.');
        $this->fetchMikrotikSession();
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // SUPPORT TICKET LOGIC
    // ─────────────────────────────────────────────────────────────────────────────
    public function openTicketModal()
    {
        $this->ticketSubject = '';
        $this->ticketPriority = 'medium';
        $this->ticketDescription = '';
        $this->showTicketModal = true;
    }

    public function closeTicketModal()
    {
        $this->showTicketModal = false;
    }

    public function submitTicket()
    {
        $this->validate([
            'ticketSubject' => 'required|string|max:190',
            'ticketPriority' => 'required|in:low,medium,high',
            'ticketDescription' => 'required|string',
        ]);

        $customer = $this->getCustomerProperty();

        SupportTicket::create([
            'ticket_no' => 'TKT-' . strtoupper(uniqid()),
            'customer_unique_id' => $customer->customer_unique_id,
            'ppp_username' => $customer->pppUser->username ?? '',
            'subject' => $this->ticketSubject,
            'priority' => $this->ticketPriority,
            'status' => 'open',
            'description' => $this->ticketDescription,
            'assigned_user_id' => auth()->id(),
        ]);

        $this->showTicketModal = false;
        flash()->success('Support ticket created successfully.');
    }

    public function runDiagnostics()
    {
        $this->isDiagnosing = true;
        $this->diagnosticLog = [];

        $customer = $this->getCustomerProperty();
        $this->diagnosticLog[] = [
            'type' => 'info',
            'time' => now()->format('H:i:s'),
            'message' => 'Initiating system diagnostics for customer ' . $customer->customer_unique_id,
        ];

        // 1. Database & Billing integrity
        if ($customer->billing) {
            $this->diagnosticLog[] = [
                'type' => 'success',
                'time' => now()->format('H:i:s'),
                'message' => 'Billing record found. Total: ' . number_format($customer->billing->total_amount, 2) . ' | Paid: ' . number_format($customer->billing->paid_amount, 2) . ' | Balance: ' . number_format($customer->billing->due_amount, 2),
            ];
        } else {
            $this->diagnosticLog[] = [
                'type' => 'warning',
                'time' => now()->format('H:i:s'),
                'message' => 'No active billing record found for this customer.',
            ];
        }

        // 2. MikroTik Router & PPP Secret check
        if ($customer->pppUser) {
            $this->diagnosticLog[] = [
                'type' => 'info',
                'time' => now()->format('H:i:s'),
                'message' => 'PPP Secret mapped: ' . $customer->pppUser->username . ' on router [' . ($customer->pppUser->router_name ?? 'Default') . ']',
            ];

            // Attempt ping/status check via router record
            $router = RouterList::where('router_name', $customer->pppUser->router_name)->first();
            if ($router) {
                $this->diagnosticLog[] = [
                    'type' => 'success',
                    'time' => now()->format('H:i:s'),
                    'message' => 'Gateway router ' . $router->router_name . ' is configured.', // not contacted here
                ];
            } else {
                $this->diagnosticLog[] = [
                    'type' => 'warning',
                    'time' => now()->format('H:i:s'),
                    'message' => 'Gateway router config not found in RouterList database.',
                ];
            }
        } else {
            $this->diagnosticLog[] = [
                'type' => 'warning',
                'time' => now()->format('H:i:s'),
                'message' => 'No PPPoE secret attached to this customer account.',
            ];
        }

        // 3. OLT & ONU Optical status check
        $onu = $customer->primaryOnu;
        if ($onu) {
            $rx = $onu->rx_power;
            $status = $onu->status ?? 'unknown';
            $sigType = 'success';
            if (! $rx) {
                $sigType = 'info';
            } elseif ($rx < -27 || $rx > -8) {
                $sigType = 'danger';
            } elseif ($rx < -24) {
                $sigType = 'warning';
            }

            $this->diagnosticLog[] = [
                'type' => $sigType,
                'time' => now()->format('H:i:s'),
                'message' => 'ONU SN: ' . ($onu->sn ?? 'N/A') . ' | Status: ' . strtoupper($status) . ' | Rx Power: ' . ($rx ? $rx . ' dBm' : 'N/A') . ' | Tx: ' . ($onu->tx_power ? $onu->tx_power . ' dBm' : 'N/A'),
            ];
        } else {
            $this->diagnosticLog[] = [
                'type' => 'info',
                'time' => now()->format('H:i:s'),
                'message' => 'No ONU provisioned/assigned to this customer in OLT database.',
            ];
        }

        $this->diagnosticLog[] = [
            'type' => 'info',
            'time' => now()->format('H:i:s'),
            'message' => 'Diagnostics completed successfully at ' . now()->toDayDateTimeString(),
        ];

        $this->isDiagnosing = false;
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // CHANGE PACKAGE LOGIC
    // ─────────────────────────────────────────────────────────────────────────────
    /**
     * Resellers may only sell the packages assigned to them or created by them.
     */
    private function packages()
    {
        $reseller = auth()->user()->reseller;

        return PackageList::when($reseller, fn ($query) => $query->where(function ($q) use ($reseller) {
            $q->whereIn('id', $reseller->assignedPackages->pluck('id'))
                ->orWhere('reseller_id', $reseller->id);
        }));
    }

    public function openPackageModal()
    {
        $this->authorizeAccess(self::EDIT);
        $customer = $this->getCustomerProperty();
        $this->selectedPackageId = $customer->package_id ?? '';
        $this->packageNote = '';
        $this->showPackageModal = true;
    }

    public function closePackageModal()
    {
        $this->showPackageModal = false;
    }

    public function submitPackageChange()
    {
        $this->authorizeAccess(self::EDIT);
        $this->validate([
            'selectedPackageId' => 'required|exists:package_lists,id',
        ]);

        $customer = $this->getCustomerProperty();
        $newPackage = $this->packages()->find($this->selectedPackageId);
        abort_unless($newPackage, 403, 'Unauthorized action.');

        try {
            $this->changePackage($customer, $newPackage);
        } catch (\Throwable $e) {
            \Log::error('Package change for '.$customer->customer_unique_id.' failed: '.$e->getMessage());
            flash()->error('Package was not changed: ' . e($e->getMessage()));
            return;
        }

        $this->showPackageModal = false;
        flash()->success('Customer package updated successfully.');
    }

    private function changePackage(CustomersInfo $customer, PackageList $newPackage): void
    {
        DB::transaction(function () use ($customer, $newPackage) {
            $oldPackageId = $customer->package_id;
            $customer->update([
                'package_id' => $newPackage->id,
            ]);

            // Update Billing monthly rent if configured
            if ($customer->billing) {
                $customer->billing->update([
                    'monthly_rent' => $newPackage->price,
                ]);
            }

            // record_id is numeric and the data columns are JSON
            LogTable::create([
                'record_id' => $customer->id,
                'action' => 'Package Changed',
                'table_name' => 'customers_infos',
                'old_data' => json_encode(['package_id' => $oldPackageId]),
                'new_data' => json_encode(['package' => $newPackage->plan_label ?? $newPackage->package, 'price' => $newPackage->price, 'note' => $this->packageNote], JSON_UNESCAPED_UNICODE),
                'user_id' => auth()->id(),
            ]);

            // A static customer has a queue, not a PPP profile.
            $secret = $customer->pppUser;
            if (! $secret || $secret->service === 'static') {
                return;
            }

            $profile = $newPackage->package ?? $newPackage->plan_label;
            $secret->update(['profile' => $profile]);

            // Last, so that a refusal by the router undoes the change. A suspended customer sits on
            // the expired profile; enabling them applies the new one.
            if (! empty($secret->router_name) && ! in_array($customer->status, ['disable', 'inactive'], true)) {
                app(MikrotikController::class)->updatePPPSecret($secret->router_name, $secret->username, 'profile', $profile);
            }
        });
    }

    public function openAssignEquipmentModal()
    {
        $this->authorizeAccess(self::EQUIPMENT, staffOnly: true);
        $this->resetValidation();
        $this->reset([
            'selectedInventoryItemId', 'equipmentDeviceName', 'equipmentSerial', 
            'equipmentMac', 'equipmentDeposit', 'equipmentNotes'
        ]);
        $this->equipmentType = 'onu';
        $this->equipmentOwnership = 'company_provided';
        $this->showAssignEquipmentModal = true;
    }

    public function updatedSelectedInventoryItemId($itemId)
    {
        if ($itemId) {
            $item = InventoryItem::find($itemId);
            if ($item) {
                $this->equipmentDeviceName = $item->name;
                $this->equipmentType = in_array($item->category, ['onu', 'router']) ? $item->category : 'other';
            }
        }
    }

    public function saveAssignEquipment()
    {
        $this->authorizeAccess(self::EQUIPMENT, staffOnly: true);
        $this->validate([
            'selectedInventoryItemId' => 'nullable|exists:inventory_items,id',
            'equipmentDeviceName' => 'required|string|max:191',
            'equipmentSerial' => 'nullable|string|max:100',
            'equipmentMac' => 'nullable|string|max:100',
            'equipmentOwnership' => 'required|string|in:company_provided,customer_owned,purchased_from_isp',
            'equipmentDeposit' => 'nullable|numeric|min:0',
        ]);

        $customer = $this->getCustomerProperty();
        if (!$customer) {
            return;
        }

        $assigned = DB::transaction(function () use ($customer) {
            $item = null;
            if ($this->selectedInventoryItemId) {
                // One statement, so that two people cannot both take the last unit.
                if (! InventoryItem::whereKey($this->selectedInventoryItemId)->where('stock_quantity', '>', 0)->decrement('stock_quantity')) {
                    return false;
                }
                $item = InventoryItem::find($this->selectedInventoryItemId);
            }

            CustomerEquipment::create([
                'customer_id' => $customer->id,
                'inventory_item_id' => $item?->id,
                'item_type' => $this->equipmentType,
                'device_name' => $this->equipmentDeviceName,
                'serial_number' => $this->equipmentSerial,
                'mac_address' => $this->equipmentMac,
                'ownership_type' => $this->equipmentOwnership,
                'deposit_or_charge' => $this->equipmentDeposit ?: 0,
                'assigned_date' => now(),
                'warranty_expiry_date' => now()->addMonths($item ? $item->warranty_months : 12),
                'status' => 'active',
                'condition_notes' => $this->equipmentNotes,
                'assigned_by' => auth()->id(),
            ]);

            return true;
        });

        if (! $assigned) {
            $this->addError('selectedInventoryItemId', __('This item is out of stock.'));

            return;
        }

        $this->showAssignEquipmentModal = false;
        flash()->success('Equipment assigned to customer successfully.');
    }

    /**
     * Equipment still in service with this customer; nothing else may be returned or written off here.
     */
    private function activeEquipment(int $equipmentId): CustomerEquipment
    {
        $this->authorizeAccess(self::EQUIPMENT, staffOnly: true);

        return $this->getCustomerProperty()->activeEquipments()->findOrFail($equipmentId);
    }

    public function returnEquipment(int $equipmentId)
    {
        $eq = $this->activeEquipment($equipmentId);
        $eq->update([
            'status' => 'returned',
            'return_date' => now(),
        ]);

        // Restock inventory if tied to an inventory item
        if ($eq->inventory_item_id) {
            $item = InventoryItem::find($eq->inventory_item_id);
            if ($item) {
                $item->increment('stock_quantity', 1);
            }
        }

        flash()->success($eq->inventory_item_id ? 'Equipment returned and restocked in inventory.' : 'Equipment returned.');
    }

    public function markEquipmentDamaged(int $equipmentId)
    {
        $eq = $this->activeEquipment($equipmentId);
        $eq->update([
            'status' => 'damaged',
            'return_date' => now(),
        ]);

        flash()->warning('Equipment marked as damaged.');
    }

    public function getCustomerProperty()
    {
        $this->authorizeAccess(self::VIEW);

        return CustomersInfo::visibleTo(auth()->user())->with([
            'billing',
            'package',
            'pppUser',
            'customerAddress',
            'primaryOnu.device',
            'primaryOnu.ponPort',
            'oltOnus.device',
            'official',
            'reseller',
        ])->where('customer_unique_id', $this->customerUniqueId)->firstOrFail();
    }

    /**
     * Whether a log text is about this customer: "T100" must not match "T1001".
     */
    private function mentionsCustomer(?string $text): bool
    {
        return preg_match('/(?<![\w-])'.preg_quote($this->customerUniqueId, '/').'(?![\w-])/u', (string) $text) === 1;
    }

    /**
     * Charges and collections of the last six months, as recorded. A month without a bill is 0.
     */
    private function monthlyChartData(): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $end = now()->endOfMonth();
        $byMonth = fn ($rows, string $date, callable $amount) => $rows
            ->groupBy(fn ($row) => Carbon::parse($row->$date)->format('Y-m'))
            ->map(fn ($rows) => round((float) $rows->sum($amount), 2));

        // The charge of the month itself; previous_due and advance are carried over from earlier months.
        $billed = $byMonth(
            PaymentSummary::where('customer_payment_unique_id', $this->customerUniqueId)->whereBetween('summary_date', [$start, $end])->get(),
            'summary_date',
            fn ($bill) => $bill->monthly_rent + $bill->additional_charge + $bill->vat - $bill->discount,
        );
        $collected = $byMonth(
            CollectionSummary::where('customer_collection_unique_id', $this->customerUniqueId)->whereBetween('collection_date', [$start, $end])->get(),
            'collection_date',
            fn ($payment) => $payment->collection_amount,
        );

        $data = ['categories' => [], 'billed' => [], 'collected' => []];
        for ($month = $start->copy(); $month->lte($end); $month->addMonth()) {
            $data['categories'][] = $month->format('M Y');
            $data['billed'][] = $billed[$month->format('Y-m')] ?? 0;
            $data['collected'][] = $collected[$month->format('Y-m')] ?? 0;
        }

        return $data;
    }

    public function render()
    {
        $customer = $this->getCustomerProperty();

        // Billing ledger query
        $collectionsQuery = CollectionSummary::where('customer_collection_unique_id', $this->customerUniqueId);
        if ($this->ledgerStartDate && $this->ledgerEndDate) {
            $collectionsQuery->whereBetween('collection_date', [$this->ledgerStartDate, $this->ledgerEndDate]);
        }
        $collections = $collectionsQuery->latest()->take(25)->get();

        // Support tickets
        $tickets = SupportTicket::where('customer_unique_id', $this->customerUniqueId)
            ->latest()
            ->take(15)
            ->get();

        // Activity Logs
        $logs = LogTable::where(fn ($q) => $q->where('table_name', 'customers_infos')->where('record_id', $customer->id))
            ->orWhere('old_data', 'like', '%' . $this->customerUniqueId . '%')
            ->orWhere('new_data', 'like', '%' . $this->customerUniqueId . '%')
            ->latest()
            ->take(100)
            ->get()
            ->filter(fn ($log) => ($log->table_name === 'customers_infos' && (int) $log->record_id === $customer->id)
                || $this->mentionsCustomer($log->old_data . ' ' . $log->new_data))
            ->take(15);

        // Packages list for Change Package modal
        $packages = $this->packages()->orderBy('plan_label')->get();

        // Notification Logs
        $notifications = DB::table('notification_logs')
            ->where(fn ($q) => $q->where('message', 'like', '%' . $this->customerUniqueId . '%')->orWhere('title', 'like', '%' . $this->customerUniqueId . '%'))
            ->latest()
            ->take(100)
            ->get()
            ->filter(fn ($log) => $this->mentionsCustomer($log->title . ' ' . $log->message))
            // Batch entries list other customers too, which is not for a reseller to see.
            ->filter(fn ($log) => ! auth()->user()->reseller || str_starts_with($log->message, $this->customerUniqueId))
            ->take(20);

        // User Login Logs
        $loginLogs = DB::table('user_login_logs')
            ->where('username', $customer->customer_unique_id)
            ->orWhere('username', $customer->pppUser->username ?? '---')
            ->latest()
            ->take(15)
            ->get();

        // Customer Equipments and Available Inventory Items
        $customerEquipments = CustomerEquipment::with(['inventoryItem', 'assigner'])
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();

        $availableInventory = InventoryItem::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('livewire.customer-profile', [
            'customer' => $customer,
            'canEdit' => $this->can(self::EDIT),
            'canPay' => $this->can(self::PAY),
            'canEquip' => $this->can(self::EQUIPMENT, staffOnly: true),
            'canDisconnect' => $this->can(self::NETWORK),
            'canSeeSecret' => $canSeeSecret = $this->can(self::SECRET, staffOnly: true),
            'secretVisible' => $canSeeSecret && $this->showSecret,
            'collections' => $collections,
            'tickets' => $tickets,
            'logs' => $logs,
            'chartData' => $this->activeTab === 'billing' ? $this->monthlyChartData() : null,
            'packages' => $packages,
            'notifications' => $notifications,
            'loginLogs' => $loginLogs,
            'customerEquipments' => $customerEquipments,
            'availableInventory' => $availableInventory,
        ]);
    }
}
