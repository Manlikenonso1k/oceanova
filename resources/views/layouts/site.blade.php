@php
    $links = ['rooms' => 'Rooms', 'tents' => 'Tents', 'groups' => 'Groups', 'menu' => 'Restaurant', 'membership' => 'Membership', 'contact' => 'Contact'];
    $offer = \App\Models\Promotion::query()->running()->where('show_on_site', true)->orderByDesc('percent')->first();
    $picture = asset($__env->yieldContent('image', 'images/site/tour-pool.webp'));
@endphp
<!DOCTYPE html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Oceanova Beach Resort and Restaurant, Lagos')</title>
    <meta name="description" content="@yield('description', 'Rooms, two event tents, a restaurant and bar by the beach at Okun-Ajah, Lagos. Check dates and book online.')">
    @hasSection('private')
        <meta name="robots" content="noindex">
        <meta name="referrer" content="no-referrer">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:title" content="@yield('title', 'Oceanova Beach Resort and Restaurant, Lagos')">
        <meta property="og:image" content="{{ $picture }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <meta name="theme-color" content="#0f2f38">
    <link rel="icon" type="image/png" href="{{ asset('oceanova-fav-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('oceanova-fav-icon.png') }}">
    @vite(['resources/css/site.css', 'resources/css/shore.css', 'resources/js/site.js'])
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => ['Resort', 'Restaurant'], 'name' => 'Oceanova Beach Resort and Restaurant', 'url' => url('/'),
        'telephone' => config('oceanova.phone'), 'email' => config('oceanova.email'), 'image' => $picture, 'menu' => route('menu'), 'sameAs' => [config('oceanova.instagram')],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Plot 7, 8 Okun-Ajah Community Rd', 'addressLocality' => 'Lagos', 'postalCode' => '105102', 'addressCountry' => 'NG'],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</head>
<body class="@yield('body')">
    <a class="skip" href="#main">Skip to the page</a>
    <header class="top">
        <a class="brand" href="{{ route('home') }}">Oceanova</a>
        <button class="menu-button" type="button" data-menu aria-expanded="false" aria-controls="nav">Menu</button>
        <nav class="nav" id="nav" aria-label="Main">
            @foreach ($links as $name => $label)
                <a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <a class="btn btn-gold" href="{{ route('rooms') }}#book">Check dates</a>
        </nav>
    </header>

    <main id="main">
        @foreach (['success' => '', 'error' => 'error', 'notice' => 'notice'] as $key => $class)
            @if (session($key))<p class="flash {{ $class }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</p>@endif
        @endforeach
        @if ($errors->any() || $errors->hasBag('renew'))<p class="flash error" role="alert">Some details need another look. Please check the marked fields below.</p>@endif
        @yield('content')
    </main>

    <footer class="foot">
        @if ($offer)
            <p class="offer" style="margin-bottom:2.5rem">{{ $offer->name }}: {{ $offer->percent }}% off until {{ $offer->ends_on->format('j F') }}.@if ($offer->code) Use the code {{ $offer->code }}.@endif</p>
        @endif
        <div class="foot-grid">
            <div class="stack">
                <p class="brand">Oceanova</p>
                <p class="soft">{{ config('oceanova.address') }}</p>
                <p><a href="tel:{{ config('oceanova.phone') }}">{{ config('oceanova.phone') }}</a><br><a href="{{ config('oceanova.whatsapp') }}" rel="noopener">WhatsApp us</a><br><a href="mailto:{{ config('oceanova.email') }}">{{ config('oceanova.email') }}</a></p>
            </div>
            <div>
                <h2>Book</h2>
                <ul>
                    <li><a href="{{ route('rooms') }}">Rooms</a></li>
                    <li><a href="{{ route('tents') }}">Tents</a></li>
                    <li><a href="{{ route('groups') }}">Groups of 5 or more</a></li>
                    <li><a href="{{ route('reservation') }}">A restaurant table</a></li>
                </ul>
            </div>
            <div>
                <h2>Oceanova</h2>
                <ul>
                    <li><a href="{{ route('about') }}">About us</a></li>
                    <li><a href="{{ route('menu') }}">Menu</a></li>
                    <li><a href="{{ route('membership') }}">Membership</a></li>
                    <li><a href="{{ config('oceanova.instagram') }}" rel="noopener">Instagram</a></li>
                </ul>
            </div>
            <div>
                <h2>Offers by email</h2>
                <p class="soft">New dishes, events and discounts.</p>
                <form class="join" method="post" action="{{ route('newsletter.subscribe') }}">
                    @csrf
                    <label class="sr" for="join-email">Email address</label>
                    <input id="join-email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required>
                    <button class="btn btn-gold" type="submit">Join</button>
                </form>
            </div>
        </div>
        <p class="wordmark" aria-hidden="true">Oceanova</p>
        <small>© {{ date('Y') }} Oceanova Beach Resort and Restaurant. Pictures of the rooms, tents and beach are artist's impressions.</small>
    </footer>
    <a class="btn btn-gold whatsapp" href="{{ config('oceanova.whatsapp') }}" rel="noopener">WhatsApp us</a>
</body>
</html>
