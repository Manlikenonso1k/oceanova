@extends('layouts.site')
@use('App\Support\Money')
@section('title', 'Rooms and flats at Oceanova, Lagos')
@section('description', 'Single rooms, one bedroom flats and two bedroom flats by the beach at Okun-Ajah, Lagos. See free dates and book online.')
@section('content')
@php $pictures = ['single-room' => 'tour-bedroom', 'one-bedroom-flat' => 'tour-terrace', 'two-bedroom-flat' => 'tour-rooms']; @endphp
<x-head-block title="Rooms and flats">Breakfast is from 7am to 10am, and house guests can swim.</x-head-block>
<section class="section offers">
    @foreach ($types as $type)
        <article class="offer-item">
            <figure>
                <img src="{{ $type->image ? Storage::disk('public')->url($type->image) : asset('images/site/'.($pictures[$type->slug] ?? 'tour-pool').'.webp') }}" width="1600" height="1000" alt="{{ $type->name }}" @if ($loop->index) loading="lazy" @endif>
                @unless ($type->image)<figcaption class="caption">Artist's impression</figcaption>@endunless
            </figure>
            <div>
                <h2>{{ $type->name }}</h2>
                <p class="lead money">{{ Money::naira($type->price_kobo) }}@if ($type->price_kobo) a night @endif</p>
                <p style="margin-top:1rem">{{ $type->description }}</p>
                <p class="soft" style="margin-top:.6rem">Sleeps {{ $type->capacity }}. {{ implode('. ', $type->features ?? []) }}.</p>
                <p class="actions"><a class="btn" href="#book" data-choose="{{ $type->slug }}" data-field="#f-room">Choose dates</a></p>
            </div>
        </article>
    @endforeach
</section>
<section class="section white" id="book">
    <h2>Book a room</h2>
    <form class="split split-wide wide" method="post" action="{{ route('rooms.store') }}" data-booking="room" data-price-url="{{ route('price.room') }}">
        @csrf
        <div class="fields">
            <x-field class="full" name="room" label="Room" :options="$types->pluck('name', 'slug')" :value="request('room')" required />
            <x-field name="starts_on" label="Check in" type="date" :min="\App\Support\LagosClock::today()" :value="request('starts_on')" required />
            <x-field name="ends_on" label="Check out" type="date" :min="\App\Support\LagosClock::today()" :value="request('ends_on')" required />
            <x-field class="full" name="guests" label="Guests" type="number" min="1" max="20" :value="request('guests', 2)" required />
            @include('partials.guest-fields')
        </div>
        <div class="side">
            <div class="calendar" data-calendar="{{ url('/calendar/room') }}"></div>
            <div class="price-box" data-price aria-live="polite"><p class="soft">Choose your dates to see the price.</p></div>
            <button class="btn btn-gold" type="submit" style="width:100%;margin-top:1.3rem">{{ $payOnline ? 'Continue to payment' : 'Send booking request' }}</button>
            <p class="caption">{{ $payOnline ? 'We keep your dates while you pay.' : 'We will contact you to confirm and take payment.' }}</p>
        </div>
    </form>
</section>
@endsection
