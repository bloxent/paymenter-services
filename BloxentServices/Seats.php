<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Helpers\ExtensionHelper;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentServices\Models\Seat;

/** Friends in one service. They never see the account of the owner, and never what a service of somebody else costs in total. */
class Seats
{
    /** see: name, state and days. use: the buttons and details of the server. pay: its open bills. */
    public const array RIGHTS = ['use', 'pay'];

    public static function stops(Service $service): ?string
    {
        return match (true) {
            Set::$is['seats'] < 1 || ! Set::covers($service) => 'off',
            $service->status === Service::STATUS_CANCELLED => 'not_active',
            Seat::where('service_id', $service->id)->where(fn ($query) => $query->whereNotNull('user_id')->orWhere('dies_at', '>', now()))->count() >= Set::$is['seats'] => 'seats_full',
            default => null,
        };
    }

    /** The link is shown once and given on by the owner. Nobody comes in because of an e-mail address. */
    public static function invite(Service $service, string $name, array $rights): string
    {
        return DB::transaction(function () use ($service, $name, $rights): string {
            Service::whereKey($service->id)->lockForUpdate()->first();
            Seat::where('service_id', $service->id)->whereNull('user_id')->where('dies_at', '<=', now())->delete();
            if ($why = self::stops($service)) {
                throw new Refused($why);
            }
            $token = Str::random(48);
            Seat::create(['service_id' => $service->id, 'name' => $name, 'rights' => self::clean($rights), 'token' => hash('sha256', $token), 'dies_at' => now()->addDays(7)]);

            return route('bxservices.join', ['token' => $token]);
        });
    }

    public static function clean(array $rights): array
    {
        return array_values(array_intersect(self::RIGHTS, $rights));
    }

    public static function invited(string $token): ?Seat
    {
        $seat = Seat::where('token', hash('sha256', $token))->whereNull('user_id')->where('dies_at', '>', now())->with('service.user')->first();

        return $seat?->service && $seat->service->status !== Service::STATUS_CANCELLED ? $seat : null;
    }

    public static function join(string $token, User $user): Seat
    {
        return DB::transaction(function () use ($token, $user): Seat {
            $seat = Seat::where('token', hash('sha256', $token))->lockForUpdate()->first();
            if (! $seat || ! self::invited($token)) {
                throw new Refused('seat_old');
            }
            if ($seat->service->user_id === $user->id) {
                throw new Refused('seat_own');
            }
            if ($had = Seat::where(['service_id' => $seat->service_id, 'user_id' => $user->id])->first()) {
                $had->update(['rights' => self::clean([...$had->rights, ...$seat->rights])]);
                $seat->delete();

                return $had;
            }
            $seat->update(['user_id' => $user->id, 'token' => null, 'dies_at' => null]);

            return $seat;
        });
    }

    /** @return Collection<int, Seat> */
    public static function of(User $user): Collection
    {
        return Seat::where('user_id', $user->id)->whereHas('service', fn ($query) => $query->where('status', '!=', Service::STATUS_CANCELLED))->with(['service.product.category', 'service.user'])->get();
    }

    public static function may(Seat $seat, string $what): bool
    {
        return in_array($what, $seat->rights, true) && Set::covers($seat->service);
    }

    /** Open bills with nothing else on them. On a bill with other services a friend would see what else the owner has. */
    public static function bills(Seat $seat): Collection
    {
        return self::may($seat, 'pay') ? $seat->service->invoices()->where('invoices.status', 'pending')->distinct()->get()->filter(fn (Invoice $one): bool => $one->items->every(fn ($item): bool => $item->reference_type === Service::class && (int) $item->reference_id === $seat->service_id))->values() : collect();
    }

    /** A friend pays with their own credit. */
    public static function pay(Seat $seat, int $bill): void
    {
        if (! config('settings.credits_enabled')) {
            throw new Refused('off');
        }
        DB::transaction(function () use ($seat, $bill): void {
            $invoice = self::bills($seat->fresh())->firstWhere('id', $bill);
            $invoice = $invoice ? Invoice::whereKey($invoice->id)->lockForUpdate()->first() : null;
            if (! $invoice || $invoice->status !== 'pending') {
                throw new Refused('bill_gone');
            }
            $credit = $seat->user->credits()->where('currency_code', $invoice->currency_code)->lockForUpdate()->first();
            $costs = (float) $invoice->remaining;
            if ($costs <= 0 || ! $credit || (float) $credit->amount < $costs) {
                throw new Refused('credit_short');
            }
            $credit->update(['amount' => round((float) $credit->amount - $costs, 2)]);
            ExtensionHelper::addPayment($invoice->id, null, amount: $costs, isCreditTransaction: true);
        });
    }
}
