@extends('layouts.site')
@section('title', 'Book a table at Oceanova restaurant, Lagos')
@section('image', 'images/site/dining-room.webp')
@section('content')
<x-head-block title="Book a table">Choose a table inside or outside. We will email you to confirm it.</x-head-block>
<section class="section white split split-wide">
    <form class="form" method="post" action="{{ route('booking.store') }}">
        @csrf
        <div class="fields">
            <x-field name="full_name" label="Your name" autocomplete="name" required />
            <x-field name="tel" label="WhatsApp number" type="tel" autocomplete="tel" required />
            <x-field class="full" name="email" label="Email" type="email" autocomplete="email" required />
            <x-field name="signin" label="Date" type="date" :min="\App\Support\LagosClock::today()" required />
            <x-field name="signout" label="Time" type="time" required />
            <x-field class="full" name="noofv" label="Table" :options="array_combine(config('oceanova.tables'), config('oceanova.tables'))" hint="Your table is kept for two hours." required />
        </div>
        <div><button class="btn btn-gold" type="submit">Ask for this table</button></div>
        <p>For a room or a tent, use <a href="{{ route('rooms') }}">room booking</a> or <a href="{{ route('tents') }}">tent booking</a>.</p>
    </form>
    <img src="{{ asset('images/site/dining-room.webp') }}" width="1000" height="1333" alt="The Oceanova dining room in the evening">
</section>
@endsection
