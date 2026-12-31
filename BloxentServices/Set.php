<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\Service;
use App\Models\ServiceUpgrade;
use Paymenter\Extensions\Others\BloxentServices\Models\Move;

/** What the shop allows, and what every part here asks first. */
class Set
{
    /** @var array{days:int, pauses:int, ahead:int, steps:array<int, float>, dates:bool, seats:int, leaving:bool, without:array<int, int>} */
    public static array $is = ['days' => 30, 'pauses' => 2, 'ahead' => 12, 'steps' => [], 'dates' => true, 'seats' => 5, 'leaving' => true, 'without' => []];

    /** "6=5, 12=10": from 6 months on 5 percent less, from 12 on 10. Null when it is written wrong. */
    public static function steps(?string $text): ?array
    {
        $steps = [];
        foreach (array_filter(array_map(trim(...), explode(',', (string) $text)), fn (string $one): bool => $one !== '') as $one) {
            if (! preg_match('/^(\d{1,2})\s*=\s*(\d{1,2}(?:\.\d{1,2})?)\s*%?$/', $one, $is) || (int) $is[1] < 1 || (float) $is[2] <= 0) {
                return null;
            }
            $steps[(int) $is[1]] = (float) $is[2];
        }
        ksort($steps);

        return $steps;
    }

    public static function covers(Service $service): bool
    {
        return ! in_array((int) $service->product_id, self::$is['without'], true);
    }

    /** A service that is paid for and ends one day, with nothing open around it. Otherwise the name of what is in the way. */
    public static function stops(Service $service): ?string
    {
        return match (true) {
            ! self::covers($service) => 'off',
            $service->status !== Service::STATUS_ACTIVE => 'not_active',
            $service->plan?->type !== 'recurring' || ! $service->expires_at || ! $service->expires_at->isFuture() => 'no_days',
            // The payment service takes the money by itself, on its own day.
            (bool) $service->subscription_id => 'subscription',
            $service->cancellation()->exists() => 'leaving',
            self::open($service) => 'bill_open',
            default => null,
        };
    }

    public static function open(Service $service): bool
    {
        return $service->invoices()->where('invoices.status', 'pending')->exists()
            || Move::where(['service_id' => $service->id, 'state' => 'open'])->exists()
            || $service->upgrade()->where('status', ServiceUpgrade::STATUS_PENDING)->exists();
    }
}
