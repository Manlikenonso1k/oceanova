@extends('layouts.site')
@use('App\Support\Money')
@section('title', 'Event tents for up to 1,000 people at Oceanova, Lagos')
@section('description', 'Two event tents and a beachfront at Okun-Ajah, Lagos, for weddings, parties and conferences. See free dates and book online.')
@section('image', 'images/site/tour-restaurant.webp')
@section('content')
@php $pictures = ['restaurant-tent' => 'tour-restaurant', 'lounge-tent' => 'tour-lounge', 'both-tents' => 'tour-both', 'both-tents-and-beachfront' => 'tour-beachfront']; @endphp
<x-head-block title="Tents and beachfront">One tent, or both with the beachfront.@if ($off = \App\Models\MembershipPlan::discountText('tent_discount')) Members get {{ $off }} off every option.@endif</x-head-block>
<section class="section offers">
    @foreach ($spaces as $space)
        <article class="offer-item">
            <figure>
                <img src="{{ $space->image ? Storage::disk('public')->url($space->image) : asset('images/site/'.($pictures[$space->slug] ?? 'tour-restaurant').'.webp') }}" width="1600" height="1000" alt="{{ $space->name }}" @if ($loop->index) loading="lazy" @endif>
                @unless ($space->image)<figcaption class="caption">Artist's impression</figcaption>@endunless
            </figure>
            <div>
                <h2>{{ $space->name }}</h2>
                <p class="lead money">{{ Money::naira($space->price_kobo) }}@if ($space->price_kobo) a day @endif</p>
                <p style="margin-top:1rem">{{ $space->description }}</p>
                @if ($space->capacity)<p class="soft" style="margin-top:.6rem">Up to {{ number_format($space->capacity) }} people.</p>@endif
                <p class="actions"><a class="btn" href="#book" data-choose="{{ $space->slug }}" data-field="#f-space">Choose a date</a></p>
            </div>
        </article>
    @endforeach
</section>
@if ($packages->isNotEmpty())
<section class="section dark split">
    <div><h2>Food for your guests</h2><p class="lead" style="margin-top:1.4rem">Add a package when you book. The price is for each person.</p></div>
    <dl class="rows">
        @foreach ($packages as $package)
            <div><dt>{{ $package->name }}<br><span class="soft">{{ $package->description }}</span></dt><dd class="money">{{ Money::naira($package->price_kobo) }}</dd></div>
        @endforeach
    </dl>
</section>
@endif
<section class="section white" id="book">
    <h2>Book a tent</h2>
    <p>Need rooms as well? <a href="{{ route('groups') }}">Ask for one price for everything</a>.</p>
    <form class="split split-wide wide" method="post" action="{{ route('tents.store') }}" data-booking="tent" data-price-url="{{ route('price.tent') }}">
        @csrf
        <div class="fields">
            <x-field class="full" name="space" label="Tent" :options="$spaces->pluck('name', 'slug')" :value="request('space')" required />
            <x-field name="starts_on" label="First day" type="date" :min="\App\Support\LagosClock::today()" required />
            <x-field name="days" label="Number of days" type="number" min="1" max="14" value="1" required />
            <x-field name="guests" label="People" type="number" min="1" max="5000" value="100" required />
            <x-field name="event_type" label="Event" :options="\App\Models\GroupEnquiry::EVENT_TYPES" value="party" required />
            <x-field class="full" name="food" label="Food package" :options="$packages->mapWithKeys(fn ($p) => [$p->slug => $p->name.', '.Money::naira($p->price_kobo).' each'])"><option value="">No food package</option></x-field>
            @include('partials.guest-fields')
        </div>
        <div class="side">
            <div class="calendar" data-calendar="{{ url('/calendar/tent') }}"></div>
            <div class="price-box" data-price aria-live="polite"><p class="soft">Choose a date to see the price.</p></div>
            <button class="btn btn-gold" type="submit" style="width:100%;margin-top:1.3rem">{{ $payOnline ? 'Continue to payment' : 'Send booking request' }}</button>
            <p class="caption">{{ $payOnline ? 'We keep your date while you pay.' : 'We will contact you to confirm and take payment.' }}</p>
        </div>
    </form>
</section>
@endsection
