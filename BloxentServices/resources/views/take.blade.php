<div class="bx bx-page">
    @include('bxservices::kit')
    <section class="bx-box bx-stack bx-text">
        @if ($waits) <h1 class="bx-title">{{ __('bxservices::t.owner_waits') }}</h1><p>{{ __('bxservices::t.owner_waits_about') }}</p>
        @elseif (! $ask) <h1 class="bx-title">{{ __('bxservices::t.take') }}</h1><p>{{ __('bxservices::t.take_old') }}</p>
        @else
            <h1 class="bx-title">{{ __('bxservices::t.take_title', ['name' => $ask->user->first_name]) }}</h1>
            <dl class="bx-facts">
                <div><dt>{{ __('bxservices::t.take_what') }}</dt><dd><bdi>{{ $ask->service->label }}</bdi></dd></div>
                <div><dt>{{ __('bxservices::t.costs') }}</dt><dd><bdi>{{ $ask->service->formattedPrice }}</bdi> / {{ $ask->service->plan->billing_period > 1 ? $ask->service->plan->billing_period : '' }} {{ trans_choice(__('services.billing_cycles.'.$ask->service->plan->billing_unit), $ask->service->plan->billing_period) }}</dd></div>
                <div><dt>{{ __('bxservices::t.paid_until') }}</dt><dd>{{ $ask->service->expires_at->isoFormat('LL') }}</dd></div>
            </dl>
            <p class="bx-quiet">{{ __('bxservices::t.take_about') }}@if ($team) {{ __('bxservices::t.owner_team') }}@endif</p>
            @error('take') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
            <div class="bx-fit"><x-button.primary wire:click="take" wire:loading.attr="disabled">{{ __('bxservices::t.take_do') }}</x-button.primary></div>
        @endif
    </section>
</div>
