@extends('layouts.site')
@section('title', 'About Oceanova, Lagos')
@section('image', 'images/site/dining-room.webp')
@section('content')
<x-head-block title="About Oceanova">A restaurant in Okun-Ajah that grew into a place to stay.</x-head-block>
<section class="section split">
    <img src="{{ asset('images/site/dining-room.webp') }}" width="1000" height="1333" alt="The Oceanova dining room in the evening">
    <div class="stack">
        <h2>It started with dinner</h2>
        <p class="lead">Oceanova opened its doors as a fine dining restaurant, with Nigerian and international dishes from the same kitchen.</p>
        <p>The restaurant is still the heart of the place. Around it there are now rooms and flats, two event tents, and a beachfront for weddings and parties.</p>
        <p class="actions"><a class="btn" href="{{ route('menu') }}">See the menu</a> <a class="btn btn-line" href="{{ route('rooms') }}">See the rooms</a></p>
    </div>
</section>
<section class="section white">
    <h2>In the kitchen</h2>
    <div class="people wide">
        <figure><img src="{{ asset('images/site/chef-oluwafemi.webp') }}" width="700" height="787" loading="lazy" alt="Chef Asogba Oluwafemi"><figcaption style="margin-top:.8rem"><h3>Asogba Oluwafemi</h3><p class="soft">Head chef</p></figcaption></figure>
        <figure><img src="{{ asset('images/site/chef-akinwande.webp') }}" width="700" height="787" loading="lazy" alt="Chef Opeyemi Akinwande"><figcaption style="margin-top:.8rem"><h3>Opeyemi Akinwande</h3><p class="soft">Pastry chef</p></figcaption></figure>
        <div class="rows"><div><h3>Victoria</h3><p class="soft">Local dishes</p></div><div><h3>Sam</h3><p class="soft">International dishes</p></div></div>
    </div>
</section>
@endsection
