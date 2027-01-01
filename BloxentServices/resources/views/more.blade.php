@php
    $money = fn ($amount) => new \App\Classes\Price(['price' => $amount, 'currency' => $service->currency]);
    $day = fn ($one) => $one->isoFormat('LL');
@endphp
<div class="bx bx-page">
    @include('bxservices::kit')
    <div class="bx-stack is-close">
        <h1 class="bx-title"><bdi>{{ $service->label }}</bdi></h1>
        <p><a class="bx-link" href="{{ route('services.show', $service) }}" wire:navigate>{{ __('bxservices::t.to_service') }}</a></p>
    </div>
    @if ($canReturn)
        <section class="bx-box bx-row is-apart">
            <div class="bx-stack is-close"><p class="bx-state is-wait">{{ __('bxservices::t.return_state', ['day' => $day($service->expires_at)]) }}</p><p class="bx-quiet">{{ __('bxservices::t.return_about') }}</p>@error('stay') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror</div>
            <div class="bx-fit"><x-button.primary wire:click="stay" wire:loading.attr="disabled">{{ __('bxservices::t.return_do') }}</x-button.primary></div>
        </section>
    @endif
    @if ($clock) <section class="bx-box">@include('bxservices::clock')</section> @endif
    @if ($wish)
        <section class="bx-box bx-row is-apart">
            <div class="bx-stack is-close"><p class="bx-state is-wait">{{ __('bxservices::t.wish_cancel') }}</p><p class="bx-quiet">{{ __('bxservices::t.wish_cancel_about', ['day' => $day($wish->dies_at)]) }}</p>@error('cancel') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror</div>
            <div class="bx-fit"><x-button.primary wire:click="uncancel" wire:loading.attr="disabled">{{ __('bxservices::t.return_do') }}</x-button.primary></div>
        </section>
    @endif
    @if ($promise) <p class="bx-state is-good">{{ __('bxservices::t.promise', ['percent' => $promise->percent, 'bills' => $promise->bills_left]) }}</p> @endif
    <div class="bx-grid" style="--bx-min: 24rem; align-items: start">
        @if ($pause || $pauseStops !== 'off')
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxservices::t.pause') }}</h2><p class="bx-quiet">{{ __('bxservices::t.pause_about') }}</p></div>
                @if ($pause)
                    <p class="bx-state is-wait">{{ __('bxservices::t.pause_until', ['day' => $day($pause->until)]) }}</p>
                    <dl class="bx-facts"><div><dt>{{ __('bxservices::t.days_left') }}</dt><dd>{{ \Paymenter\Extensions\Others\BloxentServices\Pauses::rest($pause) }}</dd></div><div><dt>{{ __('bxservices::t.would_end') }}</dt><dd>{{ $day(\Paymenter\Extensions\Others\BloxentServices\Pauses::wouldEnd($pause)) }}</dd></div></dl>
                    @if ($pause->is_locked) <p class="bx-quiet">{{ __('bxservices::t.pause_locked') }}</p> @else <div class="bx-fit"><x-button.primary wire:click="resume" wire:loading.attr="disabled">{{ __('bxservices::t.resume') }}</x-button.primary></div> @endif
                @elseif ($payFirst?->invoice?->status === 'pending')
                    <p class="bx-state is-wait">{{ __('bxservices::t.fee_open', ['days' => $payFirst->what['days']]) }}</p>
                    @error('days') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                    <div class="bx-row"><a href="{{ route('invoices.show', $payFirst->invoice) }}" wire:navigate class="bx-fit"><x-button.primary>{{ __('invoices.pay_now') }}</x-button.primary></a><button type="button" class="bx-link" wire:click="unpause">{{ __('bxservices::t.take_back') }}</button></div>
                @elseif ($pauseStops) <p class="bx-state">{{ __("bxservices::t.$pauseStops") }}</p>
                @else
                    <form wire:submit="pause" class="bx-stack">
                        <x-form.input type="number" name="days" :label="__('bxservices::t.pause_days_field')" wire:model.live.debounce.400ms="days" min="1" :max="\Paymenter\Extensions\Others\BloxentServices\Set::$is['days']" />
                        <p class="bx-quiet">{{ __('bxservices::t.pause_left', ['count' => $pausesLeft, 'days' => \Paymenter\Extensions\Others\BloxentServices\Set::$is['days']]) }}</p>
                        @if ($fee > 0) <dl class="bx-facts"><div><dt>{{ __('bxservices::t.costs_once') }}</dt><dd><bdi>{{ $money($fee) }}</bdi></dd></div></dl> @endif
                        @if (\Paymenter\Extensions\Others\BloxentServices\Set::$is['share'] > 0) <p>{{ __('bxservices::t.share_about', ['days' => \Paymenter\Extensions\Others\BloxentServices\Pauses::uses((int) $days)]) }}</p> @endif
                        <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled" wire:confirm="{{ __($fee > 0 ? 'bxservices::t.fee_sure' : 'bxservices::t.pause_sure') }}">{{ __($fee > 0 ? 'bxservices::t.fee_do' : 'bxservices::t.pause_do') }}</x-button.primary></div>
                    </form>
                @endif
            </section>
        @endif
        @if ($early || $aheadStops !== 'off')
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxservices::t.ahead') }}</h2><p class="bx-quiet">{{ __('bxservices::t.ahead_about') }}</p></div>
                @if ($early)
                    <p class="bx-state is-wait">{{ __('bxservices::t.ahead_open') }}</p>
                    @error('periods') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                    <div class="bx-row"><a href="{{ route('invoices.show', $early) }}" wire:navigate class="bx-fit"><x-button.primary>{{ __('invoices.pay_now') }}</x-button.primary></a><button type="button" class="bx-link" wire:click="back">{{ __('bxservices::t.take_back') }}</button></div>
                @elseif ($aheadStops) <p class="bx-state">{{ __("bxservices::t.$aheadStops") }}</p>
                @else
                    <form wire:submit="ahead" class="bx-stack">
                        <x-form.select name="periods" :label="__('bxservices::t.ahead_field')" wire:model.live="periods">
                            @for ($n = 1; $n <= $most; $n++) @php $less = \Paymenter\Extensions\Others\BloxentServices\Ahead::less($service, $n); @endphp <option value="{{ $n }}">{{ $n * $service->plan->billing_period }} {{ trans_choice(__('services.billing_cycles.'.$service->plan->billing_unit), $n * $service->plan->billing_period) }}{{ $less ? ' (-'.rtrim(rtrim(number_format($less, 2, '.', ''), '0'), '.').'%)' : '' }}</option> @endfor
                        </x-form.select>
                        <dl class="bx-facts"><div><dt>{{ __('bxservices::t.paid_until') }}</dt><dd>{{ $day($offer['to']) }}</dd></div><div><dt>{{ __('bxservices::t.costs') }}</dt><dd><bdi>{{ $money($offer['total']) }}</bdi>@if ($offer['total'] < $offer['before']) <s class="bx-quiet" style="font-weight: 400"><bdi>{{ $money($offer['before']) }}</bdi></s>@endif</dd></div></dl>
                        <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxservices::t.ahead_do') }}</x-button.primary></div>
                    </form>
                @endif
            </section>
        @endif
        @if ($seats !== null && ($seatStops !== 'off'))
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxservices::t.seats') }}</h2><p class="bx-quiet">{{ __('bxservices::t.seats_about') }}</p></div>
                @if ($link)
                    <div class="bx-in bx-stack is-close" x-data="{ done: false }">
                        <p>{{ __('bxservices::t.link_about') }}</p>
                        <p dir="ltr" style="overflow-wrap: anywhere; user-select: all">{{ $link }}</p>
                        <button type="button" class="bx-link" @click="navigator.clipboard?.writeText(@js($link)).then(() => done = true)" x-text="done ? @js(__('bxservices::t.copied')) : @js(__('bxservices::t.copy'))">{{ __('bxservices::t.copy') }}</button>
                    </div>
                @endif
                @if ($seats->isNotEmpty())
                    <ul class="bx-list">
                        @foreach ($seats as $one)
                            <li class="bx-stack is-close" wire:key="seat-{{ $one->id }}">
                                <div class="bx-row is-apart"><p style="font-weight: 600"><bdi>{{ $one->name }}</bdi></p><button type="button" class="bx-link" wire:click="drop({{ $one->id }})" wire:confirm="{{ __('bxservices::t.seat_drop_sure') }}">{{ __('bxservices::t.remove') }}</button></div>
                                <p class="bx-state {{ $one->user_id ? 'is-good' : 'is-wait' }}">{{ __($one->user_id ? 'bxservices::t.seat_in' : 'bxservices::t.seat_waits') }}</p>
                                <div class="bx-row">@foreach (['use', 'pay'] as $right) <label class="bx-row" style="gap: .5rem"><input type="checkbox" @checked(in_array($right, $one->rights, true)) wire:click="right({{ $one->id }}, '{{ $right }}')"> {{ __("bxservices::t.right_$right") }}</label> @endforeach</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($seatStops) <p class="bx-quiet">{{ __("bxservices::t.$seatStops") }}</p>
                @else
                    <form wire:submit="invite" class="bx-stack">
                        <x-form.input name="name" :label="__('bxservices::t.seat_name')" wire:model="name" maxlength="60" required />
                        <div class="bx-row">@foreach (['use', 'pay'] as $right) <label class="bx-row" style="gap: .5rem"><input type="checkbox" value="{{ $right }}" wire:model="rights"> {{ __("bxservices::t.right_$right") }}</label> @endforeach</div>
                        <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxservices::t.seat_do') }}</x-button.primary></div>
                    </form>
                @endif
            </section>
        @endif
        @if ($goes || $ownerStops !== 'off')
            <section class="bx-box bx-stack">
                <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxservices::t.owner') }}</h2><p class="bx-quiet">{{ __('bxservices::t.owner_about') }}</p></div>
                @error('owner') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                @if ($gift)
                    <div class="bx-in bx-stack is-close" x-data="{ done: false }">
                        <p>{{ __('bxservices::t.owner_link') }}</p>
                        <p dir="ltr" style="overflow-wrap: anywhere; user-select: all">{{ $gift }}</p>
                        <button type="button" class="bx-link" @click="navigator.clipboard?.writeText(@js($gift)).then(() => done = true)" x-text="done ? @js(__('bxservices::t.copied')) : @js(__('bxservices::t.copy'))">{{ __('bxservices::t.copy') }}</button>
                    </div>
                @endif
                @if ($goes)
                    <p class="bx-state is-wait">{{ $goes->state === 'waits' ? __('bxservices::t.owner_waits') : __('bxservices::t.owner_open', ['day' => $day($goes->dies_at)]) }}</p>
                    <div class="bx-fit"><button type="button" class="bx-link" wire:click="keep">{{ __('bxservices::t.take_back') }}</button></div>
                @elseif ($ownerStops) <p class="bx-state">{{ __("bxservices::t.$ownerStops") }}</p>
                @else
                    @if ($ownerTeam) <p class="bx-quiet">{{ __('bxservices::t.owner_team') }}</p> @endif
                    <div class="bx-fit"><x-button.primary wire:click="give" wire:confirm="{{ __('bxservices::t.owner_sure') }}" wire:loading.attr="disabled">{{ __('bxservices::t.owner_do') }}</x-button.primary></div>
                @endif
            </section>
        @endif
    </div>
</div>
