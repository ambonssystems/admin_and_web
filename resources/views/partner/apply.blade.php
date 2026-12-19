@extends('partner.layout')
@section('title', 'Become a Partner')
@section('content')
@php
    $states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'];
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none';
@endphp
<div class="rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm">
    <h1 class="font-display font-extrabold text-[30px] leading-tight">Become a partner</h1>
    <p class="text-mute mt-1 mb-6 text-[15px]">Apni details bhariye. Hamari team ID check karke approve karegi.</p>

    @if ($errors->any())
        <div class="mb-4 text-sm font-semibold text-red-600 bg-red-50 rounded-xl px-3 py-2">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('partner.store') }}" enctype="multipart/form-data" class="grid gap-4">
        @csrf
        <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>Full name</span>
            <input name="name" value="{{ old('name') }}" required maxlength="120" class="{{ $field }}"></label>
        <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>Mobile number</span>
            <input name="mobile" value="{{ old('mobile') }}" required inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" placeholder="10-digit mobile" class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>State</span>
                <select name="state" required class="{{ $field }}">
                    <option value="">Select state</option>
                    @foreach ($states as $s)<option value="{{ $s }}" @selected(old('state') === $s)>{{ $s }}</option>@endforeach
                </select></label>
            <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>District</span>
                <input name="district" value="{{ old('district') }}" required maxlength="80" class="{{ $field }}"></label>
        </div>
        <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>Kitne km tak cover kar sakte hain?</span>
            <input type="number" name="km_range" value="{{ old('km_range') }}" required min="1" max="1000" placeholder="e.g. 25" class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>ID type</span>
                <select name="id_type" required class="{{ $field }}">
                    <option value="aadhaar" @selected(old('id_type') === 'aadhaar')>Aadhaar</option>
                    <option value="driving_licence" @selected(old('id_type') === 'driving_licence')>Driving Licence</option>
                </select></label>
            <label class="grid gap-1.5 text-sm font-semibold text-mute"><span>Upload ID (JPG, PNG, PDF · max 5 MB)</span>
                <input type="file" name="id_file" required accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }} pt-2.5 text-sm"></label>
        </div>
        <p class="text-xs text-mute">Aapki ID private store hoti hai; sirf Ambons admin dekh sakta hai.</p>
        <button type="submit" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-white font-display font-bold text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Submit application</button>
    </form>
</div>
@endsection
