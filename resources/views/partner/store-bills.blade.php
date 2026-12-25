@extends('partner.panel')
@section('title', 'Bills')
@section('content')
@php $card = 'rounded-[24px] border border-line bg-paper p-6'; @endphp
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Bills</h1><p class="text-mute text-[15px]">Every bill made at the counter.</p></div>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (['Bills today' => $count, 'Sales today' => '₹' . number_format($sales), 'Average bill' => '₹' . number_format($count ? $sales / $count : 0)] as $label => $value)
            <div class="{{ $card }}"><p class="text-sm text-mute">{{ $label }}</p><p class="font-display font-semibold text-[28px]">{{ $value }}</p></div>
        @endforeach
    </div>
    <div class="{{ $card }} grid gap-3">
        @if ($bills->total())
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead><tr class="text-mute">@foreach (['Bill no.', 'Time', 'Customer', 'Items', 'Paid by', 'Amount', ''] as $h)<th class="font-medium py-2 pr-4">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($bills as $b)
                        <tr class="border-t border-line"><td class="py-3 pr-4 text-ink">{{ $b->number() }}</td><td class="pr-4">{{ $b->created_at->timezone('Asia/Kolkata')->format('j M, g:i a') }}</td><td class="pr-4">{{ $b->customer ?: 'Walk-in' }}</td><td class="pr-4">{{ count($b->lines) }}</td><td class="pr-4">{{ $b->pay }}</td><td class="pr-4">₹{{ number_format($b->total) }}</td><td><a href="{{ route('store.bills.show', $b->id) }}" data-bill class="btn !min-h-[38px] text-sm border border-line bg-paper text-ink hover:border-blue">View</a></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $bills->links() }}
        @else
            <p class="text-sm text-mute">No bills yet.</p>
        @endif
    </div>
</div>
@include('partials.bill-popup')
@endsection
