<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentServices\Owner;
use Paymenter\Extensions\Others\BloxentServices\Refused;

/** Somebody is to become the new owner of a service. */
class Take extends Component
{
    #[Locked]
    public string $token;

    #[Locked]
    public bool $waits = false;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function take()
    {
        try {
            if (Owner::take($this->token, Auth::user())) {
                $this->notify(__('bxservices::t.owner_yours'), 'success', true);

                return $this->redirect(route('services'), true);
            }
            $this->waits = true;
        } catch (Refused $e) {
            $this->addError('take', __('bxservices::t.'.$e->getMessage()));
        }
    }

    public function render()
    {
        $ask = $this->waits ? null : Owner::asked($this->token);

        return view('bxservices::take', ['ask' => $ask, 'team' => $ask && Owner::team($ask->service)])->layoutData(['title' => __('bxservices::t.take'), 'sidebar' => true]);
    }
}
