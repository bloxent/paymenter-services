<div class="bx bx-page">
    @include('bxservices::kit')
    <h1 class="bx-title">{{ __('bxservices::t.shared') }}</h1>
    @if ($rows->isEmpty()) <p class="bx-box">{{ __('bxservices::t.shared_none') }}</p> @endif
    <div class="bx-grid" style="--bx-min: 24rem; align-items: start">
        @foreach ($rows as $row) @php $seat = $row['seat']; $one = $seat->service; $state = $row['pause'] ? 'paused' : $one->status; @endphp
            <section class="bx-box bx-stack" wire:key="seat-{{ $seat->id }}">
                <div class="bx-stack is-close"><h2 class="bx-head"><bdi>{{ $one->label }}</bdi></h2><p class="bx-quiet">{{ __('bxservices::t.shared_by', ['name' => $one->user->first_name]) }}</p></div>
                <p class="bx-state {{ $state === 'active' ? 'is-good' : 'is-wait' }}">{{ $state === 'paused' ? __('bxservices::t.pause_until', ['day' => $row['pause']->until->isoFormat('LL')]) : __("services.statuses.$state") }}</p>
                @if ($one->expires_at && ! $row['pause']) <dl class="bx-facts"><div><dt>{{ __('bxservices::t.paid_until') }}</dt><dd>{{ $one->expires_at->isoFormat('LL') }}</dd></div></dl> @endif
                @if ($row['actions'])
                    <dl class="bx-facts">@foreach ($row['actions'] as $do) @if ($do['type'] === 'text') <div><dt>{{ $do['label'] }}</dt><dd><bdi>{{ $do['text'] ?? '' }}</bdi></dd></div> @endif @endforeach</dl>
                    <div class="bx-row">@foreach ($row['actions'] as $do) @if ($do['type'] === 'button')
                        @if (isset($do['function'])) <div class="bx-fit"><x-button.primary wire:click="press({{ $seat->id }}, '{{ $do['function'] }}')">{{ $do['label'] }}</x-button.primary></div>
                        @else <a class="bx-fit" href="{{ $do['url'] }}" @if (! empty($do['target'])) target="{{ $do['target'] }}" rel="noopener noreferrer" @endif><x-button.primary>{{ $do['label'] }}</x-button.primary></a> @endif
                    @endif @endforeach</div>
                @endif
                @foreach ($row['bills'] as $bill)
                    <div class="bx-in bx-stack is-close" wire:key="bill-{{ $bill->id }}">
                        <div class="bx-row is-apart"><p>{{ __('bxservices::t.bill_waits') }}</p><b style="font-weight: 600"><bdi>{{ $bill->formattedRemaining }}</bdi></b></div>
                        @if ($credits !== null) <button type="button" class="bx-link" wire:click="pay({{ $seat->id }}, {{ $bill->id }})" wire:confirm="{{ __('bxservices::t.pay_sure', ['amount' => $bill->formattedRemaining]) }}">{{ __('bxservices::t.pay_do') }}</button> @endif
                        @error("pay.$bill->id") <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button type="button" class="bx-link" wire:click="leave({{ $seat->id }})" wire:confirm="{{ __('bxservices::t.seat_leave_sure') }}">{{ __('bxservices::t.seat_leave') }}</button>
            </section>
        @endforeach
    </div>
</div>
