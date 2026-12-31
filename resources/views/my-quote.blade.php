@extends('layouts.site')
@use('App\Support\Money')
@section('private', '1')
@section('title', 'Your Oceanova group quote')
@section('content')
<x-head-block :title="$quote->status === 'paid' ? 'Your group booking is confirmed' : 'Your group quote'">{{ $quote->message }}</x-head-block>
<section class="section white"><div class="receipt stack">
    <p><span class="status {{ $quote->status === 'paid' ? 'good' : 'wait' }}">{{ ['sent' => 'Ready to pay', 'paid' => 'Paid and confirmed', 'review' => 'Being checked by our team'][$quote->status] }}</span></p>
    <dl class="rows">
        <div><dt>Reference</dt><dd>{{ $quote->reference }}</dd></div>
        <div><dt>Name</dt><dd>{{ $quote->enquiry->contact_name }}</dd></div>
        <div><dt>Arrive</dt><dd>{{ $quote->starts_on->format('l j F Y') }}</dd></div>
        <div><dt>Leave</dt><dd>{{ $quote->ends_on->format('l j F Y') }}</dd></div>
        <div><dt>People</dt><dd>{{ $quote->enquiry->people }}</dd></div>
        @foreach ($quote->lines as $line)<div><dt>{{ $line['label'] }}@if ($line['quantity'] > 1), {{ $line['quantity'] }} × {{ Money::naira($line['unit_kobo']) }}@endif</dt><dd class="money">{{ Money::naira($line['quantity'] * $line['unit_kobo']) }}</dd></div>@endforeach
        @if ($quote->discount_kobo)<div><dt>Discount</dt><dd class="money">−{{ Money::naira($quote->discount_kobo) }}</dd></div>@endif
        <div><dt>Total</dt><dd class="money">{{ Money::naira($quote->total_kobo) }}</dd></div>
    </dl>
    @if ($payUrl)
        <p>This price is valid until {{ $quote->valid_until->format('j F Y') }}. Your dates are kept once we receive full payment.</p>
        <form class="form" method="post" action="{{ $payUrl }}">
            @csrf
            <x-field name="next_of_kin" label="Next of kin, name and phone" :value="$quote->next_of_kin" required />
            <x-field name="address" label="Your address" :value="$quote->address" autocomplete="street-address" required />
            <div><button class="btn btn-gold" type="submit">Pay {{ Money::naira($quote->total_kobo) }}</button></div>
        </form>
    @elseif ($quote->status === 'sent')
        <p>To accept this quote, please <a href="{{ config('oceanova.whatsapp') }}" rel="noopener">message us</a>.</p>
    @endif
</div></section>
@endsection
