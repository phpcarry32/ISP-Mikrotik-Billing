<?php

namespace Tests\Feature\Billing;

use App\Models\CollectionSummary;
use App\Models\PaymentIntent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PayBridge\Payment\Facades\PayBridge;
use PayBridge\Payment\Models\PaymentGatewaySetting;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class GatewayCallbackTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private const PORTAL = 'http://portal.localhost';

    private function gateway(string $code, array $credentials = []): void
    {
        PaymentGatewaySetting::updateOrCreate(['code' => $code], ['name' => $code, 'is_active' => true, 'credentials' => $credentials]);
    }

    private function gatewayReplies(array $reply): void
    {
        $driver = new class($reply)
        {
            public function __construct(private array $reply) {}

            public function verify(array $request): array
            {
                return $this->reply;
            }
        };
        PayBridge::shouldReceive('driver')->andReturn($driver);
    }

    public function test_a_forged_callback_credits_nobody(): void
    {
        $customer = $this->customer();
        $this->gateway('bangla_qr');

        foreach (['callback', 'success', 'webhook'] as $action) {
            $this->post(self::PORTAL."/payment/bangla_qr/{$action}", [
                'status' => 'success', 'amount' => 1000, 'payerReference' => $customer->customer_unique_id, 'transaction_id' => 'FAKE',
            ]);
        }

        $this->assertSame(0, CollectionSummary::count());
    }

    public function test_an_inactive_gateway_credits_nobody(): void
    {
        $customer = $this->customer();
        PaymentIntent::start($customer, 1000, 'aamarpay', 'portal', 'REF1');

        $this->post(self::PORTAL.'/payment/aamarpay/callback', ['mer_txnid' => 'REF1', 'pay_status' => 'Successful']);

        $this->assertSame(0, CollectionSummary::count());
    }

    public function test_a_confirmed_payment_is_credited_once_with_the_recorded_amount(): void
    {
        $this->fakeRouter();
        $customer = $this->customer();
        $this->gateway('aamarpay');
        PaymentIntent::start($customer, 1000, 'aamarpay', 'portal', 'REF1');
        $this->gatewayReplies(['success' => true, 'transaction_id' => 'REF1', 'amount' => 1000, 'currency' => 'BDT', 'raw_response' => ['mer_txnid' => 'REF1']]);

        $this->post(self::PORTAL.'/payment/aamarpay/callback', ['mer_txnid' => 'REF1'])
            ->assertRedirect(route('filament.portal.pages.portal-dashboard'))->assertSessionHas('flasher::envelopes');
        $this->post(self::PORTAL.'/payment/aamarpay/webhook', ['mer_txnid' => 'REF1']);

        $this->assertSame(1, CollectionSummary::count());
        $this->assertEquals(0, $customer->billing()->first()->due_amount);
    }

    public function test_a_wrong_amount_is_refused(): void
    {
        $customer = $this->customer();
        $this->gateway('aamarpay');
        PaymentIntent::start($customer, 1000, 'aamarpay', 'portal', 'REF1');
        $this->gatewayReplies(['success' => true, 'transaction_id' => 'REF1', 'amount' => 1, 'currency' => 'BDT', 'raw_response' => ['mer_txnid' => 'REF1']]);

        $this->post(self::PORTAL.'/payment/aamarpay/callback', ['mer_txnid' => 'REF1', 'amount' => 1000]);

        $this->assertSame(0, CollectionSummary::count());
        $this->assertEquals(1000, $customer->billing()->first()->due_amount);
    }

    public function test_mock_payment_needs_a_login(): void
    {
        $customer = $this->customer();

        $this->post(self::PORTAL.'/payment/mock/submit', ['customer_id' => $customer->id, 'customer_unique_id' => $customer->customer_unique_id, 'amount' => 1000, 'gateway' => 'bkash']);

        $this->assertSame(0, CollectionSummary::count());
    }

    public function test_router_control_routes_need_a_login(): void
    {
        foreach (['http://localhost', self::PORTAL, 'http://billing.localhost'] as $host) {
            $this->assertNotSame(200, $this->postJson($host.'/network/kick-session', ['customer_unique_id' => 'T1001'])->status());
            $this->assertNotSame(200, $this->getJson($host.'/network/router-health')->status());
        }
    }

    public function test_sms_gateway_keys_are_for_sms_staff_only(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)->get('http://billing.localhost/sms-bridge')->assertForbidden();
    }
}
