<?php

namespace App\Livewire;

use App\Http\Controllers\SMSController;
use App\Models\CollectionSummary;
use App\Models\CustomersInfo;
use App\Services\PaymentService;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class CollectionEdit extends Component
{
    use WithPagination;

    public $user_list;

    public $customer_list = '';

    public $info_data = [];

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
        if (! hasAccess(['Super Admin'], ['payment-collection-edit'])) {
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
        if ($this->info_data) {
            $this->due_amount = round((float) $this->info_data->billing->due_amount - (float) $this->paid_amount, 2);
            $this->advance_paid = round((float) $this->paid_amount - (float) $this->total_amount, 2);
        }
    }

    public function savePayment()
    {
        if (! $this->info_data) {
            flash()->error(__('Please select a customer first.'));

            return;
        }

        $this->validate(['paid_amount' => 'required|numeric|min:1|max:99999999']);

        try {
            $this->due_amount = app(PaymentService::class)->recordManualCollection($this->info_data, (float) $this->paid_amount, [
                'collected_by' => auth()->user()->email,
            ]);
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
            $this->reset();
            $this->dispatch('focusInput');
        } catch (\Throwable $th) {
            report($th);
            flash()->error('Error: '.$th->getMessage());
        }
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
            $this->info_data = [];
            flash()->error(__('Billing information not found.'));

            return;
        }

        $this->collectionSummary = CollectionSummary::where('customer_collection_unique_id', $customer_id)
            ->whereMonth('collection_date', Carbon::now()->month)
            ->whereYear('collection_date', Carbon::now()->year)
            ->get();

        $this->total_amount = $this->info_data->billing->due_amount;
        $this->due_amount = round((float) $this->total_amount - (float) $this->paid_amount, 2);
    }

    public function deleteCollection($id)
    {
        // Scoped, so a reseller can only reverse payments of their own customers.
        $collection = CollectionSummary::whereIn('customer_collection_unique_id', $this->resellerScope()->select('customer_unique_id'))->find($id);
        if ($collection) {
            $colleted = $collection->collection_amount;

            try {
                $billing = app(PaymentService::class)->reverseCollection($collection);

                $successMsg = 'Collection deleted successfully.';
                if ($collection->payment_type === 'online' || $collection->payment_method === 'voucher') {
                    $successMsg .= ' Method: '.strtoupper($collection->payment_method).', TrxID/Code: '.$collection->transaction_id;
                }
                flash()->success($successMsg);

                // Send SMS if customer info is loaded
                if ($this->info_data && isset($this->info_data->customer_unique_id) && $this->info_data->customer_unique_id === $collection->customer_collection_unique_id) {
                    $data = [
                        'recipient' => $this->info_data->mobile,
                        'customer_name' => $this->info_data->customer_name,
                        'collection_amount' => $colleted,
                        'ip_or_user_name' => $this->info_data->pppUser->username ?? '',
                        'due_amount' => $billing->due_amount,
                        'company_name' => siteUrlSettings('site_name'),
                        'company_mobile' => siteUrlSettings('site_phone'),
                    ];

                    try {
                        $response = app(SMSController::class)->collectionDeleteSMS($data);
                        if ($response && $response->isSuccessful()) {
                            flash()->success($response->getMessage());
                        } else {
                            flash()->error($response ? $response->getMessage() : 'Failed to send SMS notification.');
                        }
                    } catch (\Exception $smsEx) {
                        \Log::error('Collection Delete SMS failed: '.$smsEx->getMessage());
                        flash()->error('Collection Delete SMS failed: '.$smsEx->getMessage());
                    }
                }

                $this->info_data = [];
            } catch (\Exception $e) {
                report($e);
                flash()->error('Error deleting collection: '.$e->getMessage());
            }
        } else {
            flash()->error('Collection not found.');
        }
        $this->info_data = [];
    }

    public function render()
    {
        return view('livewire.collection-edit')->layout('layouts.app');
    }
}
