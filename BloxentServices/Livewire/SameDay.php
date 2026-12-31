<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Livewire\Component;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentServices\Dates;
use Paymenter\Extensions\Others\BloxentServices\Refused;
use Paymenter\Extensions\Others\BloxentServices\Set;

/** One day of the month for the bills of all services. */
class SameDay extends Component
{
    public int $day = 1;

    /** @var array<int, string> */
    public array $chosen = [];

    public function mount(): void
    {
        abort_unless(Set::$is['dates'], 404);
        $this->chosen = Dates::of(Auth::user())->whereNull('why')->map(fn (array $one): string => (string) $one['service']->id)->values()->all();
    }

    public function go()
    {
        $this->validate(['day' => 'required|integer|min:1|max:28', 'chosen' => 'array|max:200', 'chosen.*' => 'integer']);
        try {
            $invoice = Dates::make(Auth::user(), array_map(intval(...), $this->chosen), $this->day);
        } catch (Refused $e) {
            $this->addError('day', __('bxservices::t.'.$e->getMessage()));

            return;
        }
        if ($invoice) {
            return $this->redirect(route('invoices.show', $invoice), true);
        }
        $this->notify(__('bxservices::t.dates_done'));
    }

    public function back(): void
    {
        try {
            ($open = Dates::open(Auth::user())) && Dates::back($open);
        } catch (Refused $e) {
            $this->addError('day', __('bxservices::t.'.$e->getMessage()));
        }
    }

    public function render()
    {
        $day = min(28, max(1, $this->day));
        $rows = Dates::of(Auth::user())->map(function (array $one) use ($day): array {
            /** @var Service $service */
            $service = $one['service'];
            $days = $one['why'] ? 0 : Dates::days($service, $day);

            return $one + ['days' => $days, 'to' => $service->expires_at->copy()->addDays($days), 'costs' => Dates::price($service, $days) * $service->quantity, 'on' => ! $one['why'] && in_array((string) $service->id, array_map(strval(...), $this->chosen), true)];
        });

        return view('bxservices::same-day', ['rows' => $rows, 'totals' => $rows->where('on', true)->groupBy(fn (array $one): string => $one['service']->currency_code)->map(fn ($all) => $all->sum('costs')), 'open' => Dates::open(Auth::user())])
            ->layoutData(['title' => __('bxservices::t.dates'), 'sidebar' => true]);
    }
}
