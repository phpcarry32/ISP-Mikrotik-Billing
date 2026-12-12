<?php

namespace App\Services;

use App\Events\PackagePurchased;
use App\Exceptions\DuplicatePaymentException;
use App\Http\Controllers\ScheduledTasksController;
use App\Http\Controllers\SMSController;
use App\Jobs\SyncCustomerRouterAccess;
use App\Models\BillingInfo;
use App\Models\CollectionSummary;
use App\Models\CustomersInfo;
use App\Models\PaymentIntent;
use App\Models\PaymentSummary;
use App\Models\Voucher;
use App\Support\BillingCalendar;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Process a successful online payment, update billing records,
     * record collection summary, and activate the user on MikroTik.
     *
     * The money is committed before the router is contacted: an unreachable router must not
     * undo a payment the customer has made. Router changes are retried from the queue.
     *
     * @throws DuplicatePaymentException when the transaction has already been credited
     */
    public function processSuccessPayment(CustomersInfo $customer, float $amount, string $gateway, string $trxId, ?PaymentIntent $intent = null): bool
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        try {
            $newDue = DB::transaction(fn () => $this->creditOnlinePayment($customer, $amount, $gateway, $trxId, $intent));
        } catch (UniqueConstraintViolationException $e) {
            // Two callbacks for one transaction arrived together and the other one won.
            if (CollectionSummary::where('transaction_id', $trxId)->exists()) {
                throw new DuplicatePaymentException($trxId);
            }
            throw $e;
        } catch (DuplicatePaymentException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('PaymentService processing failed: '.$e->getMessage());
            throw $e;
        }

        $customer->refresh();

        // Fire reseller commission event
        event(new PackagePurchased($customer, $amount));

        // Voucher redemption wraps this call in its own transaction, so wait for the outermost commit.
        DB::afterCommit(function () use ($customer, $amount, $newDue) {
            SyncCustomerRouterAccess::nowOrLater($customer);
            $this->sendConfirmation($customer, $amount, $newDue);
        });

        return true;
    }

    private function creditOnlinePayment(CustomersInfo $customer, float $amount, string $gateway, string $trxId, ?PaymentIntent $intent): float
    {
        // Payments for one customer are applied one at a time, each seeing the previous balance.
        $customer = CustomersInfo::whereKey($customer->getKey())->lockForUpdate()->firstOrFail();

        if (CollectionSummary::where('transaction_id', $trxId)->exists()) {
            throw new DuplicatePaymentException($trxId);
        }

        // Fetch reseller of the voucher if it was voucher recharge, or customer's reseller
        $reseller = $gateway === 'voucher' ? Voucher::where('code', $trxId)->first()?->reseller : null;
        $reseller ??= $customer->reseller;

        // If bill not yet generated for current month, generate it before calculating due and applying payment
        ScheduledTasksController::generateBillForActivation($customer->customer_unique_id);

        $billing = BillingInfo::where('customer_bill_unique_id', $customer->customer_unique_id)->lockForUpdate()->first();
        if (! $billing) {
            throw new \RuntimeException("Billing information not found for customer {$customer->customer_unique_id}");
        }

        $useProrated = $reseller ? (bool) $reseller->getSetting('use_prorated_validity', true) : true;
        $allowPartialActivation = $reseller ? (bool) $reseller->getSetting('allow_partial_activation', false) : false;

        $rent = (float) $billing->monthly_rent ?: 1.00;
        $currentDue = (float) $billing->due_amount;
        $newDue = round(max(0.00, $currentDue - $amount), 2);
        $advancePaid = round(max(0.00, $amount - $currentDue), 2);

        // Daily validity is for part payments. Someone who clears the whole bill (for example a
        // discounted one that is lower than the rent) gets the normal monthly extension.
        $clearsBill = $currentDue > 0 && $newDue == 0;
        $isProratedApplied = $useProrated && $amount < $rent && ! $clearsBill;

        if ($isProratedApplied) {
            $proratedDays = max(1, (int) round(($amount / $rent) * 30));
            $baseDate = today();
            if ($billing->auto_disable_date) {
                $currentExpire = Carbon::parse($billing->auto_disable_date)->startOfDay();
                if ($currentExpire->gt($baseDate)) {
                    $baseDate = $currentExpire;
                }
            }
            $expireDate = $baseDate->addDays($proratedDays)->format('Y-m-d');
        } else {
            $expireDate = BillingCalendar::rollPastToday(
                BillingCalendar::expiryAfterPayment($billing, $newDue, $advancePaid),
                $billing->auto_disable_month
            );
        }

        CollectionSummary::create([
            'customer_collection_unique_id' => $customer->customer_unique_id,
            'collection_date' => Carbon::now(),
            'collection_amount' => $amount,
            'collected_by' => 'Online Payment ('.strtoupper($gateway).')',
            'payment_type' => 'online',
            'payment_method' => $gateway,
            'transaction_id' => $trxId,
            'payment_status' => 'paid',
            'bill_month' => Carbon::now()->format('F Y'),
        ]);

        $billing->update([
            'paid_amount' => (float) $billing->paid_amount + $amount,
            'paid_date' => Carbon::now(),
            'auto_disable_date' => $expireDate,
            'due_amount' => $newDue,
        ]);

        // Update customer status based on due and partial activation setting
        if ($newDue == 0 || $allowPartialActivation || $isProratedApplied) {
            $customer->status = 'active';
            $customer->disable_count = 0;
        } else {
            $customer->status = 'inactive';
        }
        $customer->save();

        $intent?->markPaid($trxId);

        return $newDue;
    }

    /**
     * Record a payment taken by staff. The balance is read and written under a lock, never
     * taken from the browser.
     *
     * @param  array{discount?: float, expire_date?: ?string, collected_by?: ?string}  $options
     * @return float the amount still due (negative when the customer is in credit)
     */
    public function recordManualCollection(CustomersInfo $customer, float $amount, array $options = []): float
    {
        $amount = round($amount, 2);
        $discount = round((float) ($options['discount'] ?? 0), 2);

        if ($amount <= 0 || $discount < 0) {
            throw new \InvalidArgumentException(__('Payment amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($customer, $amount, $discount, $options) {
            CustomersInfo::whereKey($customer->getKey())->lockForUpdate()->firstOrFail();
            $billing = BillingInfo::where('customer_bill_unique_id', $customer->customer_unique_id)->lockForUpdate()->first();
            if (! $billing) {
                throw new \RuntimeException(__('Billing information not found.'));
            }

            CollectionSummary::create([
                'customer_collection_unique_id' => $customer->customer_unique_id,
                'collection_date' => Carbon::now(),
                'collection_amount' => $amount,
                'collected_by' => $options['collected_by'] ?? null,
                'payment_status' => 'paid',
                'bill_month' => Carbon::now()->format('F Y'),
            ]);

            $newDue = round((float) $billing->due_amount - $amount - $discount, 2);
            $changes = [
                'paid_amount' => (float) $billing->paid_amount + $amount,
                'paid_date' => Carbon::now(),
                'due_amount' => $newDue,
            ];
            if (! empty($options['expire_date'])) {
                $changes['auto_disable_date'] = $options['expire_date'];
            }
            if ($discount > 0) {
                // The month-end job rebuilds the balance from these, so a discount kept only
                // in due_amount would be charged again next month.
                $changes['discount'] = (float) $billing->discount + $discount;
                $changes['total_amount'] = (float) $billing->total_amount - $discount;
            }
            $billing->update($changes);

            return $newDue;
        });
    }

    /**
     * Remove a recorded payment and put its amount back on the customer's balance.
     */
    public function reverseCollection(CollectionSummary $collection): BillingInfo
    {
        return DB::transaction(function () use ($collection) {
            CustomersInfo::withTrashed()->where('customer_unique_id', $collection->customer_collection_unique_id)->lockForUpdate()->first();

            // A second click, or a second cashier, must not put the amount back twice.
            $collection = CollectionSummary::whereKey($collection->getKey())->lockForUpdate()->firstOrFail();
            $billing = BillingInfo::where('customer_bill_unique_id', $collection->customer_collection_unique_id)->lockForUpdate()->first();
            if (! $billing) {
                throw new \RuntimeException(__('Billing information not found.'));
            }

            $amount = (float) $collection->collection_amount;

            if (Carbon::parse($collection->collection_date)->isSameMonth(now())) {
                $paid = (float) $billing->paid_amount - $amount;
                // total - paid, rather than due + amount: an overpayment is stored as zero due.
                $billing->update([
                    'paid_amount' => $paid,
                    'due_amount' => round((float) $billing->total_amount - $paid, 2),
                ]);
            } else {
                // That month is closed; its balance was carried into this one.
                $billing->update([
                    'previous_due' => (float) $billing->previous_due + $amount,
                    'total_amount' => (float) $billing->total_amount + $amount,
                    'due_amount' => (float) $billing->due_amount + $amount,
                ]);
            }

            if ($collection->payment_method === 'voucher' || $collection->payment_type === 'voucher') {
                Voucher::where('code', $collection->transaction_id)->first()?->update([
                    'status' => 'unused',
                    'used_by_customer_id' => null,
                    'used_at' => null,
                ]);
            }

            $collection->delete();

            return $billing;
        });
    }

    private function sendConfirmation(CustomersInfo $customer, float $amount, float $newDue): void
    {
        try {
            $smsResponse = app(SMSController::class)->paymentCollectionSMS([
                'recipient' => $customer->mobile,
                'customer_name' => $customer->customer_name,
                'collection_amount' => $amount,
                'ip_or_user_name' => $customer->pppUser->username ?? '',
                'due_amount' => $newDue,
                'company_name' => siteUrlSettings('site_name') ?: config('app.name'),
            ]);
            if ($smsResponse && ! $smsResponse->isSuccessful()) {
                Log::warning("SMS Confirmation not delivered for {$customer->customer_unique_id}: ".$smsResponse->getMessage());
            }
        } catch (\Throwable $e) {
            Log::error("SMS Confirmation failed for {$customer->customer_unique_id}: ".$e->getMessage());
        }
    }
}
