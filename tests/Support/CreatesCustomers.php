<?php

namespace Tests\Support;

use App\Http\Controllers\MikrotikController;
use App\Models\BillingInfo;
use App\Models\CustomersInfo;
use App\Models\OfficialInfo;
use App\Models\PPPSecrets;
use App\Models\RouterList;

trait CreatesCustomers
{
    private int $customerCounter = 0;

    protected function customer(array $attributes = [], array $billing = []): CustomersInfo
    {
        $n = ++$this->customerCounter;
        $id = $attributes['customer_unique_id'] ?? 'T'.(1000 + $n);

        RouterList::firstOrCreate(['router_name' => 'lab'], ['ip_address' => '192.0.2.1', 'username' => 'x', 'password' => 'x', 'ssh_port' => 22, 'api_port' => 8728, 'action' => 'connected']);
        $secret = PPPSecrets::create([
            'router_name' => 'lab', 'username' => "user{$n}", 'password' => 'secret', 'service' => 'pppoe',
            'profile' => '10M', 'status' => 'active',
        ]);

        $customer = CustomersInfo::create(array_merge([
            'customer_unique_id' => $id, 'customer_name' => "Customer {$n}", 'mobile' => '0171100000'.$n,
            'ppp_user_id' => $secret->id, 'connection_date' => now(), 'status' => 'active',
        ], $attributes));

        BillingInfo::create(array_merge([
            'customer_bill_unique_id' => $id, 'billing_type' => 'prepaid', 'monthly_rent' => 1000,
            'additional_charge' => 0, 'vat' => 0, 'discount' => 0, 'advance' => 0, 'previous_due' => 0,
            'total_amount' => 1000, 'due_amount' => 1000, 'paid_amount' => 0, 'auto_disable' => 1,
            'auto_disable_date' => now()->toDateString(), 'auto_disable_month' => 0,
        ], $billing));
        OfficialInfo::create(['customer_office_unique_id' => $id, 'billing_type' => 'prepaid', 'connection_type' => 'fiber']);

        return $customer->fresh();
    }

    /** A router that accepts every command, or refuses every command. */
    protected function fakeRouter(bool $reachable = true): \Mockery\MockInterface
    {
        $router = \Mockery::mock(MikrotikController::class)->makePartial();
        foreach (['enablePPPSecret', 'disablePPPSecret', 'singleWrite'] as $method) {
            $call = $router->shouldReceive($method)->byDefault();
            $reachable ? $call->andReturn($method === 'enablePPPSecret' ? null : 'soft') : $call->andThrow(new \Exception('router unreachable'));
        }
        $this->app->instance(MikrotikController::class, $router);

        return $router;
    }
}
