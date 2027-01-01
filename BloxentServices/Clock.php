<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\Service;
use Illuminate\Support\Carbon;

/** What happens next with a service, and when. */
class Clock
{
    /** @return array{0: string, 1: Carbon, 2: string}|null what, when, and how it looks */
    public static function of(Service $service): ?array
    {
        if (! Set::$is['clock']) {
            return null;
        }
        if ($pause = Pauses::of($service)) {
            return $pause->is_locked ? null : ['clock_pause', $pause->until, 'is-wait'];
        }
        if (! $service->expires_at || $service->plan?->type !== 'recurring') {
            return null;
        }
        if ($service->status === Service::STATUS_SUSPENDED) {
            $gone = $service->expires_at->copy()->startOfDay()->addDays((int) config('settings.cronjob_order_terminate', 14));

            return $gone->isFuture() ? ['clock_gone', $gone, 'is-bad'] : null;
        }
        if ($service->status !== Service::STATUS_ACTIVE) {
            return null;
        }
        $day = $service->expires_at->copy()->startOfDay();
        if ($service->cancellation()->exists()) {
            return $day->isFuture() ? ['clock_ends', $day, 'is-wait'] : null;
        }
        if ($day->isFuture()) {
            return ['clock_paid', $day, $day->lt(now()->addDays(3)) ? 'is-wait' : 'is-good'];
        }
        $off = $day->copy()->addDays((int) config('settings.cronjob_order_suspend', 2));
        $off = $service->suspend_hold_until?->gt($off) ? $service->suspend_hold_until->copy() : $off;

        return $off->isFuture() ? ['clock_off', $off, 'is-bad'] : null;
    }
}
