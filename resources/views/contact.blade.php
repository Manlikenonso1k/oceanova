@extends('layouts.site')
@section('title', 'Contact Oceanova, Okun-Ajah, Lagos')
@section('content')
<x-head-block title="Contact us">WhatsApp is the quickest way to reach us. Please ask for today's opening hours before you travel.</x-head-block>
<section class="section white split">
    <div class="stack">
        <h2>Visit or call</h2>
        <dl class="rows">
            <div><dt>WhatsApp</dt><dd><a href="{{ config('oceanova.whatsapp') }}" rel="noopener">{{ config('oceanova.phone') }}</a></dd></div>
            <div><dt>Email</dt><dd><a href="mailto:{{ config('oceanova.email') }}">{{ config('oceanova.email') }}</a></dd></div>
            <div><dt>Address</dt><dd>{{ config('oceanova.address') }}</dd></div>
            <div><dt>Instagram</dt><dd><a href="{{ config('oceanova.instagram') }}" rel="noopener">@oceanovalagos</a></dd></div>
        </dl>
        @include('partials.map')
    </div>
    <form class="form" method="post" action="{{ route('contact.store') }}">
        @csrf
        <h2>Send a message</h2>
        <x-field name="name" label="Your name" autocomplete="name" required />
        <x-field name="email" label="Email" type="email" autocomplete="email" required />
        <x-field name="subject" label="Subject" />
        <x-field name="message" label="Message" type="textarea" required />
        <div><button class="btn btn-gold" type="submit">Send message</button></div>
    </form>
</section>
@endsection
