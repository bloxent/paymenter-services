<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Helpers\ExtensionHelper;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Models\Leaving;
use Paymenter\Extensions\Others\BloxentServices\Models\Seat;

/** A service goes to somebody else, with its server, its price and its paid days. */
class Owner
{
    /** Links to servers that take the new owner over, or that ask the shop each time. With others somebody has to do it there, so the team always looks first. */
    private const array SELF = ['BloxentBridge', 'BloxentMachines', 'Pterodactyl'];

    public static function stops(Service $service): ?string
    {
        return match (true) {
            Set::$is['owner'] === 'off' => 'off',
            default => Set::stops($service),
        };
    }

    public static function team(Service $service): bool
    {
        $with = $service->product?->server?->extension;

        return Set::$is['owner'] !== 'self' || ($with && ! in_array($with, self::SELF, true));
    }

    /** The link is shown once, and the owner gives it on. */
    public static function invite(Service $service): string
    {
        return DB::transaction(function () use ($service): string {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($why = self::stops($service)) {
                throw new Refused($why);
            }
            $token = Str::random(48);
            Ask::create(['kind' => 'owner', 'service_id' => $service->id, 'user_id' => $service->user_id, 'token' => hash('sha256', $token), 'dies_at' => now()->addDays(7)]);

            return route('bxservices.take', ['token' => $token]);
        });
    }

    public static function asked(string $token): ?Ask
    {
        $ask = Ask::where(['token' => hash('sha256', $token), 'kind' => 'owner', 'state' => 'open'])->where('dies_at', '>', now())->with(['service.product', 'service.plan', 'service.currency', 'user'])->first();

        return $ask?->service?->status === Service::STATUS_ACTIVE && $ask->service->user_id === $ask->user_id ? $ask : null;
    }

    /** The new owner agrees. True when it is theirs already, false when the team looks at it first. */
    public static function take(string $token, User $user): bool
    {
        [$ask, $now] = DB::transaction(function () use ($token, $user): array {
            $ask = self::asked($token) ?? throw new Refused('take_old');
            $service = Service::whereKey($ask->service_id)->lockForUpdate()->first();
            $ask = Ask::whereKey($ask->id)->lockForUpdate()->first();
            if ($ask->state !== 'open') {
                throw new Refused('take_old');
            }
            if ($service->user_id === $user->id) {
                throw new Refused('take_own');
            }
            self::check($service, $user, $ask);
            $ask->update(['to_id' => $user->id, 'token' => null]);
            if (self::team($service)) {
                $ask->update(['state' => 'waits', 'dies_at' => null]);

                return [$ask, false];
            }
            self::change($ask, $service, $user);

            return [$ask, true];
        });
        $now ? self::told($ask) : Asks::tell($ask, 'owner_waits', __('bxservices::t.owner_waits_about'));

        return $now;
    }

    public static function yes(Ask $ask, string $answer): void
    {
        $ask = DB::transaction(function () use ($ask, $answer): Ask {
            $service = Service::whereKey($ask->service_id)->lockForUpdate()->first();
            $ask = Ask::whereKey($ask->id)->lockForUpdate()->first();
            $to = $ask?->to_id ? User::find($ask->to_id) : null;
            if (! $service || ! $to || $ask->state !== 'waits' || $service->user_id !== $ask->user_id) {
                throw new Refused('ask_gone');
            }
            self::check($service, $to, $ask);
            $ask->answer = mb_substr(trim($answer), 0, 500) ?: null;
            self::change($ask, $service, $to);

            return $ask;
        });
        self::told($ask);
    }

    private static function check(Service $service, User $to, Ask $ask): void
    {
        // Their own wish is the one thing that may be open.
        if (($why = Set::stops($service, $ask->id)) || Set::$is['owner'] === 'off') {
            throw new Refused($why ?? 'off');
        }
        $most = (int) $service->product?->per_user_limit;
        if ($most > 0 && $to->services()->where('product_id', $service->product_id)->where('status', '!=', Service::STATUS_CANCELLED)->count() >= $most) {
            throw new Refused('take_enough');
        }
    }

    private static function change(Ask $ask, Service $service, User $to): void
    {
        // An order of their own: if the account of the first owner is ever deleted, the service stays.
        $order = Order::withoutEvents(fn () => Order::create(['user_id' => $to->id, 'currency_code' => $service->currency_code]));
        $from = $service->user_id;
        $service->forceFill(['user_id' => $to->id, 'order_id' => $order->id, 'billing_agreement_id' => null])->save();
        $service->setRelation('user', $to);
        // Friends of the first owner do not come along, and neither does a price that was promised to them.
        Seat::where('service_id', $service->id)->delete();
        Leaving::where('service_id', $service->id)->update(['bills_left' => 0]);
        $ask->fill(['state' => 'done'])->save();
        if ($service->product?->server?->extension === 'Pterodactyl') {
            self::panel($service, $to);
        }
        Event::dispatch('bxservices.owner', [$service, $from, $to->id]);
    }

    /** The link to Pterodactyl that Paymenter brings along knows no other owner. Ours, Bridge, does it by itself. If the panel says no, nothing changes here either. */
    private static function panel(Service $service, User $to): void
    {
        try {
            $link = ExtensionHelper::getExtension('server', 'Pterodactyl', $service->product->server->settings);
            $server = $link->request("/api/application/servers/external/$service->id")['attributes'] ?? throw new Exception('The server was not found.');
            $user = (fn (User $one) => $this->getOrCreateUser($one))->call($link, $to);
            $link->request("/api/application/servers/{$server['id']}/details", 'patch', ['name' => $server['name'], 'user' => (int) $user, 'external_id' => (string) $service->id, 'description' => (string) ($server['description'] ?? '')]);
        } catch (Exception $e) {
            report($e);
            throw new Refused('owner_panel');
        }
    }

    private static function told(Ask $ask): void
    {
        $ask->load('service', 'user');
        Asks::tell($ask, 'yes_owner', (string) $ask->answer);
        Asks::tell($ask, 'owner_yours', __('bxservices::t.owner_yours_about'), $ask->to_id);
    }
}
