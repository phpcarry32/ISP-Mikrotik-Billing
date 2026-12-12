<?php

namespace App\Support;

use App\Models\BillingInfo;
use Carbon\Carbon;

/**
 * Expiry-date arithmetic shared by online payments, staff collections and the disable job.
 *
 * Setting the month on a 29th-31st overflows into the following month (31 Jan -> 3 Mar),
 * so every step here clamps to the last day of the target month.
 */
class BillingCalendar
{
    public static function inCurrentMonth(mixed $date, ?string $tz = null): Carbon
    {
        $now = Carbon::now($tz);
        $day = $date ? Carbon::parse($date, $tz)->day : $now->day;

        return $now->copy()->startOfMonth()->day(min($day, $now->daysInMonth));
    }

    /**
     * Expiry date after a payment that leaves $due outstanding and $advance in credit.
     */
    public static function expiryAfterPayment(BillingInfo $billing, float $due, float $advance): string
    {
        $rent = (float) $billing->monthly_rent ?: 1.0;
        $graceMonths = (int) $billing->auto_disable_month;
        $base = self::inCurrentMonth($billing->auto_disable_date);

        if ($due > 0) {
            $unpaidMonths = (int) floor($due / $rent);

            return ($unpaidMonths < $graceMonths
                ? $base->subMonthsNoOverflow($unpaidMonths)
                : $base->subMonthsNoOverflow($graceMonths)->addMonthNoOverflow()
            )->toDateString();
        }

        // A zero-rent customer has no price per month to convert the advance with.
        $extraMonths = ($advance > 0 && (float) $billing->monthly_rent > 0) ? (int) floor($advance / $rent) : 0;

        return $base->addMonthsNoOverflow(1 + $extraMonths)->toDateString();
    }

    /**
     * Move an expiry date whose grace period has already ended forward to the next future one.
     */
    public static function rollPastToday(mixed $autoDisableDate, ?int $graceMonths): string
    {
        $start = Carbon::parse($autoDisableDate)->startOfDay();
        $graceMonths = (int) $graceMonths;

        for ($i = 0; $start->copy()->addMonthsNoOverflow($graceMonths + $i)->lte(today()); $i++);

        return $start->copy()->addMonthsNoOverflow($i)->toDateString();
    }
}
