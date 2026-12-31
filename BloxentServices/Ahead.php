<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Early;

/** Paying before it is time, for one period or several at once. */
class Ahead
{
    private const array MONTHS = ['day' => 1 / 30, 'week' => 7 / 30, 'month' => 1, 'year' => 12];

    public static function stops(Service $service): ?string
    {
        return match (true) {
            Set::$is['ahead'] < 1 => 'off',
            default => Set::stops($service) ?? ((float) $service->price <= 0 ? 'costs_nothing' : (self::most($service) < 1 ? 'ahead_enough' : null)),
        };
    }

    /** How many periods can be paid now. */
    public static function most(Service $service): int
    {
        $each = self::months($service);
        if ($each <= 0) {
            return 0;
        }
        $paid = max(0, now()->startOfDay()->diffInDays($service->expires_at) / 30.44);
        $most = min(24, (int) floor((Set::$is['ahead'] - $paid) / $each + 1 + 0.05));
        // A code for the first bills counts bills. With several periods in one of them it would count wrong, so one at a time.
        if ($service->coupon && $service->coupon->recurring > 1 && $service->invoices()->where('invoices.status', 'paid')->count() < $service->coupon->recurring) {
            $most = min(1, $most);
        }

        return max(0, $most);
    }

    private static function months(Service $service): float
    {
        return (self::MONTHS[$service->plan?->billing_unit] ?? 0) * (int) $service->plan?->billing_period;
    }

    /** Percent less for this many periods at once. */
    public static function less(Service $service, int $periods): float
    {
        $months = self::months($service) * $periods + 0.05;

        return $periods < 2 ? 0.0 : (float) (collect(Set::$is['steps'])->filter(fn (float $percent, int $from): bool => $from <= $months)->last() ?? 0);
    }

    /** @return array{periods:int, percent:float, lines:array<int, array{from:\Illuminate\Support\Carbon, to:\Illuminate\Support\Carbon, price:float}>, before:float, total:float, to:\Illuminate\Support\Carbon} */
    public static function offer(Service $service, int $periods): array
    {
        $price = (float) $service->price;
        // Paymenter does the same when it writes the bill after the last one with a code.
        if ($service->coupon && $service->coupon->recurring > 1 && $service->invoices()->where('invoices.status', 'paid')->count() == $service->coupon->recurring) {
            $price = (float) $service->calculatePrice();
        }
        $percent = self::less($service, $periods);
        $stay = Stay::of($service);
        $lines = [];
        $from = $service->expires_at->copy();
        for ($at = 0; $at < $periods; $at++) {
            // One after the other, as it happens when the bill is paid, so that the days on it are right.
            $to = $from->copy()->{'add'.ucfirst($service->plan->billing_unit).'s'}($service->plan->billing_period);
            $one = round($price * (1 - $percent / 100), 2);
            $lines[] = ['from' => $from, 'to' => $to, 'price' => $one, 'final' => $stay && $at < $stay->bills_left ? round($one * (1 - $stay->percent / 100), 2) : $one];
            $from = $to;
        }

        return ['periods' => $periods, 'percent' => $percent, 'each' => $price, 'lines' => $lines, 'before' => round($price * $periods * $service->quantity, 2), 'total' => round(array_sum(array_column($lines, 'final')) * $service->quantity, 2), 'to' => $from];
    }

    public static function make(Service $service, int $periods): Invoice
    {
        return DB::transaction(function () use ($service, $periods): Invoice {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($why = self::stops($service)) {
                throw new Refused($why);
            }
            if ($periods < 1 || $periods > self::most($service)) {
                throw new Refused('ahead_periods');
            }
            $offer = self::offer($service, $periods);
            if ($offer['each'] !== (float) $service->price) {
                $service->update(['price' => $offer['each']]);
            }
            $invoice = Invoice::create(['user_id' => $service->user_id, 'status' => 'pending', 'due_at' => $service->expires_at, 'currency_code' => $service->currency_code]);
            foreach ($offer['lines'] as $line) {
                $invoice->items()->create([
                    'reference_id' => $service->id, 'reference_type' => Service::class, 'price' => $line['price'], 'quantity' => $service->quantity,
                    'description' => $service->product->name.' ('.$line['from']->format('M d, Y').' - '.$line['to']->format('M d, Y').')',
                ]);
            }
            Early::create(['invoice_id' => $invoice->id, 'service_id' => $service->id]);

            return $invoice->refresh();
        });
    }

    /** The bill that was asked for here and is still open. */
    public static function open(Service $service): ?Invoice
    {
        return Invoice::whereKey(Early::where('service_id', $service->id)->pluck('invoice_id'))->where('status', 'pending')->first();
    }

    public static function back(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if ($invoice?->status !== 'pending' || ! Early::whereKey($invoice->id)->exists()) {
                return;
            }
            if ($invoice->transactions()->exists()) {
                throw new Refused('paid_partly');
            }
            // What was promised for staying is not used up by a bill nobody paid.
            foreach ($invoice->items()->where('reference_type', Service::class)->get() as $item) {
                Stay::giveBack($item);
            }
            $invoice->update(['status' => 'cancelled', 'cancellation_reason' => 'Taken back by the customer']);
        });
    }

    /** Nobody paid the big bill, and the normal one is due: it makes way, and Paymenter writes its own the same night. */
    public static function run(): int
    {
        $done = 0;
        foreach (Early::where('created_at', '<', now()->subDay())->with('service')->get() as $early) {
            $invoice = Invoice::find($early->invoice_id);
            if ($invoice?->status !== 'pending' || $invoice->items()->count() < 2 || $invoice->transactions()->exists()) {
                continue;
            }
            if ($early->service?->expires_at?->lt(now()->addDays((int) config('settings.cronjob_invoice', 7)))) {
                self::back($invoice);
                $done++;
            }
        }

        return $done;
    }
}
