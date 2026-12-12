<?php

namespace App\Livewire;

use App\Http\Controllers\CustomersController;
use App\Http\Controllers\SMSController;
use App\Models\CollectionSummary;
use App\Models\CustomersInfo;
use App\Services\PaymentService;
use App\Support\BillingCalendar;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentCollection extends Component
{
    use WithPagination;

    public $user_list;

    public $customer_list = '';

    public ?CustomersInfo $info_data = null;

    public $collectionSummary = [];

    public $highlightedIndex = 0;

    public $customers = [];

    public $limit = 10;

    // In your Livewire component
    public $total_amount = 0;

    public $paid_amount;

    public $due_amount = '';

    public $expire_date = '';

    public $advance_paid = 0;

    public function mount()
    {
        if (! hasAccess(['Super Admin'], ['payment-collection'])) {
            abort(403, 'Unauthorized action.');
        }

        return true;
    }
    
    /**
     * Returns a CustomersInfo query builder scoped to the reseller's
     * own customers when the logged-in user is a Reseller, otherwise
     * returns an unscoped query for admins.
     */
    private function resellerScope()
    {
        $user = auth()->user();

        if ($user->hasRole('Reseller') && $user->reseller) {
            return CustomersInfo::where('reseller_id', $user->reseller->id);
        }

        return CustomersInfo::query();
    }

    public function updatingCustomerList()
    {
        $this->limit = 10;
    }

    public function updatedCustomerList()
    {
        if ($this->customer_list) {
            // Fetch customers dynamically based on the search term
            $this->customers = $this->resellerScope()
                ->search($this->customer_list)
                ->leftJoin('p_p_p_secrets', 'p_p_p_secrets.id', '=', 'customers_infos.ppp_user_id')
                ->with('customerAddress')
                ->select('customers_infos.id', 'customers_infos.customer_unique_id', 'customers_infos.customer_name', 'customers_infos.email', 'customers_infos.mobile', 'customers_infos.status', 'p_p_p_secrets.username as username')
                ->take($this->limit)
                ->get();
        } else {
            $this->customers = [];
        }

        // Reset highlighted index whenever the list updates
        $this->highlightedIndex = 0;
    }

    public function loadMore()
    {
        $this->limit += 10;
        $this->updatedCustomerList();
    }

    public function incrementHighlight()
    {
        if ($this->highlightedIndex < count($this->customers) - 1) {
            $this->highlightedIndex++;
        }
    }

    public function decrementHighlight()
    {
        if ($this->highlightedIndex > 0) {
            $this->highlightedIndex--;
        }
    }

    public function selectHighlightedCustomer()
    {
        if (isset($this->customers[$this->highlightedIndex])) {
            $selectedCustomer = $this->customers[$this->highlightedIndex];
            $this->selectCustomer(encrypt($selectedCustomer->customer_unique_id));
        }
    }

    public function calculatePayment()
    {
        $billing = $this->info_data?->billing;

        if (! $billing) {
            return;
        }

        $paid = (float) $this->paid_amount;
        $this->due_amount = round((float) $billing->due_amount - $paid, 2);
        $this->advance_paid = round($paid - (float) $this->total_amount, 2);
        $this->expire_date = $paid >= 0
            ? BillingCalendar::expiryAfterPayment($billing, $this->due_amount, $this->advance_paid)
            : '';
    }

    public function selectCustomer($value)
    {
        // $this->paid_amount;
        $this->expire_date = '';
        $customer_id = decrypt($value);
        $this->customer_list = '';
        $this->customers = [];
        $this->info_data = $this->resellerScope()
            ->where('customer_unique_id', $customer_id)
            ->with([
                'customerAddress',
                'billing',
                'official',
                'pppUser',
                // 'collectionSummary' => function ($query) {
                //     $query->whereMonth('collection_date', Carbon::now()->month)
                //         ->whereYear('collection_date', Carbon::now()->year);
                // }
            ])
            ->first();
        if (! $this->info_data?->billing) {
            $this->info_data = null;
            flash()->error(__('Billing information not found.'));

            return;
        }

        $this->collectionSummary = CollectionSummary::where('customer_collection_unique_id', $customer_id)
            ->whereMonth('collection_date', Carbon::now()->month)
            ->whereYear('collection_date', Carbon::now()->year)
            ->get();
        $this->paid_amount = '';
        $this->total_amount = $this->info_data->billing->due_amount;
        $this->due_amount = (float) $this->total_amount;
    }

    public function savePayment()
    {
        if (! $this->validatePayment()) {
            return;
        }

        if ($this->info_data->status != 'active') {
            sweetalert()->showDenyButton()->info('Are you sure you want to Enable this customer?');

            return;
        }

        $this->paymentSubmit();
    }

    private function validatePayment(): bool
    {
        if (! $this->info_data) {
            flash()->error(__('Please select a customer first.'));

            return false;
        }

        $this->validate([
            'paid_amount' => 'required|numeric|min:1|max:99999999',
            'expire_date' => 'nullable|date',
        ]);

        return true;
    }

    #[On('sweetalert:confirmed')]
    public function onConfirmed(array $payload): void
    {
        if (! $this->validatePayment()) {
            return;
        }

        // customerEnable() sets the status itself, and only once the router has accepted it.
        $result = (new CustomersController)->customerEnable(encrypt($this->info_data->customer_unique_id))->getData(true);

        if (empty($result['success'])) {
            flash()->error($result['message'] ?? __('Failed to enable customer.'));
        }

        $this->info_data->refresh();
        $this->paymentSubmit();
    }

    #[On('sweetalert:denied')]
    public function onDeny(array $payload): void
    {
        $this->paymentSubmit();
    }

    public function paymentSubmit()
    {
        if (! $this->validatePayment()) {
            return;
        }

        try {
            $this->due_amount = app(PaymentService::class)->recordManualCollection($this->info_data, (float) $this->paid_amount, [
                'collected_by' => auth()->user()->email,
                'expire_date' => $this->expire_date,
            ]);
        } catch (\Throwable $th) {
            report($th);
            sweetalert()->error($th->getMessage(), ['title' => 'Error']);

            return;
        }

        try {
            // Fire reseller commission event
            event(new \App\Events\PackagePurchased($this->info_data, (float) $this->paid_amount));

            flash()->success('Payment added successfully.');
            $data = [
                'recipient' => $this->info_data->mobile,
                'customer_name' => $this->info_data->customer_name,
                'collection_amount' => $this->paid_amount,
                'ip_or_user_name' => $this->info_data->pppUser->username ?? '',
                'due_amount' => $this->due_amount,
                'company_name' => siteUrlSettings('site_name'),
            ];

            // Call the SMSController's method
            $response = app(SMSController::class)->paymentCollectionSMS($data);
            if ($response && $response->isSuccessful()) {
                flash()->success($response->getMessage());
            } else {
                flash()->error($response ? $response->getMessage() : 'Failed to send SMS notification.');
            }
        } catch (\Throwable $th) {
            sweetalert()->error($th->getMessage(), ['title' => 'Error']);
        } finally {
            $this->reset();
            $this->dispatch('focusInput');
        }
    }

    public function render()
    {
        return view('livewire.payment-collection')->layout('layouts.app');
    }
}
