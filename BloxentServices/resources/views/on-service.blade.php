{{-- Put at the end of the page of a service, in every theme. --}}
<section class="bx" style="margin-top: 1rem">
    @include('bxservices::kit')
    @if ($clock) <div class="bx-box">@include('bxservices::clock')</div> @endif
    @if ($has || $canReturn || $wish)
    <div class="bx-box bx-row is-apart">
        <div class="bx-stack is-close">
            <h2 class="bx-head">{{ __('bxservices::t.more') }}</h2>
            @if ($pause) <p class="bx-state is-wait">{{ __('bxservices::t.pause_until', ['day' => $pause->until->isoFormat('LL')]) }}</p>
            @elseif ($wish) <p class="bx-state is-wait">{{ __('bxservices::t.wish_cancel') }}</p>
            @elseif ($canReturn) <p class="bx-quiet">{{ __('bxservices::t.return_about') }}</p>
            @else <p class="bx-quiet">{{ collect($has)->map(fn ($one) => __("bxservices::t.$one"))->join(__('bxservices::t.comma')) }}</p> @endif
        </div>
        <a class="bx-link" href="{{ route('bxservices.more', $service) }}" wire:navigate>{{ __('bxservices::t.open') }}</a>
    </div>
    @endif
</section>
