<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CollectionSummary extends Model
{
    use LogsActivity;

    protected static $recordEvents = ['deleted', 'updated'];

    protected $fillable = [
        'customer_collection_unique_id',
        'collection_date',
        'collection_amount',
        'collected_by',
        'payment_type',
        'payment_method',
        'transaction_id',
        'payment_status',
        'bill_month',
        'invoice_no',
    ];

    protected static function booted(): void
    {
        // invoice_no is NOT NULL and unique, so every way of recording a payment needs one.
        static::creating(function (self $collection) {
            $collection->invoice_no ??= self::nextInvoiceNumber();
        });
    }

    /**
     * The row lock makes simultaneous payments queue for a number instead of both taking the same one.
     */
    public static function nextInvoiceNumber(): int
    {
        return DB::transaction(function () {
            $last = (int) DB::table('invoice_sequences')->where('name', 'collection')->lockForUpdate()->value('value');
            // Imported payments can carry their own, higher, invoice numbers.
            $next = max($last, (int) self::max('invoice_no')) + 1;
            DB::table('invoice_sequences')->where('name', 'collection')->update(['value' => $next]);

            return $next;
        });
    }

    public function customer()
    {
        return $this->belongsTo(CustomersInfo::class, 'customer_collection_unique_id', 'customer_unique_id');
    }

    public function pppUser()
    {
        return $this->customer()->pppUser();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['customer_collection_unique_id', 'collection_date', 'collection_amount', 'collected_by', 'payment_type', 'payment_method', 'transaction_id', 'payment_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Override the log name dynamically.
     */
    public function getLogNameToUse(string $eventName = ''): string
    {
        return "{$this->customer_collection_unique_id} - {$this->collection_date}";
    }
}
