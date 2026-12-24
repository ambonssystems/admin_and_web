{{-- Pay by UPI, then send the UTR. Needs: $store, $pay (StoreLifecycle::payInfo), $kind, $itemId, $amount, $ref. --}}
@php $last = \App\Models\StorePayment::latestFor($store, $kind, $itemId); $uid = $kind . $itemId; @endphp
@if ($last?->status === 'pending')
    <div role="status" class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">Verification pending. We received UTR {{ $last->utr }} and are matching it with our bank.</div>
@elseif ($pay['upi'] === '')
    <p class="text-sm text-mute">Online payment is not set up yet. Please contact support.</p>
@else
    @if ($last?->status === 'rejected')<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">We could not match UTR {{ $last->utr }}.@if ($last->note) {{ $last->note }}@endif Check the number and send it again.</div>@endif
    @php $uri = 'upi://pay?' . http_build_query(['pa' => $pay['upi'], 'pn' => 'Ambons Systems', 'am' => number_format($amount, 2, '.', ''), 'cu' => 'INR', 'tn' => $ref], '', '&', PHP_QUERY_RFC3986); @endphp
    <div class="rounded-2xl border border-line p-4 grid sm:grid-cols-[auto_1fr] gap-4 items-center">
        <div data-upi-qr="{{ $uri }}" role="img" aria-label="UPI QR code for this payment" class="w-44 h-44 justify-self-center rounded-xl bg-white p-1"></div>
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
            <dt class="text-mute">Amount</dt><dd class="font-medium">₹{{ number_format($amount, 2) }}</dd>
            <dt class="text-mute">UPI ID</dt><dd class="font-medium break-all">{{ $pay['upi'] }}</dd>
            <dt class="text-mute">Order number</dt><dd class="font-medium">{{ $ref }}</dd>
        </dl>
        <a href="{{ $uri }}" class="sm:col-span-2 md:hidden btn w-full border border-line bg-paper text-ink">Open UPI app</a>
        @if ($pay['qr'])
            <details class="sm:col-span-2 text-sm"><summary class="cursor-pointer text-bluetext">Or scan our standard QR and type the amount</summary><img src="{{ $pay['qr'] }}" alt="Ambons payment QR code" loading="lazy" class="w-44 h-44 object-contain mt-2 rounded-xl bg-white"></details>
        @endif
        @if ($pay['note'])<p class="sm:col-span-2 text-sm text-mute whitespace-pre-line">{{ $pay['note'] }}</p>@endif
    </div>
    <form method="post" action="{{ route('store.pay') }}" enctype="multipart/form-data" class="grid gap-3">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="item_id" value="{{ $itemId }}">
        <label class="grid gap-1.5 text-sm font-medium text-mute" for="utr{{ $uid }}"><span>UTR number (12 digits, shown in your UPI app after paying)</span>
            <input id="utr{{ $uid }}" name="utr" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" required autocomplete="off" class="h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:outline-none w-full"></label>
        <x-file-field name="screenshot" label="Payment screenshot" hint="Optional · JPG, PNG or WebP · max 2 MB" />
        <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">I have paid</button>
    </form>
@endif
