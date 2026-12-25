{{-- The store's website, plan, login and doctor settings, under Edit store. Needs $store. --}}
@php
    $card = 'rounded-[24px] bg-paper p-5 sm:p-6 shadow-sm';
    $btn = 'btn bg-blue text-blueink hover:bg-ink hover:text-paper';
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute';
    $h = 'font-display font-medium text-[17px]';
    $money = fn ($v) => '₹' . number_format((float) $v, $v == floor($v) ? 0 : 2);
    $st = $store->site_status ?: 'none';
    $statusText = ['none' => 'Not started', 'trial' => 'Free trial', 'payment_pending' => 'Waiting for payment', 'fsda_review' => 'FSDA check', 'fsda_rejected' => 'Licence not verified', 'live' => 'Live', 'paused' => 'Paused'][$st] ?? $st;
    $siteUrl = $store->subdomain && !$store->isClosed() && in_array($st, \App\Services\Tenancy::OPEN, true) ? \App\Services\Tenancy::url($store) : null;
    $domain = config('app.store_domain', 'ambons.com');
    $features = \App\Models\Feature::orderBy('sort_order')->get();
    $views = \Illuminate\Support\Facades\DB::table('licence_views')->where('store_id', $store->id)->latest('id')->limit(50)->get();
    $askCurrent = $store->password && (int) session('otp_login') !== $store->id;
@endphp

<div class="grid lg:grid-cols-2 gap-5 items-stretch">
{{-- website and QR, then the plan, in one card --}}
<div class="{{ $card }} grid gap-6 content-start">
    @include('partials.store-site-card', ['card' => '', 'stack' => true])
    <div class="border-t border-line pt-6">
        @if ($store->plan)
            @include('partials.my-plan', ['card' => '', 'myPlan' => $store->plan, 'until' => $st === 'live' ? $store->plan_ends_at : $store->trial_ends_at])
        @else
            <h2 class="{{ $h }}">Plan</h2><p class="text-mute text-sm">No plan yet.</p>
        @endif
    </div>
</div>

    {{-- admin address and password --}}
    <div class="{{ $card }} grid gap-5 content-start">
        @if ($store->subdomain)
        <form method="POST" action="{{ route('store.admin-address') }}" class="grid gap-3">@csrf
            <h2 class="{{ $h }}">Your admin address</h2>
            <p class="text-mute text-sm break-all">Open <a class="text-bluetext hover:underline" href="{{ $store->adminUrl() }}">{{ preg_replace('#^https?://#', '', $store->adminUrl()) }}</a> to log in. Change the last word if you like.</p>
            <div class="flex gap-2 flex-wrap">
                <input name="admin_slug" value="{{ old('admin_slug', $store->admin_slug ?: 'admin') }}" maxlength="30" aria-label="Admin address word" class="{{ $field }} !w-auto flex-1 min-w-[180px]">
                <button type="submit" class="{{ $btn }}">Save</button>
            </div>
        </form>
        @endif
        <form method="post" action="{{ route('store.account.password') }}" class="grid gap-3 {{ $store->subdomain ? 'border-t border-line pt-5' : '' }}" novalidate>@csrf
            <h2 class="{{ $h }}">{{ $store->password ? 'Change password' : 'Set your password' }}</h2>
            @if ($askCurrent)<label class="{{ $lbl }}"><span>Current password</span><input type="password" name="current" autocomplete="new-password" maxlength="100" class="{{ $field }}"></label>@endif
            <div class="grid sm:grid-cols-2 gap-3 items-end">
                <label class="{{ $lbl }}"><span>New password</span><input type="password" name="password" autocomplete="new-password" maxlength="100" class="{{ $field }}"></label>
                <label class="{{ $lbl }}"><span>New password again</span><input type="password" name="password_confirmation" autocomplete="new-password" maxlength="100" class="{{ $field }}"></label>
            </div>
            <p class="text-xs text-mute">8 or more, with letters and numbers.</p>
            <button type="submit" class="{{ $btn }} justify-self-start">Save password</button>
        </form>
    </div>
</div>

@if ($store->subdomain)
{{-- the chip on the website, and who checked the certificates --}}
<div class="{{ $card }} grid lg:grid-cols-2 gap-6">
    <form method="POST" action="{{ route('store.site-extras') }}" class="grid gap-3 content-start">@csrf
        <h2 class="{{ $h }}">Stock and inspection chip</h2>
        <p class="text-mute text-sm">A moving line beside "Get directions" on your website: last stock update, then last inspection. Shown with the Ambons design.</p>
        <label class="flex items-center gap-2.5 text-sm text-ink cursor-pointer"><input type="checkbox" name="site_chip" value="1" class="w-4 h-4 accent-blue" @checked($store->site_chip)>Show it on my website</label>
        <div class="grid sm:grid-cols-2 gap-3 items-end">
            <label class="{{ $lbl }}"><span>Last inspection date</span><input type="date" name="inspected_on" max="{{ now('Asia/Kolkata')->toDateString() }}" value="{{ old('inspected_on', substr((string) $store->inspected_on, 0, 10)) }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Inspected by</span><input name="inspected_by" maxlength="120" value="{{ old('inspected_by', $store->inspected_by) }}" class="{{ $field }}"></label>
        </div>
        <button type="submit" class="{{ $btn }} justify-self-start">Save</button>
    </form>
    <div class="grid gap-2 content-start">
        <h2 class="{{ $h }}">Who checked your certificates</h2>
        <p class="text-mute text-sm">Emails verified on your website to see a certificate or download your QR.</p>
        <div class="max-h-[260px] overflow-y-auto">
            @forelse ($views as $view)
                <p class="text-sm text-ink border-t border-line py-2 break-all">{{ $view->email }}<span class="block text-xs text-mute">{{ match (true) { $view->what === 'drug' => 'Drug licence', $view->what === 'qr' => 'QR download', $view->what === 'certificate' => 'Certificate', default => 'Pharmacist certificate' } }} · {{ \Illuminate\Support\Carbon::parse($view->created_at)->timezone('Asia/Kolkata')->format('j M Y, g:i A') }}</span></p>
            @empty
                <p class="text-sm text-mute">Nobody yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endif

<div class="{{ $card }} grid gap-3 content-start" id="doctors">
    <h2 class="{{ $h }}">Doctors</h2>
    <p class="text-mute text-sm">Pick from this list on a bill. A new name typed at the counter is added here. Add an existing name again to fill in its degree or address.</p>
    <form method="POST" action="{{ route('store.doctors') }}" class="grid sm:grid-cols-[1fr_1fr_1.6fr_auto] gap-2">@csrf
        <input name="add" required maxlength="80" placeholder="Doctor's name" aria-label="Doctor's name" class="{{ $field }}">
        <input name="degree" maxlength="80" placeholder="Degree, e.g. MBBS" aria-label="Degree" class="{{ $field }}">
        <input name="address" maxlength="200" placeholder="Clinic address" aria-label="Clinic address" class="{{ $field }}">
        <button type="submit" class="{{ $btn }}">Add new</button>
    </form>
    <ul class="max-h-[320px] overflow-y-auto">
        @forelse ($store->doctorList() as $doctor)
            <li class="flex items-center justify-between gap-3 border-t border-line py-2 text-sm text-ink"><span class="min-w-0 break-words">{{ $doctor['name'] }}@if ($doctor['degree'])<span class="text-mute">, {{ $doctor['degree'] }}</span>@endif @if ($doctor['address'])<span class="block text-xs text-mute">{{ $doctor['address'] }}</span>@endif</span>
                <form method="POST" action="{{ route('store.doctors') }}">@csrf<input type="hidden" name="remove" value="{{ $doctor['name'] }}"><button type="submit" aria-label="Remove {{ $doctor['name'] }}" title="Remove" class="w-8 h-8 shrink-0 rounded-full border border-line text-danger grid place-items-center cursor-pointer hover:border-danger"><i class="hgi-stroke hgi-delete-02" aria-hidden="true"></i></button></form></li>
        @empty
            <li class="text-sm text-mute">No doctors yet.</li>
        @endforelse
    </ul>
</div>
