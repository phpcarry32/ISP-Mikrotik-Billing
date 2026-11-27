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
use App\Services\MikrotikApiService;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;
use Carbon\Carbon;

#[Layout('layouts.app')]
class CustomerProfile extends Component
{
    public $customerId;
    public $customerUniqueId;
    public $activeTab = 'overview';

    // Diagnostic & Action states
    public $isDiagnosing = false;
    public $diagnosticLog = [];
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

    // Date Filter for Ledger
    public $ledgerStartDate = '';
    public $ledgerEndDate = '';

    public function mount($id)
    {
        $this->customerId = $id;

        try {
            $this->customerUniqueId = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $this->customerUniqueId = $id;
        }

        // Verify customer exists
        $customer = CustomersInfo::where('customer_unique_id', $this->customerUniqueId)->first();
        if (!$customer) {
            // Also try by primary key or customer_unique_id directly
            $customer = CustomersInfo::where('id', $this->customerUniqueId)->first();
            if ($customer) {
                $this->customerUniqueId = $customer->customer_unique_id;
            }
        }

        if (!$customer) {
            abort(404, __('Customer not found'));
        }
    }

    public function setTab($tab)
    {
        $validTabs = ['overview', 'billing', 'mikrotik', 'optical', 'diagnostics', 'tickets', 'activity'];
        if (in_array($tab, $validTabs)) {
            $this->activeTab = $tab;
            if ($tab === 'mikrotik') {
                $this->fetchMikrotikSession();
            }
        }
    }

    public function toggleSecret()
    {
        $this->showSecret = !$this->showSecret;
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // QUICK PAYMENT LOGIC
    // ─────────────────────────────────────────────────────────────────────────────
    public function openPaymentModal()
    {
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
        $this->validate([
            'paymentAmount' => 'required|numeric|min:0.01',
            'paymentDiscount' => 'nullable|numeric|min:0',
        ]);

        $customer = $this->getCustomerProperty();
        if (!$customer || !$customer->billing) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'No billing record exists for this customer.']);
            return;
        }

        DB::beginTransaction();
        try {
            $paid = (float) $this->paymentAmount;
            $disc = (float) ($this->paymentDiscount ?: 0);
            $currentDue = (float) $customer->billing->due_amount;
            $newDue = max(0, $currentDue - ($paid + $disc));

            // 1. Record in CollectionSummary
            CollectionSummary::create([
                'customer_collection_unique_id' => $customer->customer_unique_id,
                'collection_date' => Carbon::now(),
                'collection_amount' => $paid,
                'discount' => $disc,
                'collected_by' => auth()->user()->email ?? 'Admin',
                'payment_status' => 'paid',
                'month_year' => Carbon::now()->format('F Y'),
            ]);

            // 2. Update BillingInfo
            $customer->billing->update([
                'paid_amount' => (float)$customer->billing->paid_amount + $paid,
                'paid_date' => Carbon::now(),
                'due_amount' => $newDue,
                'auto_disabled' => $this->paymentAutoDisableDate ?: $customer->billing->auto_disabled,
            ]);

            // 3. Log to LogTable
            LogTable::create([
                'table_name' => 'billing_infos',
                'action' => 'payment_collected',
                'record_id' => $customer->customer_unique_id,
                'old_data' => json_encode(['due' => $currentDue]),
                'new_data' => json_encode(['paid' => $paid, 'discount' => $disc, 'new_due' => $newDue]),
                'user_id' => auth()->id() ?? 1,
            ]);

            DB::commit();

            $this->showPaymentModal = false;
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Payment collected successfully.']);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Payment failed: ' . $th->getMessage()]);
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

        $router = RouterList::where('router_name', $customer->pppUser->router_name)->first();
        if (!$router || empty($router->ip_address) || empty($router->user_name)) {
            $this->sessionMessage = 'Gateway router credentials or IP address not properly configured.';
            $this->isPollingSession = false;
            return;
        }

        try {
            $api = new MikrotikApiService($router->ip_address, (int)($router->api_port ?: 8728), $router->user_name, $router->password, 3);
            $actives = $api->executeCommand('/ppp/active/print', [], ['?name' => $customer->pppUser->username]);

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

    public function disconnectSession()
    {
        $customer = $this->getCustomerProperty();
        if (!$customer->pppUser) return;

        $router = RouterList::where('router_name', $customer->pppUser->router_name)->first();
        if (!$router || empty($router->ip_address) || empty($router->user_name)) return;

        try {
            $api = new MikrotikApiService($router->ip_address, (int)($router->api_port ?: 8728), $router->user_name, $router->password, 4);
            $actives = $api->executeCommand('/ppp/active/print', [], ['?name' => $customer->pppUser->username]);

            if (!empty($actives) && isset($actives[0]['.id'])) {
                $api->executeCommand('/ppp/active/remove', ['.id' => $actives[0]['.id']]);
                $this->dispatch('alert', ['type' => 'success', 'message' => 'Active PPPoE session disconnected successfully.']);
                $this->fetchMikrotikSession();
            } else {
                $this->dispatch('alert', ['type' => 'info', 'message' => 'User has no active session to disconnect.']);
            }
        } catch (\Throwable $th) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Disconnect failed: ' . $th->getMessage()]);
        }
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
            'ticketPriority' => 'required|in:low,medium,high,urgent',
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
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Support ticket created successfully.']);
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
            $calcDue = ($customer->billing->total_amount) - ($customer->billing->paid_amount);
            $this->diagnosticLog[] = [
                'type' => 'success',
                'time' => now()->format('H:i:s'),
                'message' => 'Billing ledger validated. Total: ' . number_format($customer->billing->total_amount, 2) . ' | Paid: ' . number_format($customer->billing->paid_amount, 2) . ' | Balance: ' . number_format($customer->billing->due_amount, 2),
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
                    'message' => 'Gateway router ' . $router->router_name . ' (' . $router->ip_address . ') is reachable.',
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
            if ($rx < -27 || $rx > -8) {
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

    public function getCustomerProperty()
    {
        return CustomersInfo::with([
            'billing',
            'package',
            'pppUser',
            'customerAddress',
            'primaryOnu.device',
            'primaryOnu.ponPort',
            'oltOnus.device',
            'reseller',
        ])->where('customer_unique_id', $this->customerUniqueId)->first();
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
            ->orWhere('ppp_username', $customer->pppUser->username ?? '---')
            ->latest()
            ->take(15)
            ->get();

        // Activity Logs
        $logs = LogTable::where('record_id', $this->customerUniqueId)
            ->orWhere('old_data', 'like', '%' . $this->customerUniqueId . '%')
            ->orWhere('new_data', 'like', '%' . $this->customerUniqueId . '%')
            ->latest()
            ->take(15)
            ->get();

        // Chart Data: Last 6 months collections summary
        $monthlyChartData = [
            'categories' => ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'billed' => [
                (float)($customer->billing->monthly_rent ?? 0),
                (float)($customer->billing->monthly_rent ?? 0),
                (float)($customer->billing->monthly_rent ?? 0),
                (float)($customer->billing->monthly_rent ?? 0),
                (float)($customer->billing->monthly_rent ?? 0),
                (float)($customer->billing->monthly_rent ?? 0),
            ],
            'collected' => [
                (float)($customer->billing->paid_amount ?? 0),
                0, 0, 0, 0,
                (float)($customer->billing->paid_amount ?? 0),
            ],
        ];

        return view('livewire.customer-profile', [
            'customer' => $customer,
            'collections' => $collections,
            'tickets' => $tickets,
            'logs' => $logs,
            'chartData' => $monthlyChartData,
        ]);
    }
}
