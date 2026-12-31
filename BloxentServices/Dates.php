<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Move;

/** All services on the same day of the month. Every one only ever becomes longer, and the days in between are paid for. */
class Dates
{
    private const array DAYS = ['month' => 30, 'year' => 365];

    /** @return Collection<int, array{service:Service, why:?string}> */
    public static function of(User $user): Collection
    {
        return $user->services()->where('status', Service::STATUS_ACTIVE)->with(['product', 'plan'])->orderBy('expires_at')->get()
            ->filter(fn (Service $one): bool => $one->plan?->type === 'recurring' && $one->expires_at)
            ->map(fn (Service $one): array => ['service' => $one, 'why' => self::stops($one)])->values();
    }

    public static function stops(Service $service): ?string
    {
        return Set::stops($service) ?? (isset(self::DAYS[$service->plan->billing_unit]) ? null : 'too_short');
    }

    /** Days until this day of the month comes next after the end of the service. */
    public static function days(Service $service, int $day): int
    {
        $end = $service->expires_at->copy()->startOfDay();
        $to = $end->day <= $day ? $end->copy()->day($day) : $end->copy()->startOfMonth()->addMonth()->day($day);

        return (int) round($end->diffInDays($to));
    }

    public static function price(Service $service, int $days): float
    {
        return round((float) $service->price / (self::DAYS[$service->plan->billing_unit] * max(1, (int) $service->plan->billing_period)) * $days, 2);
    }

    /** @param array<int, int> $ids */
    public static function make(User $user, array $ids, int $day): ?Invoice
    {
        if (! Set::$is['dates']) {
            throw new Refused('off');
        }
        if ($day < 1 || $day > 28) {
            throw new Refused('dates_day');
        }

        return DB::transaction(function () use ($user, $ids, $day): ?Invoice {
            $all = Service::whereKey($ids)->where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($all as $one) {
                if ($why = self::stops($one)) {
                    throw new Refused($why);
                }
            }
            $all = $all->filter(fn (Service $one): bool => self::days($one, $day) > 0);
            if ($all->isEmpty()) {
                throw new Refused('dates_nothing');
            }
            if ($all->unique('currency_code')->count() > 1) {
                throw new Refused('dates_currency');
            }
            $moves = $all->map(fn (Service $one): Move => Move::create(['service_id' => $one->id, 'days' => $days = self::days($one, $day), 'price' => self::price($one, $days)]));
            if ($moves->sum(fn (Move $one): float => (float) $one->price) <= 0) {
                $moves->each(self::do(...));

                return null;
            }
            $invoice = Invoice::create(['user_id' => $user->id, 'status' => 'pending', 'due_at' => $all->min('expires_at'), 'currency_code' => $all->first()->currency_code]);
            foreach ($moves as $move) {
                $one = $all->firstWhere('id', $move->service_id);
                $invoice->items()->create([
                    'reference_id' => $move->id, 'reference_type' => Move::class, 'price' => $move->price, 'quantity' => $one->quantity,
                    'description' => $one->product->name.' #'.$one->id.' ('.$one->expires_at->format('M d, Y').' - '.$one->expires_at->copy()->addDays($move->days)->format('M d, Y').')',
                ]);
            }

            return $invoice->refresh();
        });
    }

    public static function paid(Invoice $invoice): void
    {
        foreach ($invoice->items()->where('reference_type', Move::class)->get() as $item) {
            DB::transaction(function () use ($item, $invoice): void {
                $move = Move::whereKey($item->reference_id)->lockForUpdate()->first();
                if ($move && $move->state === 'open') {
                    self::do($move) || self::credit($invoice, (float) $item->price * $item->quantity);
                }
            });
        }
    }

    private static function do(Move $move): bool
    {
        $service = Service::whereKey($move->service_id)->lockForUpdate()->first();
        $goes = $service && $service->status !== Service::STATUS_CANCELLED && $service->expires_at;
        $move->update(['state' => $goes ? 'done' : 'returned']);
        if ($goes) {
            $service->update(['expires_at' => $service->expires_at->copy()->addDays($move->days)]);
        }

        return (bool) $goes;
    }

    /** The service was cancelled before the bill was paid: the money stays theirs. */
    private static function credit(Invoice $invoice, float $amount): void
    {
        $credit = $invoice->user->credits()->where('currency_code', $invoice->currency_code)->lockForUpdate()->first();
        $credit ? $credit->update(['amount' => (float) $credit->amount + $amount]) : $invoice->user->credits()->create(['currency_code' => $invoice->currency_code, 'amount' => $amount]);
    }

    public static function gone(Invoice $invoice): void
    {
        Move::whereKey($invoice->items()->where('reference_type', Move::class)->pluck('reference_id'))->where('state', 'open')->update(['state' => 'gone']);
    }

    public static function open(User $user): ?Invoice
    {
        return Invoice::where(['user_id' => $user->id, 'status' => 'pending'])->whereHas('items', fn ($query) => $query->where('reference_type', Move::class))->first();
    }

    public static function back(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if ($invoice?->status !== 'pending' || ! $invoice->items()->where('reference_type', Move::class)->exists()) {
                return;
            }
            if ($invoice->transactions()->exists()) {
                throw new Refused('paid_partly');
            }
            $invoice->update(['status' => 'cancelled', 'cancellation_reason' => 'Taken back by the customer']);
        });
    }

    /** After the first of the services ended the days on the bill are no longer true. */
    public static function run(): int
    {
        $old = Invoice::where('status', 'pending')->where('due_at', '<', now()->startOfDay())->whereHas('items', fn ($query) => $query->where('reference_type', Move::class))->whereDoesntHave('transactions')->get();
        $old->each(self::back(...));

        return $old->count();
    }
}
