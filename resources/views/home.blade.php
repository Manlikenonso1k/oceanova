@extends('layouts.site')
@use('App\Support\Money')
@section('body', 'has-tour')
@section('content')
@php
    $pictures = ['single-room' => 'tour-bedroom', 'one-bedroom-flat' => 'tour-terrace', 'two-bedroom-flat' => 'tour-rooms'];
    $tentOffer = \App\Models\MembershipPlan::discountText('tent_discount');
    $pins = [
        ['Rooms and flats', '0,6.6,-6', route('rooms')],
        ['Pool', '0,.6,7', route('rooms')],
        ['Restaurant Tent', '40,8,-25', route('tents', ['space' => 'restaurant-tent'])],
        ['Lounge Tent', '40,6,0', route('tents', ['space' => 'lounge-tent'])],
        ['Beachfront', '34,1.6,27', route('tents', ['space' => 'both-tents-and-beachfront'])],
        ['Jetty', '9,1.2,38', route('groups')],
    ];
@endphp

<section class="hero">
    <div class="hero-pictures" data-slides>
        @foreach (['tour-dawn', 'tour-pool', 'tour-sunset', 'tour-lounge'] as $picture)
            <img src="{{ asset("images/site/$picture.webp") }}" width="1600" height="1000" alt="" class="{{ $loop->first ? 'is-on' : '' }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
        @endforeach
    </div>
    <h1>Oceanova</h1>
    <div class="hero-line">
        <p class="lead">Rooms, two event tents and a restaurant on the beach at Okun-Ajah, Lagos.</p>
        <button class="hero-pause" type="button" data-pause hidden>Pause pictures</button>
    </div>
    <form class="bar stay" action="{{ route('rooms') }}#book" method="get" aria-label="Check room dates">
        <x-field name="starts_on" label="Check in" type="date" :min="$today" required />
        <x-field name="ends_on" label="Check out" type="date" :min="$today" required />
        <x-field name="room" label="Room" :options="$types->pluck('name', 'slug')" />
        <x-field name="guests" label="Guests" type="number" min="1" max="20" value="2" />
        <button class="btn" type="submit">Check dates</button>
    </form>
</section>

<section class="section split" data-after-tour>
    <div class="stack">
        <h2>It began with <em>dinner by the sea.</em></h2>
        <p class="lead">Oceanova opened as a fine dining restaurant in Okun-Ajah. Now you can sleep here, bring your whole team, or take over the beachfront for a wedding.</p>
        <p class="actions"><a class="btn btn-line" href="{{ route('about') }}">Read our story</a></p>
    </div>
    <img src="{{ asset('images/site/dining-room.webp') }}" width="1000" height="1333" loading="lazy" alt="The Oceanova dining room in the evening" style="aspect-ratio:5/4;object-fit:cover;width:100%">
</section>

<section class="section sand">
    <h2>Wake up <em>near the water.</em></h2>
    <div class="cards wide" tabindex="0" role="group" aria-label="Rooms and flats">
        @foreach ($types as $type)
            <article class="card">
                <img src="{{ $type->image ? Storage::disk('public')->url($type->image) : asset('images/site/'.($pictures[$type->slug] ?? 'tour-pool').'.webp') }}" width="1600" height="1000" loading="lazy" alt="{{ $type->name }}{{ $type->image ? '' : ', artist\'s impression' }}">
                <div>
                    <h3>{{ $type->name }}</h3>
                    <p>{{ $type->description }}</p>
                    <p class="soft">Sleeps {{ $type->capacity }}. {{ implode('. ', $type->features ?? []) }}.</p>
                    <p class="actions"><span class="money">{{ Money::naira($type->price_kobo) }}@if ($type->price_kobo) a night @endif</span> <a class="btn" href="{{ route('rooms', ['room' => $type->slug]) }}#book">Choose dates</a></p>
                </div>
            </article>
        @endforeach
    </div>
    <p class="caption">Room pictures are artist's impressions.</p>
</section>

<svg class="wave sand" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 48c190-52 350 34 610 10s380-54 830 4v28H0Z" fill="#0f2f38" opacity=".45"/><path d="M0 62c230-38 420 24 700 6s460-34 740 2v20H0Z" fill="#0f2f38"/></svg>
<section class="section dark" style="padding-top:clamp(2rem,5vw,4rem)" data-map>
    <div class="split split-wide">
        <h2>Look around <em>before you arrive.</em></h2>
        <p class="lead"><span class="live-only">Turn the resort with your finger or mouse.</span> Choose a name to see dates and prices.</p>
    </div>
    <div class="map-stage wide" style="margin-top:2.5rem">
        <canvas aria-hidden="true"></canvas>
        <div class="pins">
            @foreach ($pins as [$name, $at, $link])<a class="pin" href="{{ $link }}" data-at="{{ $at }}"><b>{{ $name }}</b></a>@endforeach
        </div>
    </div>
    <div class="map-tools">
        <button class="btn btn-gold" type="button" data-night aria-pressed="false">See it at night</button>
        <button class="btn btn-line" type="button" data-do="left" aria-label="Turn left">←</button>
        <button class="btn btn-line" type="button" data-do="right" aria-label="Turn right">→</button>
        <button class="btn btn-line" type="button" data-do="in" aria-label="Move closer">+</button>
        <button class="btn btn-line" type="button" data-do="out" aria-label="Move back">−</button>
    </div>
    <p class="caption">Artist's impression, not to scale.</p>
</section>

<section class="section dark" style="padding-top:0">
    <div class="split">
        <img src="{{ asset('images/site/tour-restaurant.webp') }}" width="1600" height="1000" loading="lazy" alt="Dinner tables in the Restaurant Tent, artist's impression" style="width:100%;aspect-ratio:5/4;object-fit:cover">
        <div>
            <h2>Two tents, <em>up to 1,000 guests.</em></h2>
            <p class="lead" style="margin:1.4rem 0">Book one, or join both and carry on to the sand.@if ($tentOffer) Members get {{ $tentOffer }} off.@endif</p>
            <dl class="rows">
                @foreach ($spaces as $space)<div><dt>{{ $space->name }}</dt><dd class="money">{{ Money::naira($space->price_kobo) }}@if ($space->price_kobo) a day @endif</dd></div>@endforeach
            </dl>
            <p class="actions"><a class="btn btn-gold" href="{{ route('tents') }}#book">Check tent dates</a> <a class="btn btn-line" href="{{ route('groups') }}">Ask for a group price</a></p>
        </div>
    </div>
</section>
<svg class="wave dark" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 48c190-52 350 34 610 10s380-54 830 4v28H0Z" fill="#f7f3ea" opacity=".4"/><path d="M0 62c230-38 420 24 700 6s460-34 740 2v20H0Z" fill="#f7f3ea"/></svg>

<section class="section">
    <div class="split split-wide">
        <h2>Jollof, lobster and <em>a very good waffle.</em></h2>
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

<section class="section sand">
    <h2>Members pay less, <em>every visit.</em></h2>
    <div class="wide">@include('partials.tiers', ['plans' => $plans])</div>
</section>

<section class="section white split split-narrow">
    <div class="stack">
        <h2>Getting <em>here</em></h2>
        <p>{{ config('oceanova.address') }}</p>
        <p><a href="https://www.google.com/maps/dir/?api=1&amp;destination=Oceanova+restaurant+Okun-Ajah+Lagos" rel="noopener">Get directions</a></p>
        <p><a href="tel:{{ config('oceanova.phone') }}">Call {{ config('oceanova.phone') }}</a></p>
    </div>
    @include('partials.map')
</section>

<section class="section dark closing">
    <h2>The tide is in. <em>Come and stay.</em></h2>
    <p class="actions"><a class="btn btn-gold" href="{{ route('rooms') }}#book">Check room dates</a> <a class="btn btn-line" href="{{ route('tents') }}#book">Check tent dates</a></p>
</section>
@endsection
