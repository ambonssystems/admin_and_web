@extends('admin.partners.layout')
@section('title', 'Partner #' . $partner->id)
@section('content')
@php $ext = strtolower(pathinfo($partner->id_file_path, PATHINFO_EXTENSION)); @endphp
<div class="grid lg:grid-cols-2 gap-5">
    <x-admin-card title="{{ $partner->name }}" subtitle="Application #{{ $partner->id }} · {{ ucfirst($partner->status) }}">
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-mute">Mobile</dt><dd class="font-semibold">{{ $partner->mobile }}</dd>
            <dt class="text-mute">State</dt><dd class="font-semibold">{{ $partner->state }}</dd>
            <dt class="text-mute">District</dt><dd class="font-semibold">{{ $partner->district }}</dd>
            <dt class="text-mute">Range</dt><dd class="font-semibold">{{ $partner->km_range }} km</dd>
            <dt class="text-mute">ID type</dt><dd class="font-semibold">{{ $partner->idTypeLabel() }}</dd>
            <dt class="text-mute">Applied</dt><dd class="font-semibold">{{ $partner->created_at->format('d M Y, h:i A') }}</dd>
            @if ($partner->reviewed_at)
                <dt class="text-mute">Reviewed</dt><dd class="font-semibold">{{ $partner->reviewed_at->format('d M Y, h:i A') }}</dd>
            @endif
            @if ($partner->admin_note)
                <dt class="text-mute">Note</dt><dd class="font-semibold">{{ $partner->admin_note }}</dd>
            @endif
        </dl>

        <form method="POST" class="mt-6 grid gap-3 border-t border-line pt-5">
            @csrf
            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Admin note (optional)</span>
                <textarea name="admin_note" rows="2" maxlength="1000" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink">{{ old('admin_note', $partner->admin_note) }}</textarea></label>
            <div class="flex gap-2 flex-wrap">
                <x-admin-button type="submit" variant="primary" formaction="{{ route('admin.partners.decide', [$partner, 'approve']) }}">Approve</x-admin-button>
                <x-admin-button type="submit" variant="danger" formaction="{{ route('admin.partners.decide', [$partner, 'reject']) }}">Reject</x-admin-button>
                <x-admin-button href="{{ route('admin.partners.index') }}">Back</x-admin-button>
            </div>
        </form>
    </x-admin-card>

    <x-admin-card title="ID document" subtitle="Private file — only visible to logged-in admin">
        @if ($ext === 'pdf')
            <iframe src="{{ route('admin.partners.id', $partner) }}" class="w-full h-[480px] rounded-xl border border-line"></iframe>
        @else
            <img src="{{ route('admin.partners.id', $partner) }}" alt="ID document" class="w-full rounded-xl border border-line">
        @endif
        <div class="mt-3"><x-admin-button href="{{ route('admin.partners.id', $partner) }}" target="_blank">Open in new tab</x-admin-button></div>
    </x-admin-card>
</div>
@endsection
