@extends('layouts.site')
@use('App\Support\Money')
@section('body', 'has-tour')
@section('content')
@php
    $stops = [
        [0, .085, 'tour-dawn', 'h1', 'Wake up beside the sea', 'Rooms, two event tents and a restaurant on the beach at Okun-Ajah, Lagos.', null, null],
        [.16, .27, 'tour-pool', 'h2', 'Step off the sand, into the pool', 'House guests swim, and breakfast runs from 7am to 10am.', null, null],
        [.3, .385, 'tour-bedroom', 'h2', 'Sleep with the doors open', 'Single rooms, one bedroom flats and two bedroom flats.', 'rooms', 'Check room dates'],
        [.42, .505, 'tour-path', 'h2', 'Follow the palms to the party', 'The tents are a short walk from your room.', null, null],
        [.545, .625, 'tour-restaurant', 'h2', 'The Restaurant Tent', 'Up to 500 people for a dinner, a conference or a reception.', 'tents', 'Check tent dates'],
        [.665, .745, 'tour-lounge', 'h2', 'The Lounge Tent', 'Low seats, a long bar and up to 500 of your friends.', 'tents', 'Check tent dates'],
        [.81, .9, 'tour-sunset', 'h2', 'Stay for the sunset', 'Take both tents and the beachfront for a wedding by the water.', 'groups', 'Plan an event'],
        [.965, 1, 'tour-night', 'h2', 'When would you like to come?', 'Pick your dates and book online.', 'rooms', 'Check dates'],
    ];
    $pictures = ['single-room' => 'tour-bedroom', 'one-bedroom-flat' => 'tour-terrace', 'two-bedroom-flat' => 'tour-rooms'];
@endphp

<section class="tour" data-tour aria-label="A flight through Oceanova">
    <div class="tour-stage">
        <canvas aria-hidden="true"></canvas>
        @foreach ($stops as $i => [$from, $to, $image, $tag, $title, $text, $link, $button])
            <div class="chapter" data-from="{{ $from }}" data-to="{{ $to }}">
                <img src="{{ asset("images/site/$image.webp") }}" width="1600" height="1000" alt="" @if ($i) loading="lazy" @else fetchpriority="high" @endif>
                <div class="chapter-text">
                    <{{ $tag }}>{{ $title }}</{{ $tag }}>
                    <p>{{ $text }}</p>
                    @if ($link)<a class="btn btn-gold" href="{{ route($link) }}#book">{{ $button }}</a>@endif
                </div>
            </div>
        @endforeach
        <p class="tour-note">Artist's impression</p>
        <div class="tour-controls">
            <button class="btn btn-gold" type="button" data-play aria-pressed="false">Take the tour</button>
            <div class="hour">
                <label class="sr" for="hour">Time of day</label>
                <input id="hour" type="range" min="5" max="22" step="0.05" value="6" data-hour>
                <output for="hour" data-clock>6:00am</output>
            </div>
        </div>
    </div>
</section>

<section class="section split split-wide" data-after-tour>
    <h2>Swim before breakfast, then dance under a tent at night.</h2>
    <p class="lead">Oceanova began as a fine dining restaurant in Okun-Ajah. Now you can sleep here, bring your whole team, or take over the beachfront for a wedding.</p>
</section>

<section class="section white" id="rooms">
    <h2>Rooms and flats</h2>
    <div class="split split-wide wide" data-switch>
        <div class="media">
            @foreach ($types as $type)
                <figure data-panel="{{ $type->slug }}" @if (! $loop->first) hidden @endif>
                    <img src="{{ $type->image ? Storage::disk('public')->url($type->image) : asset('images/site/'.($pictures[$type->slug] ?? 'tour-pool').'.webp') }}" width="1600" height="1000" loading="lazy" alt="{{ $type->name }}">
                    @unless ($type->image)<figcaption class="caption">Artist's impression</figcaption>@endunless
                </figure>
            @endforeach
        </div>
        <div class="switch">
            @foreach ($types as $type)
                <button type="button" data-show="{{ $type->slug }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span>{{ $type->name }}</span><span class="money">{{ Money::naira($type->price_kobo) }}@if ($type->price_kobo) a night @endif</span></button>
                <div class="detail" data-panel="{{ $type->slug }}" @if (! $loop->first) hidden @endif>
                    <p>{{ $type->description }}</p>
                    <p class="soft">Sleeps {{ $type->capacity }}. {{ implode('. ', $type->features ?? []) }}.</p>
                    <p class="actions"><a class="btn" href="{{ route('rooms', ['room' => $type->slug]) }}#book">Choose dates</a></p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section dark">
    <div class="split">
        <div>
            <h2>Two tents, for 20 guests or 1,000</h2>
            <p class="lead" style="margin-top:1.4rem">Book one tent, or join both and carry on to the sand.@if ($off = \App\Models\MembershipPlan::discountText('tent_discount')) Members get {{ $off }} off.@endif</p>
            <p class="actions"><a class="btn btn-gold" href="{{ route('tents') }}#book">Check tent dates</a> <a class="btn btn-line" href="{{ route('groups') }}">Ask for a group price</a></p>
        </div>
        <dl class="rows">
            @foreach ($spaces as $space)
                <div><dt>{{ $space->name }}@if ($space->capacity)<br><span class="soft">up to {{ number_format($space->capacity) }} people</span>@endif</dt><dd class="money">{{ Money::naira($space->price_kobo) }}@if ($space->price_kobo) a day @endif</dd></div>
            @endforeach
        </dl>
    </div>
    <figure class="wide" style="margin-top:3.5rem">
        <img src="{{ asset('images/site/tour-beachfront.webp') }}" width="1600" height="1000" loading="lazy" alt="Rows of white chairs facing the sea at sunset" style="width:100%;aspect-ratio:21/9;object-fit:cover">
        <figcaption class="caption">The beachfront set for a wedding. Artist's impression.</figcaption>
    </figure>
</section>

<section class="section">
    <div class="split split-wide">
        <h2>Jollof, lobster and a very good waffle</h2>
        <div>
            <p class="lead">Nigerian soups and swallow, a seafood grill, pasta, and a bar that takes its cocktails seriously.</p>
            <p class="actions"><a class="btn" href="{{ route('menu') }}">See the menu</a> <a class="btn btn-line" href="{{ route('reservation') }}">Book a table</a></p>
        </div>
    </div>
    <div class="photos wide" style="margin-top:3rem">
        @foreach (['bar' => 'A barman behind the Oceanova bar', 'platter' => 'Grilled fish with vegetables and yam fries', 'waffles' => 'Waffles with strawberries, grapes and eggs', 'swallow' => 'Swallow with soups in blue and white bowls', 'breakfast' => 'Pasta with eggs, bread rolls and fruit'] as $image => $alt)
            <img src="{{ asset("images/site/$image.webp") }}" width="800" height="800" loading="lazy" alt="{{ $alt }}">
        @endforeach
    </div>
</section>

<section class="section dark">
    <h2>Members pay less, every visit</h2>
    <div class="wide">@include('partials.tiers', ['plans' => $plans])</div>
</section>

<section class="section white">
    <h2>Find your way around</h2>
    <div class="wide">@include('partials.site-map')</div>
</section>

<section class="section white" style="padding-top:0">
    <div class="split split-narrow">
        <div class="stack">
            <h2>Getting here</h2>
            <p>{{ config('oceanova.address') }}</p>
            <p><a href="https://www.google.com/maps/dir/?api=1&amp;destination=Oceanova+restaurant+Okun-Ajah+Lagos" rel="noopener">Get directions</a></p>
            <p><a href="tel:{{ config('oceanova.phone') }}">Call {{ config('oceanova.phone') }}</a></p>
        </div>
        @include('partials.map')
    </div>
</section>

<section class="section" style="padding-top:var(--gap)">
    <h2>When would you like to come?</h2>
    <form class="bar wide" action="{{ route('rooms') }}#book" method="get">
        <x-field name="starts_on" label="Check in" type="date" :min="$today" required />
        <x-field name="ends_on" label="Check out" type="date" :min="$today" required />
        <x-field name="room" label="Room" :options="$types->pluck('name', 'slug')" />
        <x-field name="guests" label="Guests" type="number" min="1" max="20" value="2" />
        <button class="btn" type="submit">Check dates</button>
    </form>
</section>
@endsection
