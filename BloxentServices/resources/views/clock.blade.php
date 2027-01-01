{{-- What happens next, counting down. Without scripts the day alone stands there. --}}
@php [$what, $when, $look] = $clock; @endphp
<div class="bx-stack is-close" x-data="{ left: 0, tick: null, init() { const to = {{ $when->getTimestamp() }} * 1000, go = () => { this.left = Math.max(0, Math.floor((to - Date.now()) / 1000)) }; go(); this.tick = setInterval(go, 1000) }, destroy() { clearInterval(this.tick) }, two(n) { return String(n).padStart(2, '0') } }">
    <p class="bx-state {{ $look }}">{{ __("bxservices::t.$what", ['day' => $when->isoFormat('LL')]) }}</p>
    <p class="bx-row" role="timer" x-show="left > 0" x-cloak style="gap: 1rem; align-items: baseline; font-variant-numeric: tabular-nums">
        <span x-show="left >= 86400"><b style="font-size: 1.5rem; line-height: 1.2" x-text="Math.floor(left / 86400)"></b> <span class="bx-quiet">{{ __('bxservices::t.clock_d') }}</span></span>
        <span><b style="font-size: 1.5rem; line-height: 1.2" x-text="two(Math.floor(left / 3600) % 24)"></b> <span class="bx-quiet">{{ __('bxservices::t.clock_h') }}</span></span>
        <span><b style="font-size: 1.5rem; line-height: 1.2" x-text="two(Math.floor(left / 60) % 60)"></b> <span class="bx-quiet">{{ __('bxservices::t.clock_m') }}</span></span>
        <span><b style="font-size: 1.5rem; line-height: 1.2" x-text="two(left % 60)"></b> <span class="bx-quiet">{{ __('bxservices::t.clock_s') }}</span></span>
    </p>
</div>
