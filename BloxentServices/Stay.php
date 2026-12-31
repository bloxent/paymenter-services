<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\InvoiceItem;
use App\Models\Service;
use App\Models\ServiceCancellation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Leaving;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;

/** Why people go, and what may keep them. */
class Stay
{
    /** What can be offered to this service for this reason, or null. */
    public static function offer(Service $service, ?Reason $reason): ?string
    {
        return match ($reason?->offer) {
            'percent' => $reason->percent > 0 && $reason->percent <= 100 && $reason->bills > 0 && self::fits($service) ? 'percent' : null,
            'pause' => Pauses::stops($service) === null ? 'pause' : null,
            'ticket' => config('settings.tickets_disabled') ? null : 'ticket',
            default => null,
        };
    }

    /** Less only for people who pay already, and once a year for a person, so that going is no way to a lower price. */
    private static function fits(Service $service): bool
    {
        return in_array($service->status, [Service::STATUS_ACTIVE, Service::STATUS_SUSPENDED], true) && ! Pauses::of($service) && $service->plan?->type === 'recurring' && (float) $service->price > 0 && ! $service->subscription_id
            && $service->invoices()->where('invoices.status', 'paid')->exists() && ! self::of($service)
            && ! Leaving::where(['user_id' => $service->user_id, 'result' => 'stayed'])->where('created_at', '>', now()->subYear())->exists();
    }

    public static function accept(Service $service, Reason $reason, string $said = ''): void
    {
        DB::transaction(function () use ($service, $reason, $said): void {
            User::whereKey($service->user_id)->lockForUpdate()->first();
            if (self::offer($service->fresh(), $reason) !== 'percent') {
                throw new Refused('offer_gone');
            }
            self::note($service, $reason, 'stayed', $said, ['percent' => $reason->percent, 'bills_left' => $reason->bills]);
        });
    }

    public static function note(Service $service, ?Reason $reason, string $result, string $said = '', array $more = []): Leaving
    {
        return Leaving::create(['service_id' => $service->id, 'user_id' => $service->user_id, 'reason_id' => $reason?->id, 'said' => mb_substr($said, 0, 200) ?: null, 'result' => $result] + $more);
    }

    public static function of(Service $service): ?Leaving
    {
        return Leaving::where('service_id', $service->id)->where('bills_left', '>', 0)->first();
    }

    /** A new line for the service on a bill, by whomever: less, as promised. */
    public static function writing(InvoiceItem $item): void
    {
        if ($item->reference_type !== Service::class || (float) $item->price <= 0 || ! ($service = Service::find($item->reference_id)) || ! ($stay = self::of($service))) {
            return;
        }
        $item->price = round((float) $item->price * (1 - $stay->percent / 100), 2);
        $item->description .= " (-$stay->percent%)";
        $stay->decrement('bills_left');
    }

    public static function giveBack(InvoiceItem $item): void
    {
        $stay = Leaving::where(['service_id' => $item->reference_id, 'result' => 'stayed'])->latest('id')->first();
        if ($stay && str_ends_with((string) $item->description, " (-$stay->percent%)")) {
            $stay->increment('bills_left');
        }
    }

    public static function canReturn(Service $service): bool
    {
        return $service->status === Service::STATUS_ACTIVE && $service->expires_at?->isFuture() && $service->cancellation()->where('type', 'end_of_period')->exists();
    }

    /** They changed their mind before the service ended. */
    public static function return(Service $service): void
    {
        DB::transaction(function () use ($service): void {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if (! self::canReturn($service)) {
                throw new Refused('return_late');
            }
            ServiceCancellation::where('service_id', $service->id)->get()->each->delete();
            Leaving::where(['service_id' => $service->id, 'result' => 'left'])->update(['result' => 'came_back']);
        });
    }
}
