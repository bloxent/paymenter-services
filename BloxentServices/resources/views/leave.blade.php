<div class="bx bx-stack" x-data>
    @include('bxservices::kit')
    <p>{{ __('services.cancel_are_you_sure') }}</p>
    <fieldset class="bx-stack is-close" style="border: 0; padding: 0; margin: 0">
        <legend class="bx-head" style="padding: 0; margin-bottom: .5rem">{{ __('bxservices::t.why') }}</legend>
        @foreach ($reasons as $one) <label class="bx-row" style="gap: .6rem" wire:key="why-{{ $one->id }}"><input type="radio" name="why" value="{{ $one->id }}" wire:model.live="why"> {{ $one->said() }}</label> @endforeach
        @error('why') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
    </fieldset>
    @if ($offer)
        <section class="bx-in bx-stack" style="gap: .6rem" wire:key="offer-{{ $picked->id }}">
            <p style="font-weight: 600">{{ __("bxservices::t.offer_$offer", ['percent' => $picked->percent, 'bills' => $picked->bills]) }}</p>
            <div class="bx-fit"><x-button.primary wire:click="accept" wire:loading.attr="disabled">{{ __("bxservices::t.offer_{$offer}_do") }}</x-button.primary></div>
        </section>
    @endif
    <x-form.textarea name="said" :label="__('bxservices::t.said')" maxlength="200" wire:model="said" />
    <x-form.select name="type" :label="__('services.cancel_type')" required wire:model="type">
        @if ($service->expires_at) <option value="end_of_period">{{ __('services.cancel_end_of_period') }}</option> @endif
        <option value="immediate">{{ __('services.cancel_immediate') }}</option>
    </x-form.select>
    <p class="bx-state is-bad" x-show="$wire.type === 'immediate'" x-cloak>{{ __('services.cancel_immediate_warning') }}</p>
    <div class="bx-fit"><x-button.danger wire:confirm="{{ __('services.cancel_are_you_sure') }}" wire:click="cancelService" wire:loading.attr="disabled">{{ __('services.cancel') }}</x-button.danger></div>
</div>
