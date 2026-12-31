@extends('layouts.site')
@use('App\Support\Money')
@section('private', '1')
@section('title', 'Your Oceanova booking')
@section('content')
@php
    $room = $type === 'room';
    [$word, $tone, $text] = match (true) {
        $booking->status === 'confirmed' => ['Confirmed', 'good', 'We look forward to seeing you.'],
        $payUrl !== null => ['Waiting for payment', 'wait', 'We are keeping these dates for you until '.$booking->hold_expires_at->timezone(config('oceanova.timezone'))->format('g:ia').'.'],
        $booking->status === 'pending' => ['Waiting for our answer', 'wait', 'This booking is not confirmed yet. We will contact you.'],
        $booking->status === 'review' => ['Being checked', 'wait', 'Our team is checking this booking and will contact you.'],
        $booking->status === 'rejected' => ['Not accepted', 'bad', $booking->rejection_reason],
        $booking->status === 'cancelled' => ['Cancelled', 'bad', $booking->rejection_reason],
        default => ['Time ran out', 'bad', 'The dates are free again. If you have paid, we will still receive it and contact you.'],
    };
@endphp
<x-head-block :title="$booking->status === 'confirmed' ? 'Your booking is confirmed' : 'Your booking'"></x-head-block>
<section class="section white"><div class="receipt stack">
    <p><span class="status {{ $tone }}">{{ $word }}</span></p>
    <p class="lead">{{ $text }}</p>
    <dl class="rows">
        <div><dt>Reference</dt><dd>{{ $booking->reference }}</dd></div>
        <div><dt>{{ $room ? 'Room' : 'Tent' }}</dt><dd>{{ $booking->itemName() }}</dd></div>
        <div><dt>{{ $room ? 'Check in' : 'First day' }}</dt><dd>{{ $booking->starts_on->format('l j F Y') }}</dd></div>
        <div><dt>{{ $room ? 'Check out' : 'Last day' }}</dt><dd>{{ ($room ? $booking->ends_on : $booking->ends_on->copy()->subDay())->format('l j F Y') }}</dd></div>
        <div><dt>{{ $room ? 'Guests' : 'People' }}</dt><dd>{{ $booking->guests }}</dd></div>
        @foreach ($booking->lines ?? [] as $line)<div><dt>{{ $line['label'] }}@if ($line['quantity'] > 1), {{ $line['quantity'] }} × {{ Money::naira($line['unit_kobo']) }}@endif</dt><dd class="money">{{ Money::naira($line['total_kobo']) }}</dd></div>@endforeach
        @if ($booking->discount_kobo)<div><dt>{{ $booking->discount_label }}</dt><dd class="money">−{{ Money::naira($booking->discount_kobo) }}</dd></div>@endif
        @if ($booking->total_kobo)<div><dt>Total{{ $booking->payment_status === 'paid' ? ', paid' : '' }}</dt><dd class="money">{{ Money::naira($booking->total_kobo) }}</dd></div>@endif
    </dl>
    <div class="actions">
        @if ($payUrl)<form method="post" action="{{ $payUrl }}">@csrf <button class="btn btn-gold" type="submit">Pay {{ Money::naira($booking->total_kobo) }}</button></form>@endif
        @if ($booking->status === 'expired')<a class="btn btn-gold" href="{{ route($room ? 'rooms' : 'tents') }}#book">Book again</a>@endif
        @if ($booking->status === 'confirmed')<button class="btn" type="button" onclick="print()">Print or save</button>@endif
        <a class="btn btn-line" href="{{ config('oceanova.whatsapp') }}" rel="noopener">Ask a question</a>
    </div>
</div></section>
@endsection
