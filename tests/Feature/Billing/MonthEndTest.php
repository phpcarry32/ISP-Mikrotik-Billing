<?php

namespace Tests\Feature\Billing;

use App\Http\Controllers\ScheduledTasksController;
use App\Models\BillingInfo;
use App\Models\PaymentSummary;
use App\Models\PPPSecrets;
use App\Services\PaymentService;
use App\Support\BillingCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class MonthEndTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private function close(): void
    {
        app(ScheduledTasksController::class)->createMonthlyBill();
    }

    public function test_month_end_carries_the_balance_and_can_be_repeated(): void
    {
        $this->travelTo('2026-06-30 23:45:00');
        $customer = $this->customer();
        app(PaymentService::class)->recordManualCollection($customer, 400);

        $this->close();
        $this->close();

        $billing = $customer->billing()->first();
        $this->assertEquals(600, $billing->previous_due);
        $this->assertEquals(1600, $billing->due_amount);
        $this->assertEquals(0, $billing->paid_amount);
        $this->assertSame(1, PaymentSummary::count());
    }

    public function test_an_overpayment_becomes_credit(): void
    {
        $this->travelTo('2026-06-30 23:45:00');
        $customer = $this->customer();
        app(PaymentService::class)->recordManualCollection($customer, 1500);

        $this->close();

        $billing = $customer->billing()->first();
        $this->assertEquals(500, $billing->advance);
        $this->assertEquals(500, $billing->due_amount);
    }

    public function test_a_discount_is_not_charged_again_next_month(): void
    {
        $this->travelTo('2026-06-30 23:45:00');
        $customer = $this->customer();
        app(PaymentService::class)->recordManualCollection($customer, 900, ['discount' => 100]);

        $this->close();

        $this->assertEquals(1000, $customer->billing()->first()->due_amount);
    }

    public function test_one_broken_customer_does_not_stop_the_others(): void
    {
        $this->travelTo('2026-06-30 23:45:00');
        \App\Models\CustomersInfo::whereKey($this->customer()->id)->delete();
        $customer = $this->customer();

        $this->close();

        $this->assertEquals(2000, $customer->billing()->first()->due_amount);
    }

    public function test_a_suspended_customer_does_not_accrue_rent(): void
    {
        $this->travelTo('2026-05-31 23:45:00');
        $customer = $this->customer(['status' => 'disable']);
        $this->close();
        $this->travelTo('2026-06-30 23:45:00');
        $this->close();

        $this->assertEquals(1000, $customer->billing()->first()->due_amount);
    }

    #[DataProvider('expiryDates')]
    public function test_expiry_never_skips_a_month(string $today, string $expiry, string $expected): void
    {
        $this->travelTo($today);
        $billing = new BillingInfo(['monthly_rent' => 1000, 'auto_disable_month' => 0, 'auto_disable_date' => $expiry]);

        $this->assertSame($expected, BillingCalendar::expiryAfterPayment($billing, 0, 0));
    }

    public static function expiryDates(): array
    {
        return [
            '31 Jan to the end of February' => ['2026-01-31', '2026-01-31', '2026-02-28'],
            'leap year' => ['2028-01-31', '2028-01-31', '2028-02-29'],
            'leap day' => ['2028-02-29', '2028-02-29', '2028-03-29'],
            '31st in a 30 day month' => ['2026-04-10', '2026-03-31', '2026-05-30'],
            'across the year' => ['2026-12-31', '2026-12-31', '2027-01-31'],
        ];
    }

    private function overdueCustomers(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->customer([], ['auto_disable_date' => '2026-06-10']);
        }
    }

    public function test_every_overdue_customer_is_suspended(): void
    {
        $this->travelTo('2026-06-15 00:05:00');
        $this->fakeRouter();
        $this->overdueCustomers(5);

        app(ScheduledTasksController::class)->userDisable();

        $this->assertSame(5, \App\Models\CustomersInfo::where('status', 'disable')->count());
    }

    public function test_a_static_ip_customer_is_suspended_through_the_queue(): void
    {
        $this->travelTo('2026-06-15 00:05:00');
        $router = $this->fakeRouter();
        $router->shouldReceive('disablePPPSecret')->never();
        $router->shouldReceive('toggleSimpleQueue')->once()->with('lab', 'user1', false)->andReturn('OK');
        $this->overdueCustomers(1);
        PPPSecrets::query()->update(['service' => 'static']);

        app(ScheduledTasksController::class)->userDisable();

        $this->assertSame(1, \App\Models\CustomersInfo::where('status', 'disable')->count());
    }

    public function test_nobody_is_marked_suspended_when_the_router_refuses(): void
    {
        $this->travelTo('2026-06-15 00:05:00');
        $this->fakeRouter(reachable: false);
        $this->overdueCustomers(3);

        app(ScheduledTasksController::class)->userDisable();

        $this->assertSame(3, \App\Models\CustomersInfo::where('status', 'active')->count());
        $this->assertSame(3, PPPSecrets::where('status', 'active')->count());
    }
}
