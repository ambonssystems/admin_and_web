{{-- The running free trial: countdown, what happens at the end, and the website preview. Needs $store, $siteUrl, $domain, $btn. --}}
@php
    $end = $store->trial_ends_at;
    $length = \App\Models\Plan::lengthLabel((int) round($store->trial_started_at->diffInHours($end, true)));   // this store's own trial, as set in Admin > Plans when it started
    $left = $end && $end->isFuture() ? now()->diff($end) : null;
    $address = preg_replace('#^https?://#', '', \App\Services\Tenancy::url($store));
@endphp
<section class="rounded-2xl bg-lav/50 p-5 grid gap-4" aria-labelledby="trialTitle">
    <div class="grid gap-1">
        <h3 id="trialTitle" class="font-display font-semibold text-[20px] text-ink">Your free trial is running</h3>
        <p class="text-mute text-[15px]">Your {{ $length }} free trial is on. You can use your website and preview it until it ends.</p>
    </div>

    @unless ($store->expiryNotice()){{-- the red notice above already counts down --}}
    <div class="rounded-2xl bg-paper px-5 py-4 shadow-[0_6px_18px_rgba(20,30,60,0.07)] grid gap-0.5">
        <span class="text-sm text-mute">Time left</span>
        <p id="trialLeft" data-end="{{ $end?->toIso8601String() }}" class="font-display font-semibold text-[30px] leading-tight text-ink">
            @if ($left){{ $left->days }} {{ \Illuminate\Support\Str::plural('day', $left->days) }} {{ $left->h }} {{ \Illuminate\Support\Str::plural('hour', $left->h) }}@else Ended @endif
        </p>
    </div>
    @endunless

    <p class="text-[15px] text-ink">When the trial ends, your website closes to the public unless you have picked a paid plan. Your data is kept. Choose a plan below to keep it open.</p>

    <div class="rounded-2xl bg-paper px-4 py-3 flex items-center justify-between gap-3 flex-wrap shadow-[0_6px_18px_rgba(20,30,60,0.07)]">
        <div class="flex items-center gap-3 min-w-0">
            <span id="trialDomain" class="font-medium text-ink break-all">{{ $address }}</span>
            <button type="button" id="trialCopy" class="btn !min-h-[36px] !px-4 text-sm bg-lav text-bluetext hover:bg-blue hover:text-blueink cursor-pointer">Copy</button>
        </div>
        <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="{{ $btn }} !min-h-[42px]">Live preview</a>
    </div>
</section>
<script>
(function () {
  var el = document.getElementById('trialLeft'), end = el && Date.parse(el.dataset.end);
  function plural(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
  function tick() {
    if (!end) return;
    var ms = end - Date.now();
    if (ms <= 0) { el.textContent = 'Ended'; return; }
    var h = Math.floor(ms / 36e5);
    el.textContent = plural(Math.floor(h / 24), 'day') + ' ' + plural(h % 24, 'hour');
  }
  tick(); setInterval(tick, 60000);
  var b = document.getElementById('trialCopy'), t = document.getElementById('trialDomain');
  b.addEventListener('click', function () {
    var text = t.textContent.trim();
    function done() { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 2000); }
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, fallback); } else { fallback(); }
    function fallback() { var r = document.createRange(); r.selectNodeContents(t); var s = getSelection(); s.removeAllRanges(); s.addRange(r); try { document.execCommand('copy'); done(); } catch (e) {} s.removeAllRanges(); }
  });
})();
</script>
