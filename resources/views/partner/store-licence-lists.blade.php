{{-- Every licence and pharmacist, with view, edit and delete; the add and edit forms are popups. Needs $store, $field, $lbl. --}}
@php
    $box = 'rounded-[24px] bg-paper p-5 sm:p-6 shadow-sm grid gap-3 content-start';
    $row = 'flex items-center justify-between gap-3 rounded-2xl bg-lav/40 px-4 py-3';
    $ico = 'w-9 h-9 rounded-full bg-paper grid place-items-center cursor-pointer text-mute hover:text-bluetext';
    $state = fn ($d) => !$d ? '' : (\Illuminate\Support\Carbon::parse($d)->endOfDay()->isPast() ? 'Expired' : 'Valid');
    $day = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('j M Y') : '';
    $input = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '';
    $licences = collect($store->licence_history ?? [])->map(fn ($l, $i) => $l + ['i' => $i])->reverse()->values();
    if ($store->drug_licence_no) $licences->prepend(['i' => null, 'no' => $store->drug_licence_no, 'no2' => $store->drug_licence_no2, 'holder' => $store->licence_holder, 'upto' => $store->licence_valid_upto]);
    $people = collect($store->more_pharmacists ?? []);
    if ($store->pharmacist_name) $people->prepend(['id' => null, 'name' => $store->pharmacist_name, 'reg_no' => $store->pharmacist_reg_no, 'valid_upto' => $store->pharmacist_valid_upto, 'certificate' => $store->pharmacy_licence_doc]);
@endphp
<div class="grid lg:grid-cols-2 gap-5 items-stretch">
    <div class="{{ $box }}">
        <h2 class="font-display font-medium text-[17px]">Licences</h2>
        @forelse ($licences as $l)
            <div class="{{ $row }}">
                <div class="min-w-0 text-sm">
                    <p class="text-ink break-words">{{ implode(', ', array_filter([$l['no'] ?? null, $l['no2'] ?? null])) }}@if ($l['i'] === null)<span class="ml-2 text-xs text-bluetext">Current</span>@endif</p>
                    <p class="text-mute">{{ $l['holder'] ?? '' }}@if (!empty($l['upto'])) · till {{ $day($l['upto']) }} <span class="{{ $state($l['upto']) === 'Expired' ? 'text-danger' : 'text-success' }}">{{ $state($l['upto']) }}</span>@endif</p>
                </div>
                <div class="flex gap-2 shrink-0">
                    @if ($l['i'] === null && $store->drug_licence_doc)<button type="button" class="{{ $ico }}" data-modal-open="certModal" data-cert="{{ route('store.licences.picture', 'drug') }}" data-cert-title="Drug licence" aria-label="Show certificate" title="Show certificate"><x-icon name="view" /></button>@endif
                    @if ($l['i'] === null)
                        <a href="#licences" class="{{ $ico }}" aria-label="Edit" title="Edit"><x-icon name="edit-02" /></a>
                    @else
                        <button type="button" class="{{ $ico }}" data-modal-open="editLicence{{ $l['i'] }}" aria-label="Edit" title="Edit"><x-icon name="edit-02" /></button>
                        <form method="post" action="{{ route('store.licences.remove', $l['i']) }}" onsubmit="return confirm('Remove this licence from your website?')">@csrf @method('DELETE')<button type="submit" class="{{ $ico }} !text-danger" aria-label="Delete" title="Delete"><x-icon name="delete-02" /></button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-mute">No licence added yet.</p>
        @endforelse
    </div>
    <div class="{{ $box }}">
        <h2 class="font-display font-medium text-[17px]">Pharmacists</h2>
        @forelse ($people as $p)
            <div class="{{ $row }}">
                <div class="min-w-0 text-sm">
                    <p class="text-ink break-words">{{ $p['name'] }}@if ($p['id'] === null)<span class="ml-2 text-xs text-bluetext">Main</span>@endif</p>
                    <p class="text-mute break-words">{{ $p['reg_no'] }}@if (!empty($p['valid_upto'])) · till {{ $day($p['valid_upto']) }} <span class="{{ $state($p['valid_upto']) === 'Expired' ? 'text-danger' : 'text-success' }}">{{ $state($p['valid_upto']) }}</span>@endif</p>
                </div>
                <div class="flex gap-2 shrink-0">
                    @if (!empty($p['certificate']))<button type="button" class="{{ $ico }}" data-modal-open="certModal" data-cert="{{ route('store.licences.picture', $p['id'] === null ? 'pharmacy' : 'p-' . $p['id']) }}" data-cert-title="Pharmacist certificate" aria-label="Show certificate" title="Show certificate"><x-icon name="view" /></button>@endif
                    @if ($p['id'] === null)
                        <a href="#pharmacist" class="{{ $ico }}" aria-label="Edit" title="Edit"><x-icon name="edit-02" /></a>
                    @else
                        <button type="button" class="{{ $ico }}" data-modal-open="editPharmacist{{ $p['id'] }}" aria-label="Edit" title="Edit"><x-icon name="edit-02" /></button>
                        <form method="post" action="{{ route('store.pharmacists.remove', $p['id']) }}" onsubmit="return confirm('Remove this pharmacist from your website?')">@csrf @method('DELETE')<button type="submit" class="{{ $ico }} !text-danger" aria-label="Delete" title="Delete"><x-icon name="delete-02" /></button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-mute">No pharmacist added yet.</p>
        @endforelse
    </div>
</div>

@foreach (collect([null])->concat($licences->whereNotNull('i')) as $l)
    <x-modal :id="$l ? 'editLicence' . $l['i'] : 'addLicenceModal'" :title="$l ? 'Edit licence' : 'Add licence'" :footer="false">
        <form method="post" action="{{ $l ? route('store.licences.update', $l['i']) : route('store.licences.add') }}" class="grid sm:grid-cols-2 gap-4">
            @csrf @if ($l) @method('PUT') @endif
            <label class="{{ $lbl }}"><span>Licence number</span><input name="no" maxlength="40" required value="{{ $l['no'] ?? $l['no2'] ?? '' }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Form</span><select name="form" data-cs class="{{ $field }}">@foreach (['20', '21'] as $f)<option value="{{ $f }}" @selected($l && $f === (empty($l['no']) ? '21' : '20'))>Form {{ $f }}</option>@endforeach</select></label>
            <label class="{{ $lbl }} sm:col-span-2"><span>Licence holder</span><input name="holder" maxlength="120" required value="{{ $l['holder'] ?? $store->licence_holder }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Valid from (optional)</span><input name="from" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ $input($l['from'] ?? null) }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Valid until</span><input name="upto" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" autocomplete="off" required value="{{ $input($l['upto'] ?? null) }}" class="{{ $field }}"></label>
            <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper sm:col-span-2 justify-self-end">{{ $l ? 'Save' : 'Add licence' }}</button>
        </form>
    </x-modal>
@endforeach
@foreach (collect([null])->concat($people->whereNotNull('id')) as $p)
    <x-modal :id="$p ? 'editPharmacist' . $p['id'] : 'addPharmacistModal'" :title="$p ? 'Edit pharmacist' : 'Add pharmacist'" :footer="false">
        <form method="post" action="{{ $p ? route('store.pharmacists.update', $p['id']) : route('store.pharmacists.add') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
            @csrf @if ($p) @method('PUT') @endif
            <label class="{{ $lbl }}"><span>Name</span><input name="name" maxlength="120" required value="{{ $p['name'] ?? '' }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Registration number</span><input name="reg_no" maxlength="25" required value="{{ $p['reg_no'] ?? '' }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }} sm:col-span-2"><span>Qualification (optional)</span><select name="qualification" data-cs data-placeholder="Select" class="{{ $field }}"><option value="">Select</option>@foreach (\App\Models\Store::QUALIFICATIONS as $q)<option value="{{ $q }}" @selected(($p['qualification'] ?? null) === $q)>{{ $q }}</option>@endforeach</select></label>
            <label class="{{ $lbl }}"><span>Registered on (optional)</span><input name="reg_date" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ $input($p['reg_date'] ?? null) }}" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Valid until (optional)</span><input name="valid_upto" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ $input($p['valid_upto'] ?? null) }}" class="{{ $field }}"></label>
            <x-file-field name="photo" label="Photo" :hint="$p ? 'Choose only to replace it' : 'JPG, PNG or WebP · max 2 MB'" />
            <x-file-field name="certificate" label="Certificate" :hint="$p ? 'Choose only to replace it' : 'Optional'" />
            <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper sm:col-span-2 justify-self-end">{{ $p ? 'Save' : 'Add pharmacist' }}</button>
        </form>
    </x-modal>
@endforeach
