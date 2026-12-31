<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Helpers\ExtensionHelper;
use App\Livewire\Component;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentServices\Models\Seat;
use Paymenter\Extensions\Others\BloxentServices\Pauses;
use Paymenter\Extensions\Others\BloxentServices\Refused;
use Paymenter\Extensions\Others\BloxentServices\Seats;
use Throwable;

/** Services of friends. */
class Shared extends Component
{
    /** Asked anew every time: a right can be gone since the page was opened. */
    private function seat(int $id): Seat
    {
        return Seats::of(Auth::user())->firstWhere('id', $id) ?? abort(404);
    }

    public function press(int $seat, string $function)
    {
        $seat = $this->seat($seat);
        abort_unless(Seats::may($seat, 'use'), 403);
        if (! in_array($function, array_column($this->actions($seat->service), 'function'), true)) {
            return;
        }
        $result = ExtensionHelper::callService($seat->service, $function);

        return is_string($result) ? $this->redirect($result) : $result;
    }

    public function pay(int $seat, int $bill): void
    {
        try {
            Seats::pay($this->seat($seat), $bill);
            $this->notify(__('bxservices::t.pay_done'));
        } catch (Refused $e) {
            $this->addError("pay.$bill", __('bxservices::t.'.$e->getMessage()));
        }
    }

    public function leave(int $seat): void
    {
        $this->seat($seat)->delete();
    }

    /** @return array<int, array<string, mixed>> */
    private function actions(Service $service): array
    {
        if ($service->status !== Service::STATUS_ACTIVE) {
            return [];
        }
        try {
            return array_values(array_filter(ExtensionHelper::getActions($service), fn (array $one): bool => in_array($one['type'] ?? '', ['button', 'text'], true)));
        } catch (Throwable) {
            return [];
        }
    }

    public function render()
    {
        $rows = Seats::of(Auth::user())->map(fn (Seat $one): array => ['seat' => $one, 'actions' => Seats::may($one, 'use') ? $this->actions($one->service) : [], 'bills' => Seats::bills($one), 'pause' => Pauses::of($one->service)]);

        return view('bxservices::shared', ['rows' => $rows, 'credits' => config('settings.credits_enabled') ? Auth::user()->credits()->pluck('amount', 'currency_code') : null])->layoutData(['title' => __('bxservices::t.shared'), 'sidebar' => true]);
    }
}
