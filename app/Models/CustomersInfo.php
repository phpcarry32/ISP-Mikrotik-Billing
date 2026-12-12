<?php

namespace App\Models;

use App\Http\Controllers\MikrotikController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CustomersInfo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_unique_id',
        'customer_name',
        'contact_person',
        'parents_name',
        'spouse_name',
        'address',
        'email',
        'mobile',
        'alternative_mobile',
        'identification_no',
        'profession',
        'photo_url',
        'disable_count',
        'ppp_user_id',
        'connection_date',
        'package_id',
        'status',
        'reseller_id',
        // 'auto_disabled',
        // 'expired_date',
        // 'auto_disabled_month',
        // 'extra_date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($customer) {
            if ($customer->pppUser()->exists()) {
                throw new \Exception('Cannot delete customer because they are associated with an active PPPoE user. Please remove the PPPoE user first.');
            }
        });
    }

    /**
     * Staff may see every customer; a reseller only their own.
     */
    public function scopeVisibleTo($query, ?User $user)
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('Reseller') || $user->reseller) {
            return $query->where($query->qualifyColumn('reseller_id'), $user->reseller?->id ?? 0);
        }

        return $query;
    }

    /**
     * Run $create in a transaction with the next free customer ID.
     *
     * The unique index decides when two registrations arrive together; the loser takes the next number.
     */
    public static function createWithNextId(callable $create): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $create(self::nextUniqueId($attempt > 1)));
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5 || ! str_contains($e->getMessage(), 'customer_unique_id')) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Deleted customers keep their ID, so they count too. A retry needs a locking read: inside
     * an outer transaction a plain read would not show the row that won the race.
     */
    private static function nextUniqueId(bool $retry): string
    {
        $query = fn () => self::withTrashed()->when($retry, fn ($q) => $q->lockForUpdate());

        $prefix = siteUrlSettings('customer_id_prefix') ?: 'FCNET';
        $last = (string) $query()->orderByDesc('id')->value('customer_unique_id');
        $digits = str_starts_with($last, $prefix) ? substr($last, strlen($prefix)) : $last;
        $number = preg_match('/(\d+)$/', $digits, $m) ? (int) $m[1] + 1 : 100;

        while ($query()->where('customer_unique_id', $prefix.$number)->exists()) {
            $number++;
        }

        return $prefix.$number;
    }

    /**
     * Create this customer's secret or queue on the router. Throws when the router refuses.
     */
    public function createOnRouter(bool $disabled): void
    {
        $secret = $this->pppUser;
        if (! $secret || empty($secret->router_name)) {
            return;
        }

        $router = app(MikrotikController::class);
        $q = fn ($value) => $router->mtQuote((string) $value);

        if ($secret->service === 'static') {
            $command = '/queue simple add name='.$q($secret->username).' target='.$q($secret->ppp_remote_ip)
                .' max-limit='.$q($secret->bandwidth).' comment='.$q($secret->comment);
        } else {
            $command = '/ppp secret add name='.$q($secret->username).' password='.$q($secret->password)
                .' service=pppoe profile='.$q($secret->profile).' comment='.$q($secret->comment)
                .(empty($secret->ppp_remote_ip) ? '' : ' remote-address='.$q($secret->ppp_remote_ip))
                .' caller-id='.$q($secret->caller_id);
        }

        $router->singleWrite($secret->router_name, $command.($disabled ? ' disabled=yes' : ''));
    }

    /** Staff uploads are stored in public/, portal uploads on the storage disk. */
    public function photoUrl(): string
    {
        return asset(is_file(public_path($this->photo_url)) ? $this->photo_url : 'storage/'.$this->photo_url);
    }

    /**
     * Switch this customer's service on or off on the router. Throws when the router refuses,
     * so call it inside the transaction that records the new status.
     */
    public function setRouterAccess(bool $enabled): void
    {
        $secret = $this->pppUser;
        if (! $secret || empty($secret->router_name)) {
            return;
        }

        $router = app(MikrotikController::class);
        if ($secret->service === 'static') {
            $router->toggleSimpleQueue($secret->router_name, $secret->username, $enabled);
        } elseif ($enabled) {
            $router->enablePPPSecret($this->customer_unique_id, $secret->router_name, $secret->username);
        } else {
            $router->disablePPPSecret($this->customer_unique_id, $secret->router_name, $secret->username);
        }
    }

    /**
     * Remove this customer's secret or queue from the router. Throws when the router refuses.
     */
    public function removeFromRouter(): void
    {
        $secret = $this->pppUser;
        if (! $secret || empty($secret->router_name)) {
            return;
        }

        $router = app(MikrotikController::class);
        if ($secret->service === 'static') {
            $router->removeSimpleQueue($secret->router_name, $secret->username);
        } else {
            $router->removePPPSecret($this->customer_unique_id, $secret->router_name, $secret->username);
        }
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeUnderDisableLimit($query, $limit)
    {
        return $query->where('disable_count', '<', $limit);
    }

    public function scopeHasPPPUser($query)
    {
        return $query->whereNotNull('ppp_user_id');
    }

    public function pppUser()
    {
        return $this->belongsTo(PPPSecrets::class, 'ppp_user_id', 'id');
    }

    public function package()
    {
        return $this->belongsTo(PackageList::class, 'package_id', 'id');
    }

    public function customerAddress()
    {
        return $this->hasMany(CustomersAddress::class, 'customer_address_unique_id', 'customer_unique_id');
    }

    public function paymentSummary()
    {
        return $this->hasMany(PaymentSummary::class, 'customer_payment_unique_id', 'customer_unique_id');
    }

    public function oltOnus()
    {
        return $this->hasMany(OltOnu::class, 'customer_unique_id', 'customer_unique_id');
    }

    public function primaryOnu()
    {
        return $this->hasOne(OltOnu::class, 'customer_unique_id', 'customer_unique_id')->latestOfMany();
    }

    public function inventoryAssignments()
    {
        return $this->hasMany(CustomerEquipment::class, 'customer_id');
    }

    public function activeEquipments()
    {
        return $this->hasMany(CustomerEquipment::class, 'customer_id')->where('status', 'active');
    }

    public function collectionSummary()
    {
        return $this->hasMany(CollectionSummary::class, 'customer_collection_unique_id', 'customer_unique_id');
    }

    public function billing()
    {
        return $this->belongsTo(BillingInfo::class, 'customer_unique_id', 'customer_bill_unique_id');
    }

    public function official()
    {
        return $this->belongsTo(OfficialInfo::class, 'customer_unique_id', 'customer_office_unique_id');
    }

    public function officialInfo()
    {
        return $this->official();
    }


    public function scopeSearch($query, $search)
    {
        // Grouped, so an earlier condition such as the reseller scope applies to every alternative.
        return $query->where(function ($query) use ($search) {
            $query->where('customer_unique_id', 'like', '%'.$search.'%')
                ->orWhere('customer_name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('mobile', 'like', '%'.$search.'%')
                ->orWhereHas('pppUser', function ($q) use ($search) {
                    $q->where('username', 'like', '%'.$search.'%');
                });
        });
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }
}
