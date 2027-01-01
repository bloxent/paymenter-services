<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Livewire\Services\Cancel;
use Paymenter\Extensions\Others\BloxentServices\Asks;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;
use Paymenter\Extensions\Others\BloxentServices\Refused;
use Paymenter\Extensions\Others\BloxentServices\Set;
use Paymenter\Extensions\Others\BloxentServices\Stay;

/** Paymenter's box for cancelling, with reasons to choose from and what the shop offers for them. Cancelling itself stays Paymenter's. */
class Leave extends Cancel
{
    public ?int $why = null;

    public string $said = '';

    private function chosen(): ?Reason
    {
        return $this->why ? Reason::where('is_on', true)->find($this->why) : null;
    }

    public function cancelService()
    {
        $this->authorize('view', $this->service);
        if (! Set::$is['leaving']) {
            $this->validate(['reason' => 'required|string|max:200', 'type' => 'required|in:end_of_period,immediate']);

            return Asks::needed($this->type) ? $this->wish() : parent::cancelService();
        }
        $this->validate(['why' => 'required|integer', 'said' => 'nullable|string|max:200', 'type' => 'required|in:end_of_period,immediate'], attributes: ['why' => __('bxservices::t.why')]);
        if (! ($reason = $this->chosen())) {
            $this->addError('why', __('validation.required', ['attribute' => __('bxservices::t.why')]));

            return;
        }
        $this->reason = mb_substr($reason->said().($this->said !== '' ? ': '.$this->said : ''), 0, 255);
        if (Asks::needed($this->service->expires_at ? $this->type : 'immediate')) {
            return $this->wish($reason);
        }
        $before = $this->service->cancellation()->exists();
        parent::cancelService();
        if (! $before && $this->service->cancellation()->exists()) {
            Stay::note($this->service, $reason, 'left', $this->said);
        }
    }

    /** The team looks at it first. */
    private function wish(?Reason $reason = null)
    {
        try {
            Asks::cancel($this->service, $this->type, $this->reason);
        } catch (Refused $e) {
            $this->addError('type', __('bxservices::t.'.$e->getMessage()));

            return;
        }
        $reason && Stay::note($this->service, $reason, 'left', $this->said);
        $this->notify(__('bxservices::t.wish_cancel'), 'success', true);

        return $this->redirect(route('services.show', $this->service), true);
    }

    public function accept()
    {
        $this->authorize('view', $this->service);
        $this->validate(['said' => 'nullable|string|max:200']);
        $reason = $this->chosen();
        try {
            $what = $reason && $this->service->user_id === auth()->id() ? Stay::offer($this->service->fresh(), $reason) : null;
            if ($what === 'percent') {
                Stay::accept($this->service, $reason, $this->said);
                $this->notify(__('bxservices::t.stay_done'), 'success', true);

                return $this->redirect(route('services.show', $this->service), true);
            }
            if ($what === 'pause' || $what === 'ticket') {
                Stay::note($this->service, $reason, $what, $this->said);

                return $this->redirect($what === 'pause' ? route('bxservices.more', $this->service) : route('tickets.create'), true);
            }
            throw new Refused('offer_gone');
        } catch (Refused $e) {
            $this->addError('why', __('bxservices::t.'.$e->getMessage()));
        }
    }

    public function render()
    {
        $reason = $this->chosen();

        return view('bxservices::leave', ['wish' => Ask::of($this->service, 'cancel'), 'asks' => Set::$is['leaving'], 'approve' => Set::$is['approve'], 'approveDays' => Set::$is['approve_days'], 'reasons' => Reason::where('is_on', true)->orderBy('sort')->orderBy('id')->get(), 'picked' => $reason, 'offer' => $this->service->user_id === auth()->id() ? Stay::offer($this->service, $reason) : null]);
    }
}
