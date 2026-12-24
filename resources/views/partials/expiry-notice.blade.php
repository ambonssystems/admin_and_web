{{-- Red countdown in the panel header, only inside the window set for the plan in Admin > Plans. Needs $store and $end. --}}
@php
    $left = now()->diff($end);
    $live = $store->site_status === 'live';
    $full = ($live ? 'Your plan' : 'Your free trial') . ' ends on ' . $end->format('j M Y, g:i A') . '. ' . ($live ? 'To renew it, press Ask for help.' : 'Choose a plan and pay before then.') . ' Your website closes to the public after that date. Your data is kept.';
@endphp
<div id="expiryNotice" role="alert" title="{{ $full }}" class="order-last lg:order-none basis-full lg:basis-0 lg:flex-1 min-w-0 min-h-11 rounded-full bg-danger/10 text-danger px-5 py-1 flex items-center justify-center gap-x-3 flex-wrap text-center">
    <span class="sr-only">{{ $full }}</span>
    <span aria-hidden="true" class="text-sm">{{ $live ? 'Plan' : 'Trial' }} ends {{ $end->format('j M, g:i A') }}</span>
    <span id="expiryLeft" data-ms="{{ max(0, (int) now()->diffInMilliseconds($end)) }}" class="font-display font-semibold text-lg">{{ $left->days }}d {{ $left->h }}h {{ $left->i }}m {{ $left->s }}s</span>
</div>
<script>
(function () {
  var el = document.getElementById('expiryLeft'), end = Date.now() + Number(el.dataset.ms);   // counts down from the server's time, not the device clock
  (function tick() {
    var s = Math.max(0, Math.floor((end - Date.now()) / 1000));
    el.textContent = s ? Math.floor(s / 86400) + 'd ' + Math.floor(s / 3600) % 24 + 'h ' + Math.floor(s / 60) % 60 + 'm ' + s % 60 + 's' : 'Ended';
    if (s) setTimeout(tick, 1000);
  })();
})();
</script>
