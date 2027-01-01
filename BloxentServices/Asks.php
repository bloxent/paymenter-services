<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Helpers\NotificationHelper;
use App\Models\Service;
use App\Models\ServiceCancellation;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Models\Leaving;
use Throwable;

/** What waits for the team: cancelling, and another owner. */
class Asks
{
    public static function needed(string $type): bool
    {
        return Set::$is['approve'] === 'all' || (Set::$is['approve'] === 'immediate' && $type === 'immediate');
    }

    public static function cancel(Service $service, string $type, string $reason): Ask
    {
        return DB::transaction(function () use ($service, $type, $reason): Ask {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if (! $service->cancellable || Ask::of($service, 'cancel')) {
                throw new Refused('ask_open');
            }
            // It never waits longer than the service itself: nobody gets another bill because the team was slow.
            $day = now()->addDays(Set::$is['approve_days']);
            if ($service->expires_at?->lt($day)) {
                $day = $service->expires_at->copy();
            }

            return Ask::create(['kind' => 'cancel', 'service_id' => $service->id, 'user_id' => $service->user_id, 'state' => 'waits', 'dies_at' => $day, 'what' => ['type' => $service->expires_at ? $type : 'immediate', 'reason' => mb_substr($reason, 0, 255)]]);
        });
    }

    /** The team says yes, or said nothing in time. */
    public static function yes(Ask $ask, string $answer = ''): void
    {
        $ask->kind === 'owner' ? Owner::yes($ask, $answer) : self::end($ask, function (Ask $ask, Service $service): void {
            if ($service->cancellable) {
                ServiceCancellation::create(['service_id' => $service->id, 'type' => $ask->what['type'], 'reason' => $ask->what['reason']]);
                // A bill that was written while the team was thinking is not the fault of the customer.
                foreach ($service->invoices()->where('invoices.status', 'pending')->where('invoices.created_at', '>=', $ask->created_at)->with('items')->distinct()->get() as $invoice) {
                    if (! $invoice->transactions()->exists() && $invoice->items->every(fn ($item): bool => $item->reference_type === Service::class && (int) $item->reference_id === $service->id)) {
                        $invoice->update(['status' => 'cancelled', 'cancellation_reason' => 'The service was cancelled before']);
                    }
                }
            }
        }, $answer);
    }

    public static function no(Ask $ask, string $answer): void
    {
        $ask = DB::transaction(function () use ($ask, $answer): ?Ask {
            $ask = Ask::whereKey($ask->id)->lockForUpdate()->first();
            if ($ask?->state !== 'waits') {
                throw new Refused('ask_gone');
            }
            $ask->update(['state' => 'no', 'answer' => mb_substr(trim($answer), 0, 500), 'token' => null]);
            self::stayed($ask);

            return $ask;
        });
        self::tell($ask, "no_$ask->kind", (string) $ask->answer);
    }

    /** The customer thinks again. */
    public static function back(Service $service, string $kind): void
    {
        DB::transaction(function () use ($service, $kind): void {
            $ask = ($one = Ask::of($service, $kind)) ? Ask::whereKey($one->id)->lockForUpdate()->first() : null;
            if (! $ask || ! in_array($ask->state, Ask::ALIVE, true)) {
                throw new Refused('ask_gone');
            }
            $ask->update(['state' => 'back', 'token' => null]);
            self::stayed($ask);
        });
    }

    private static function end(Ask $ask, callable $do, string $answer): void
    {
        $ask = DB::transaction(function () use ($ask, $do, $answer): Ask {
            $service = Service::whereKey($ask->service_id)->lockForUpdate()->first();
            $ask = Ask::whereKey($ask->id)->lockForUpdate()->first();
            if (! $service || $ask?->state !== 'waits') {
                throw new Refused('ask_gone');
            }
            $do($ask, $service);
            $ask->update(['state' => 'done', 'answer' => mb_substr(trim($answer), 0, 500) ?: null]);

            return $ask;
        });
        self::tell($ask, "yes_$ask->kind", (string) $ask->answer);
    }

    private static function stayed(Ask $ask): void
    {
        if ($ask->kind === 'cancel') {
            Leaving::where(['service_id' => $ask->service_id, 'result' => 'left'])->update(['result' => 'came_back']);
        }
    }

    public static function run(): int
    {
        $done = 0;
        foreach (Ask::where(['kind' => 'cancel', 'state' => 'waits'])->where('dies_at', '<=', now())->get() as $ask) {
            try {
                self::yes($ask);
                $done++;
            } catch (Throwable $e) {
                $e instanceof Refused || report($e);
            }
        }
        Ask::where(['kind' => 'owner', 'state' => 'open'])->where('dies_at', '<=', now())->update(['state' => 'back', 'token' => null]);

        return $done;
    }

    public static function tell(Ask $ask, string $title, string $text = '', ?int $to = null): void
    {
        $user = $to ? \App\Models\User::find($to) : $ask->user;
        if (! $user || ! $ask->service) {
            return;
        }
        $mine = $ask->service->user_id === $user->id;
        NotificationHelper::sendNotification('bxservices_answer', ['title' => __("bxservices::t.$title"), 'text' => $text, 'service' => $ask->service->label, 'url' => $mine ? route('services.show', $ask->service) : route('services')], $user);
    }
}
