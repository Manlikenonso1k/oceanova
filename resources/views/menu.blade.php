@extends('layouts.site')
@section('title', 'Menu at Oceanova restaurant, Lagos')
@section('description', 'Nigerian and international dishes, a seafood grill, wines and cocktails at Oceanova, Okun-Ajah.')
@section('image', 'images/site/platter.webp')
@section('content')
@php
    $marks = ['V' => 'Vegetarian', 'L' => 'Contains dairy', 'P' => 'Contains pork', 'S' => 'Seafood'];
    $photo = function (?string $image): ?string {
        return match (true) {
            blank($image) => null,
            Str::startsWith($image, ['http://', 'https://']) => $image,
            Str::startsWith($image, ['assets/', 'images/', 'storage/', '/']) => is_file(public_path($image)) ? asset($image) : null,
            default => Storage::disk('public')->exists($image) ? Storage::disk('public')->url($image) : null,
        };
    };
@endphp
<x-head-block title="Menu">@if ($off = \App\Models\MembershipPlan::discountText('food_discount'))Members get {{ $off }} off food and drinks. @endif Tell us about any allergy before you order.</x-head-block>
@if ($sections)
    <nav class="menu-jump" aria-label="Menu sections">
        @foreach ($sections as $section)<a href="#{{ Str::slug($section['title']) }}">{{ $section['title'] }}</a>@endforeach
    </nav>
    @foreach ($sections as $section)
        <section class="menu-section" id="{{ Str::slug($section['title']) }}">
            <h2>{{ $section['title'] }}</h2>
            @if ($section['subtitle'])<p class="soft">{{ $section['subtitle'] }}</p>@endif
            <div class="dishes">
                @foreach ($section['items'] as $dish)
                    @php $src = $photo($dish['image']); @endphp
                    <article class="dish {{ $src ? 'has-photo' : '' }}">
                        @if ($src)<img src="{{ $src }}" width="88" height="88" loading="lazy" alt="">@endif
                        <h3>{{ $dish['name'] }}</h3>
                        <span class="money">{{ $dish['price'] }}</span>
                        <p>{{ $dish['description'] }}@foreach ((array) $dish['tags'] as $tag)@if (isset($marks[$tag])) <strong>{{ $marks[$tag] }}.</strong>@endif @endforeach</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
@else
    <section class="section"><p class="lead">We are updating the menu. Please <a href="{{ config('oceanova.whatsapp') }}" rel="noopener">message us</a> for today's dishes.</p></section>
@endif
<section class="section" style="padding-top:var(--gap)"><h2>Hungry already?</h2><p class="actions"><a class="btn btn-gold" href="{{ route('reservation') }}">Book a table</a> <a class="btn btn-line" href="{{ route('menu.pdf-view') }}">Printable menu</a></p></section>
@endsection
