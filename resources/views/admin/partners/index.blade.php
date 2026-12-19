@extends('admin.partners.layout')
@section('title', 'Partner applications')
@section('content')
@php
    $pill = fn ($s) => match ($s) { 'approved' => 'bg-green-50 text-green-700', 'rejected' => 'bg-red-50 text-red-600', default => 'bg-lav text-bluetext' };
    $tabs = ['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
@endphp
<x-admin-card title="Partner applications" subtitle="Review IDs and approve or reject">
    <div class="flex gap-2 flex-wrap mb-4">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.partners.index', $key ? ['status' => $key] : []) }}"
               class="inline-flex items-center gap-2 min-h-[38px] px-4 rounded-full text-sm font-display font-bold {{ ($status ?? '') === $key ? 'bg-blue text-white' : 'border border-line bg-paper text-ink' }}">
                {{ $label }}@if ($key) <span class="opacity-70">{{ $counts[$key] ?? 0 }}</span>@endif
            </a>
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-mute text-xs uppercase"><tr>
                <th class="py-2 pr-3">Name</th><th class="pr-3">Mobile</th><th class="pr-3">Area</th><th class="pr-3">Range</th><th class="pr-3">ID</th><th class="pr-3">Status</th><th class="pr-3">Applied</th><th></th>
            </tr></thead>
            <tbody class="divide-y divide-line">
            @forelse ($partners as $p)
                <tr>
                    <td class="py-3 pr-3 font-semibold">{{ $p->name }}</td>
                    <td class="pr-3">{{ $p->mobile }}</td>
                    <td class="pr-3">{{ $p->district }}, {{ $p->state }}</td>
                    <td class="pr-3">{{ $p->km_range }} km</td>
                    <td class="pr-3">{{ $p->idTypeLabel() }}</td>
                    <td class="pr-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $pill($p->status) }}">{{ ucfirst($p->status) }}</span></td>
                    <td class="pr-3 text-mute">{{ $p->created_at->format('d M Y') }}</td>
                    <td><x-admin-button href="{{ route('admin.partners.show', $p) }}">View</x-admin-button></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-mute">Koi application nahi mili.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $partners->links() }}</div>
</x-admin-card>
@endsection
