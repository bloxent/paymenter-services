<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;

/** A pause that costs something once: the bill comes first, and the pause begins when it is paid. */
class Fee
{
    public static function of(Service $service): float
    {
        return (float) (Set::$is['fee'][$service->currency_code] ?? 0);
    }

    public static function ask(Service $service, int $days): Invoice
    {
        return DB::transaction(function () use ($service, $days): Invoice {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            Pauses::check($service, $days);
            if (($fee = self::of($service)) <= 0) {
                throw new Refused('off');
            }
            // Somebody who thinks again pays one bill, not two.
            $ask = Ask::of($service, 'pause');
            $invoice = $ask?->invoice;
            if ($invoice?->status === Invoice::STATUS_PENDING) {
                $ask->update(['what' => ['days' => $days]]);

                return $invoice;
            }
            $ask?->update(['state' => 'back']);
            $ask = Ask::create(['kind' => 'pause', 'service_id' => $service->id, 'user_id' => $service->user_id, 'what' => ['days' => $days]]);
            $invoice = Invoice::create(['user_id' => $service->user_id, 'currency_code' => $service->currency_code, 'due_at' => now()->addDays(7), 'status' => Invoice::STATUS_PENDING]);
            $invoice->items()->create(['reference_type' => Ask::class, 'reference_id' => $ask->id, 'price' => $fee, 'quantity' => 1, 'description' => mb_substr(__('bxservices::t.fee_item', ['service' => $service->label]), 0, 190)]);
            $ask->update(['invoice_id' => $invoice->id]);

            return $invoice->refresh();
        });
    }

    public static function back(Service $service): void
    {
        DB::transaction(function () use ($service): void {
            $ask = Ask::of($service, 'pause');
            $invoice = $ask?->invoice_id ? Invoice::whereKey($ask->invoice_id)->lockForUpdate()->first() : null;
            if ($invoice?->status === Invoice::STATUS_PENDING) {
                if ($invoice->transactions()->exists()) {
                    throw new Refused('paid_partly');
                }
                $invoice->update(['status' => 'cancelled', 'cancellation_reason' => 'Taken back by the customer']);
            }
            $ask?->update(['state' => 'back']);
        });
    }

    public static function paid(Invoice $invoice): void
    {
        foreach ($invoice->items->where('reference_type', Ask::class) as $item) {
            $ask = Ask::with('service.user')->whereKey($item->reference_id)->where(['kind' => 'pause', 'invoice_id' => $invoice->id])->first();
            // Once for each bill, however often it is reported as paid.
            if (! $ask || ! Ask::whereKey($ask->id)->whereIn('state', ['open', 'back'])->update(['state' => 'done'])) {
                continue;
            }
            try {
                $ask->service ? Pauses::start($ask->service, (int) $ask->what['days']) : throw new Refused('off');
            } catch (Refused $e) {
                // It is no longer possible, for example because the service is cancelled. Nobody pays for nothing.
                $ask->update(['state' => 'no', 'answer' => __('bxservices::t.'.$e->getMessage())]);
                self::credit($invoice->user, $invoice->currency_code, round((float) $item->price * $item->quantity, 2));
                Asks::tell($ask, 'fee_back', __('bxservices::t.fee_back_about'));
            }
        }
    }

    private static function credit(?User $user, string $currency, float $amount): void
    {
        if (! $user || $amount <= 0) {
            return;
        }
        DB::transaction(function () use ($user, $currency, $amount): void {
            User::whereKey($user->id)->lockForUpdate()->first();
            $credit = $user->credits()->firstOrCreate(['currency_code' => $currency], ['amount' => 0]);
            $credit->update(['amount' => round((float) $credit->amount + $amount, 2)]);
        });
    }
}
