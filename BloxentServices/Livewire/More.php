<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Livewire\Component;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentServices\Ahead;
use Paymenter\Extensions\Others\BloxentServices\Asks;
use Paymenter\Extensions\Others\BloxentServices\Clock;
use Paymenter\Extensions\Others\BloxentServices\Fee;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Models\Seat;
use Paymenter\Extensions\Others\BloxentServices\Owner;
use Paymenter\Extensions\Others\BloxentServices\Pauses;
use Paymenter\Extensions\Others\BloxentServices\Refused;
use Paymenter\Extensions\Others\BloxentServices\Seats;
use Paymenter\Extensions\Others\BloxentServices\Set;
use Paymenter\Extensions\Others\BloxentServices\Stay;

/** What the owner of a service can do with it beyond Paymenter's own page. */
class More extends Component
{
    #[Locked]
    public Service $service;

    public int $days = 7;

    public int $periods = 1;

    public string $name = '';

    public array $rights = ['use'];

    #[Locked]
    public string $link = '';

    #[Locked]
    public string $gift = '';

    public function mount(): void
    {
        $this->own();
        $this->days = min(7, max(1, Set::$is['days']));
    }

    /** Only the owner. The team has its own pages for it. */
    private function own(): void
    {
        abort_unless($this->service->user_id === Auth::id(), 404);
    }

    private function try(string $field, callable $do): mixed
    {
        $this->own();
        $this->resetErrorBag();
        try {
            return $do();
        } catch (Refused $e) {
            $this->addError($field, __('bxservices::t.'.$e->getMessage()));

            return null;
        } finally {
            $this->service->refresh();
        }
    }

    public function pause()
    {
        $this->validate(['days' => 'required|integer|min:1|max:'.max(1, Set::$is['days'])]);
        if (Fee::of($this->service) > 0) {
            $invoice = $this->try('days', fn () => Fee::ask($this->service, $this->days));

            return $invoice ? $this->redirect(route('invoices.show', $invoice), true) : null;
        }
        $this->try('days', fn () => Pauses::start($this->service, $this->days)) && $this->notify(__('bxservices::t.pause_done'));
    }

    public function resume(): void
    {
        $this->try('days', function (): void {
            $pause = Pauses::of($this->service);
            if ($pause?->is_locked) {
                throw new Refused('pause_locked');
            }
            if ($pause) {
                Pauses::end($pause);
                $this->notify(__('bxservices::t.resume_done'));
            }
        });
    }

    public function unpause(): void
    {
        $this->try('days', fn () => Fee::back($this->service));
    }

    public function give(): void
    {
        $this->gift = $this->try('owner', fn () => Owner::invite($this->service)) ?? '';
    }

    public function keep(): void
    {
        $this->gift = '';
        $this->try('owner', fn () => Asks::back($this->service, 'owner'));
    }

    public function uncancel(): void
    {
        $this->try('cancel', function (): void {
            Asks::back($this->service, 'cancel');
            $this->notify(__('bxservices::t.return_done'));
        });
    }

    public function ahead()
    {
        $this->validate(['periods' => 'required|integer|min:1|max:24']);
        $invoice = $this->try('periods', fn () => Ahead::make($this->service, $this->periods));

        return $invoice ? $this->redirect(route('invoices.show', $invoice), true) : null;
    }

    public function back(): void
    {
        $this->try('periods', fn () => ($invoice = Ahead::open($this->service)) ? Ahead::back($invoice) : null);
    }

    public function invite(): void
    {
        $this->validate(['name' => 'required|string|max:60', 'rights' => 'array', 'rights.*' => 'in:use,pay'], attributes: ['name' => __('bxservices::t.seat_name')]);
        if ($link = $this->try('name', fn () => Seats::invite($this->service, trim($this->name), $this->rights))) {
            $this->link = $link;
            $this->reset('name', 'rights');
        }
    }

    public function right(int $seat, string $right): void
    {
        $this->own();
        $one = Seat::where('service_id', $this->service->id)->findOrFail($seat);
        if (in_array($right, Seats::RIGHTS, true)) {
            $one->update(['rights' => Seats::clean(in_array($right, $one->rights, true) ? array_diff($one->rights, [$right]) : [...$one->rights, $right])]);
        }
    }

    public function drop(int $seat): void
    {
        $this->own();
        Seat::where('service_id', $this->service->id)->whereKey($seat)->delete();
        $this->link = '';
    }

    public function stay(): void
    {
        $this->try('stay', function (): void {
            Stay::return($this->service);
            $this->notify(__('bxservices::t.return_done'));
        });
    }

    public function render()
    {
        $most = Ahead::stops($this->service) === null ? Ahead::most($this->service) : 0;

        return view('bxservices::more', [
            'pause' => Pauses::of($this->service), 'pauseStops' => Pauses::stops($this->service), 'pausesLeft' => Pauses::left($this->service),
            'aheadStops' => Ahead::stops($this->service), 'most' => $most, 'offer' => $most ? Ahead::offer($this->service, min($most, max(1, $this->periods))) : null, 'early' => Ahead::open($this->service),
            'seats' => Set::$is['seats'] > 0 ? Seat::where('service_id', $this->service->id)->where(fn ($query) => $query->whereNotNull('user_id')->orWhere('dies_at', '>', now()))->orderBy('id')->get() : null, 'seatStops' => Seats::stops($this->service),
            'fee' => Fee::of($this->service), 'payFirst' => Ask::of($this->service, 'pause'), 'wish' => Ask::of($this->service, 'cancel'), 'goes' => Ask::of($this->service, 'owner'), 'ownerStops' => Owner::stops($this->service), 'ownerTeam' => Owner::team($this->service), 'clock' => Clock::of($this->service),
            'promise' => Stay::of($this->service), 'canReturn' => Stay::canReturn($this->service),
        ])->layoutData(['title' => __('bxservices::t.more'), 'sidebar' => true]);
    }
}
