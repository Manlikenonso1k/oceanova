@extends('layouts.site')
@section('private', '1')
@section('title', 'Your Oceanova membership')
@section('content')
<x-head-block title="Your membership"></x-head-block>
<section class="section white"><div class="receipt stack">
    <p><span class="status {{ $member->isValid() ? 'good' : 'bad' }}">{{ $member->isValid() ? 'Active' : ($member->status === 'suspended' ? 'Suspended' : ($member->ends_on ? 'Ended' : 'Not started')) }}</span></p>
    <dl class="rows">
        <div><dt>Member number</dt><dd>{{ $member->number }}</dd></div>
        <div><dt>Name</dt><dd>{{ $member->name }}</dd></div>
        <div><dt>Membership</dt><dd>{{ $member->plan->name }}</dd></div>
        <div><dt>Valid until</dt><dd>{{ $member->ends_on?->format('j F Y') ?? 'Starts when payment arrives' }}</dd></div>
        <div><dt>Visits left this month</dt><dd>{{ $member->visitsLeft() ?? 'Unlimited' }}</dd></div>
        <div><dt>Entrance card</dt><dd>{{ $member->card_uid ? 'Linked' : 'Collect it at the front desk' }}</dd></div>
    </dl>
    <p>Use your member number and email when you book online. In the restaurant, show your card or your number.</p>
    <div class="actions"><a class="btn btn-gold" href="{{ route('rooms') }}#book">Book a room</a> <a class="btn btn-line" href="{{ route('tents') }}#book">Book a tent</a></div>
</div></section>
@endsection
