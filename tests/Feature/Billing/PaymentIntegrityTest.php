<?php

namespace Tests\Feature\Billing;

use App\Exceptions\DuplicatePaymentException;
use App\Jobs\SyncCustomerRouterAccess;
use App\Models\CollectionSummary;
use App\Models\PaymentIntent;
use App\Models\PPPSecrets;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class PaymentIntegrityTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
    }

    private function pay(): PaymentService
    {
        return app(PaymentService::class);
    }

    public function test_full_payment_clears_the_due_and_extends_one_month(): void
    {
        $this->fakeRouter()->shouldReceive('enablePPPSecret')->once();
        $customer = $this->customer(['status' => 'disable']);

        $this->pay()->processSuccessPayment($customer, 1000, 'bkash', 'TRX1');

        $billing = $customer->billing()->first();
        $this->assertEquals(0, $billing->due_amount);
        $this->assertEquals(1000, $billing->paid_amount);
        $this->assertSame('2026-07-15', \Carbon\Carbon::parse($billing->auto_disable_date)->toDateString());
        $this->assertSame('active', $customer->fresh()->status);
    }

    public function test_the_same_transaction_is_credited_once(): void
    {
        $this->fakeRouter();
        $customer = $this->customer();
        $this->pay()->processSuccessPayment($customer, 400, 'bkash', 'TRX1');

        try {
            $this->pay()->processSuccessPayment($customer, 400, 'bkash', 'TRX1');
            $this->fail('The replay was credited.');
        } catch (DuplicatePaymentException) {
        }

        $this->assertSame(1, CollectionSummary::count());
        $this->assertEquals(400, $customer->billing()->first()->paid_amount);
    }

    public function test_the_database_itself_refuses_a_second_row_for_one_transaction(): void
    {
        $row = ['customer_collection_unique_id' => 'T1', 'collection_date' => now(), 'collection_amount' => 5, 'transaction_id' => 'SAME'];
        CollectionSummary::create($row);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        CollectionSummary::create($row);
    }

    public function test_a_part_payment_keeps_the_rest_of_the_debt(): void
    {
        $this->fakeRouter();
        $customer = $this->customer([], ['previous_due' => 2000, 'total_amount' => 3000, 'due_amount' => 3000]);

        $this->pay()->processSuccessPayment($customer, 500, 'bkash', 'TRX1');

        $this->assertEquals(2500, $customer->billing()->first()->due_amount);
    }

    public function test_a_router_outage_keeps_the_payment_and_does_not_claim_the_user_is_enabled(): void
    {
        Queue::fake();
        $this->fakeRouter(reachable: false);
        $customer = $this->customer(['status' => 'disable']);
        PPPSecrets::whereKey($customer->ppp_user_id)->update(['status' => 'disable']);

        $this->assertTrue($this->pay()->processSuccessPayment($customer, 1000, 'bkash', 'TRX1'));

        $this->assertSame(1, CollectionSummary::count());
        $this->assertSame('disable', PPPSecrets::find($customer->ppp_user_id)->status);
        Queue::assertPushed(SyncCustomerRouterAccess::class, 1);
    }

    public function test_zero_and_negative_payments_are_refused(): void
    {
        $customer = $this->customer();
        foreach ([0, -100] as $amount) {
            try {
                $this->pay()->processSuccessPayment($customer, $amount, 'bkash', 'X'.$amount);
                $this->fail("{$amount} was accepted");
            } catch (\InvalidArgumentException) {
            }
            try {
                $this->pay()->recordManualCollection($customer, $amount);
                $this->fail("{$amount} was accepted");
            } catch (\InvalidArgumentException) {
            }
        }
        $this->assertSame(0, CollectionSummary::count());
    }

    public function test_manual_collections_get_consecutive_invoice_numbers_and_keep_decimals(): void
    {
        $customer = $this->customer();

        $this->assertEquals(899.5, $this->pay()->recordManualCollection($customer, 100.50));
        $this->assertEquals(799, $this->pay()->recordManualCollection($customer, 50.50, ['discount' => 50]));

        $numbers = CollectionSummary::orderBy('id')->pluck('invoice_no')->map(fn ($n) => (int) $n);
        $this->assertSame(1, $numbers[1] - $numbers[0]);
        $billing = $customer->billing()->first();
        $this->assertEquals(50, $billing->discount);
        $this->assertEquals(950, $billing->total_amount);
    }

    public function test_reversing_a_collection_restores_the_balance_once(): void
    {
        $customer = $this->customer();
        $this->pay()->recordManualCollection($customer, 300);
        $collection = CollectionSummary::first();

        $this->pay()->reverseCollection($collection);
        $this->assertEquals(1000, $customer->billing()->first()->due_amount);

        try {
            $this->pay()->reverseCollection($collection);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertEquals(1000, $customer->billing()->first()->due_amount);
    }

    public function test_an_intent_is_marked_paid_with_its_payment(): void
    {
        $this->fakeRouter();
        $customer = $this->customer();
        $intent = PaymentIntent::start($customer, 1000, 'sslcommerz');

        $this->pay()->processSuccessPayment($customer, 1000, 'sslcommerz', 'TRX9', $intent);

        $this->assertSame('paid', $intent->fresh()->status);
    }
}
