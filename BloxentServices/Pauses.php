<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Jobs\Server\SuspendJob;
use App\Jobs\Server\UnsuspendJob;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Pause;
use Throwable;

/** The server rests and the days that are paid for wait. */
class Pauses
{
    /** While we write ourselves, nobody has to notice. */
    private static bool $busy = false;

    public static function of(Service $service): ?Pause
    {
        return Pause::where('service_id', $service->id)->whereNull('ended_at')->latest('id')->first();
    }

    public static function left(Service $service): int
    {
        return max(0, Set::$is['pauses'] - Pause::where('service_id', $service->id)->where('created_at', '>', now()->subYear())->count());
    }

    public static function stops(Service $service): ?string
    {
        return match (true) {
            Set::$is['days'] < 1 || Set::$is['pauses'] < 1 => 'off',
            default => Set::stops($service) ?? (self::left($service) < 1 ? 'pause_enough' : null),
        };
    }

    /** Paid days that so many days of rest use up. */
    public static function uses(int $days, ?int $share = null): int
    {
        return (int) floor($days * ($share ?? Set::$is['share']) / 100);
    }

    private static function ahead(Service $service): int
    {
        return (int) round(now()->startOfDay()->diffInDays($service->expires_at->copy()->startOfDay()));
    }

    /** Whether it can rest for so long now. */
    public static function check(Service $service, int $days): void
    {
        if ($days < 1 || $days > Set::$is['days']) {
            throw new Refused('pause_days');
        }
        if ($why = self::stops($service)) {
            throw new Refused($why);
        }
        if (($uses = self::uses($days)) > 0 && self::ahead($service) <= $uses) {
            throw new Refused('pause_short');
        }
    }

    /** The paid days that are still there when it goes on today. Never more used than was said at the start. */
    public static function rest(Pause $pause): int
    {
        $until = $pause->until->isPast() ? $pause->until : now();

        return max(0, $pause->days_left - self::uses((int) floor($pause->created_at->diffInDays($until)), $pause->share));
    }

    public static function start(Service $service, int $days): Pause
    {
        return self::write(function () use ($service, $days): Pause {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            self::check($service, $days);
            $left = self::ahead($service);
            $until = now()->addDays($days);
            $held = $until->copy()->startOfDay()->addDays($left);
            $pause = Pause::create(['service_id' => $service->id, 'days_left' => $left, 'share' => Set::$is['share'], 'until' => $until, 'held_to' => $held]);
            // The day lies far enough away that Paymenter neither writes a bill nor deletes the server in the meantime.
            $service->update(['status' => Service::STATUS_SUSPENDED, 'expires_at' => $held]);
            self::server($service, false);

            return $pause;
        });
    }

    /** Back to work. The service ends as many days from today as were left. */
    public static function end(Pause $pause): void
    {
        self::write(function () use ($pause): void {
            $service = Service::whereKey($pause->service_id)->lockForUpdate()->first();
            $pause = Pause::whereKey($pause->id)->lockForUpdate()->first();
            if (! $pause || $pause->ended_at) {
                return;
            }
            $pause->update(['ended_at' => now()]);
            if ($service?->status === Service::STATUS_SUSPENDED) {
                $service->update(['status' => Service::STATUS_ACTIVE, 'expires_at' => now()->startOfDay()->addDays(self::rest($pause))]);
                self::server($service, true);
            }
        });
    }

    /** Somebody else changed a service that rests: a bill was paid, or the team did it by hand. No paid day is lost then. */
    public static function changed(Service $service): void
    {
        if (self::$busy || ! $service->wasChanged('status') || $service->status === Service::STATUS_SUSPENDED || ! ($pause = self::of($service))) {
            return;
        }
        self::write(function () use ($service, $pause): void {
            $pause->update(['ended_at' => now()]);
            if ($service->status !== Service::STATUS_ACTIVE || ! $service->expires_at) {
                return;
            }
            $today = now()->startOfDay();
            $renewed = $service->plan?->type === 'recurring' ? $today->copy()->{'add'.ucfirst($service->plan->billing_unit).'s'}($service->plan->billing_period) : null;
            if ($service->expires_at->isSameDay($pause->held_to)) {
                $service->update(['expires_at' => $today->copy()->addDays(self::rest($pause))]);
            } elseif ($renewed && $service->expires_at->isSameDay($renewed)) {
                $service->update(['expires_at' => $renewed->addDays(self::rest($pause))]);
            }
        });
    }

    public static function run(): int
    {
        $done = 0;
        foreach (Pause::whereNull('ended_at')->where('is_locked', false)->where('until', '<=', now())->get() as $pause) {
            try {
                self::end($pause);
                $done++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $done;
    }

    /** The day a service would end if it went on now. */
    public static function wouldEnd(Pause $pause): Carbon
    {
        return now()->startOfDay()->addDays(self::rest($pause));
    }

    private static function server(Service $service, bool $on): void
    {
        if ($service->product?->server) {
            DB::afterCommit(fn () => $on ? UnsuspendJob::dispatch($service) : SuspendJob::dispatch($service, false));
        }
    }

    private static function write(callable $do): mixed
    {
        $before = self::$busy;
        self::$busy = true;
        try {
            return DB::transaction($do);
        } finally {
            self::$busy = $before;
        }
    }
}
