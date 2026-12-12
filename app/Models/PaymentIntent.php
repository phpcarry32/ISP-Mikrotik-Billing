<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A payment we asked a gateway to collect. Callbacks are matched against this record.
 */
class PaymentIntent extends Model
{
    protected $fillable = [
        'reference', 'gateway_reference', 'customer_id', 'gateway', 'source',
        'amount', 'status', 'transaction_id', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(CustomersInfo::class, 'customer_id');
    }

    public static function start(CustomersInfo $customer, float $amount, string $gateway, string $source = 'portal', ?string $reference = null): self
    {
        return self::create([
            // Alphanumeric and at most 20 characters, the tightest order-id format among the gateways (Nagad).
            'reference' => $reference ?? 'PB'.strtoupper(Str::random(16)),
            'customer_id' => $customer->id,
            'gateway' => $gateway,
            'source' => $source,
            'amount' => round($amount, 2),
            'status' => 'pending',
        ]);
    }

    /**
     * @param  array<int, mixed>  $references
     */
    public static function findByReference(string $gateway, array $references): ?self
    {
        $references = array_values(array_unique(array_filter($references, fn ($r) => is_string($r) && $r !== '')));

        if ($references === []) {
            return null;
        }

        return self::where('gateway', $gateway)
            ->where(fn ($q) => $q->whereIn('reference', $references)->orWhereIn('gateway_reference', $references))
            ->first();
    }

    public function markPaid(string $transactionId): void
    {
        $this->update(['status' => 'paid', 'transaction_id' => $transactionId, 'paid_at' => now()]);
    }
}
