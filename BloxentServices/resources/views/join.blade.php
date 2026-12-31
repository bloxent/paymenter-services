<div class="bx bx-page">
    @include('bxservices::kit')
    <section class="bx-box bx-stack bx-text">
        @if (! $seat) <h1 class="bx-title">{{ __('bxservices::t.join') }}</h1><p>{{ __('bxservices::t.seat_old') }}</p>
        @else
            <h1 class="bx-title">{{ __('bxservices::t.join_title', ['name' => $seat->service->user->first_name]) }}</h1>
            <p><bdi>{{ $seat->service->label }}</bdi></p>
            <ul class="bx-list"><li>{{ __('bxservices::t.right_see') }}</li>@foreach ($seat->rights as $right) <li>{{ __("bxservices::t.right_$right") }}</li> @endforeach</ul>
            @error('join') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror
            <div class="bx-fit"><x-button.primary wire:click="join" wire:loading.attr="disabled">{{ __('bxservices::t.join_do') }}</x-button.primary></div>
        @endif
    </section>
</div>
