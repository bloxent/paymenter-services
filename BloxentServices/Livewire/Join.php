<?php

namespace Paymenter\Extensions\Others\BloxentServices\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentServices\Refused;
use Paymenter\Extensions\Others\BloxentServices\Seats;

/** Somebody opened a link of a friend. */
class Join extends Component
{
    #[Locked]
    public string $token;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function join()
    {
        try {
            Seats::join($this->token, Auth::user());
        } catch (Refused $e) {
            $this->addError('join', __('bxservices::t.'.$e->getMessage()));

            return;
        }

        return $this->redirect(route('bxservices.shared'), true);
    }

    public function render()
    {
        return view('bxservices::join', ['seat' => Seats::invited($this->token)])->layoutData(['title' => __('bxservices::t.join'), 'sidebar' => true]);
    }
}
