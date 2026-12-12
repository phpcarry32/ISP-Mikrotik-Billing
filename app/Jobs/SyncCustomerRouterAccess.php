<?php

namespace App\Jobs;

use App\Http\Controllers\MikrotikController;
use App\Models\CustomersInfo;
use App\Models\NotificationLogs;
use App\Models\PPPSecrets;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Makes the router match the customer's billing status.
 *
 * It reads the status when it runs, so a late retry never applies an outdated decision.
 */
class SyncCustomerRouterAccess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 6;

    public array $backoff = [60, 180, 600, 1800, 3600];

    public function __construct(public int $customerId) {}

    public function handle(MikrotikController $router): void
    {
        $customer = CustomersInfo::with('pppUser')->find($this->customerId);
        $secret = $customer?->pppUser;

        if (! $secret || empty($secret->router_name) || empty($secret->username)) {
            return;
        }

        // The local secret status is only changed once the router has accepted the change.
        if ($customer->status === 'active') {
            $router->enablePPPSecret($customer->customer_unique_id, $secret->router_name, $secret->username);
            PPPSecrets::whereKey($secret->id)->update(['status' => 'active']);
        } elseif (in_array($customer->status, ['inactive', 'disable'], true)) {
            $router->disablePPPSecret($customer->customer_unique_id, $secret->router_name, $secret->username);
            PPPSecrets::whereKey($secret->id)->update(['status' => 'disable']);
        }
    }

    public function failed(?\Throwable $e): void
    {
        $customer = CustomersInfo::find($this->customerId);
        NotificationLogs::create([
            'title' => 'Router update gave up',
            'message' => ($customer->customer_unique_id ?? $this->customerId).' - payment is recorded but the router was not updated: '.$e?->getMessage(),
            'status' => 'Manual action needed',
            'type' => 'Mikrotik Command',
        ]);
    }

    /**
     * Try now; if the router cannot be reached, leave it to the queue.
     */
    public static function nowOrLater(CustomersInfo $customer): bool
    {
        try {
            (new self($customer->id))->handle(app(MikrotikController::class));

            return true;
        } catch (\Throwable $e) {
            Log::error("Router update for {$customer->customer_unique_id} failed, queued for retry: ".$e->getMessage());
            self::dispatch($customer->id)->delay(now()->addMinute());

            return false;
        }
    }
}
