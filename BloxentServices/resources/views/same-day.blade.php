@php $money = fn ($amount, $code) => new \App\Classes\Price(['price' => $amount, 'currency' => \App\Models\Currency::find($code) ?? \App\Models\Currency::where('code', $code)->first()]); @endphp
<div class="bx bx-page">
    @include('bxservices::kit')
    <div class="bx-stack is-close bx-text"><h1 class="bx-title">{{ __('bxservices::t.dates') }}</h1><p class="bx-quiet">{{ __('bxservices::t.dates_about') }}</p></div>
    @if ($open)
        <section class="bx-box bx-stack"><p class="bx-state is-wait">{{ __('bxservices::t.ahead_open') }}</p>@error('day') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
            <div class="bx-row"><a href="{{ route('invoices.show', $open) }}" wire:navigate class="bx-fit"><x-button.primary>{{ __('invoices.pay_now') }}</x-button.primary></a><button type="button" class="bx-link" wire:click="back">{{ __('bxservices::t.take_back') }}</button></div></section>
    @elseif ($rows->isEmpty()) <p class="bx-box">{{ __('bxservices::t.dates_none') }}</p>
    @else
        <form wire:submit="go" class="bx-two">
            <section class="bx-box"><ul class="bx-list">
                @foreach ($rows as $row) @php $one = $row['service']; @endphp
                    <li wire:key="row-{{ $one->id }}"><label class="bx-row is-apart">
                        <span class="bx-row" style="flex-wrap: nowrap"><input type="checkbox" value="{{ $one->id }}" wire:model.live="chosen" @disabled($row['why'])><span class="bx-stack is-close"><b style="font-weight: 600"><bdi>{{ $one->label }}</bdi></b><span class="bx-quiet">{{ $one->expires_at->isoFormat('LL') }}@if ($row['on'] && $row['days']) {{ __('bxservices::t.becomes', ['day' => $row['to']->isoFormat('LL')]) }} @endif</span>@if ($row['why']) <span class="bx-quiet">{{ __('bxservices::t.'.$row['why']) }}</span> @endif</span></span>
                        @if ($row['on']) <bdi>{{ $money($row['costs'], $one->currency_code) }}</bdi> @endif
                    </label></li>
                @endforeach
            </ul></section>
            <section class="bx-box bx-stack">
                <x-form.select name="day" :label="__('bxservices::t.dates_field')" wire:model.live="day">@for ($n = 1; $n <= 28; $n++) <option value="{{ $n }}">{{ $n }}</option> @endfor</x-form.select>
                <dl class="bx-facts"><div><dt>{{ __('bxservices::t.costs_once') }}</dt>@foreach ($totals as $code => $sum) <dd><bdi>{{ $money($sum, $code) }}</bdi></dd> @endforeach</div></dl>
                <div><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxservices::t.dates_do') }}</x-button.primary></div>
            </section>
        </form>
    @endif
</div>
