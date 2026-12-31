@extends('layouts.site')
@section('title', 'Oceanova membership')
@section('description', 'Join Oceanova for money off food, drinks, rooms and tents, with an entrance card for every visit.')
@section('content')
<x-head-block title="Membership">Pay online, collect your card at the front desk, and tap it at the entrance on every visit.</x-head-block>
<section class="section">
    @include('partials.tiers', ['plans' => $plans])
    <p class="caption">You get one discount on each thing you buy. If an offer is better than your member discount, you get the offer.</p>
</section>
@php $sale = $plans->filter(fn ($p) => $p->price_kobo > 0); @endphp
@if ($sale->isNotEmpty())
<section class="section white split split-wide" id="join">
    <form class="form" method="post" action="{{ route('membership.store') }}">
        @csrf
        <h2>Join</h2>
        <div class="fields">
            <x-field class="full" name="plan" label="Membership" :options="$sale->mapWithKeys(fn ($p) => [$p->slug => $p->name.', '.\App\Support\Money::naira($p->price_kobo).' for '.$p->valid_days.' days'])" required />
            <x-field name="name" label="Your name" autocomplete="name" required />
            <x-field name="phone" label="Phone or WhatsApp" type="tel" autocomplete="tel" required />
            <x-field class="full" name="email" label="Email" type="email" autocomplete="email" hint="You need this email with your member number to get your discount." required />
            <x-field class="full" name="address" label="Address (optional)" autocomplete="street-address" />
            <x-field name="next_of_kin_name" label="Next of kin (optional)" />
            <x-field name="next_of_kin_phone" label="Next of kin phone (optional)" type="tel" />
        </div>
        <details class="more" @if ($errors->hasAny(['health_consent', 'allergies', 'genotype', 'health_notes'])) open @endif>
            <summary>Allergies and health (optional)</summary>
            <div class="fields">
                <x-field name="allergies" label="Allergies" />
                <x-field name="genotype" label="Genotype" :options="array_combine($g = ['AA', 'AS', 'AC', 'SS', 'SC', 'CC'], $g)"><option value="">Rather not say</option></x-field>
                <x-field class="full" name="health_notes" label="Anything our team should know in an emergency" type="textarea" />
                <div class="field full">
                    <label class="check"><input type="checkbox" name="health_consent" value="1" @checked(old('health_consent'))> <span>You may keep these health details. Only managers can see them.</span></label>
                    @error('health_consent')<p class="wrong">{{ $message }}</p>@enderror
                </div>
            </div>
        </details>
        <div><button class="btn btn-gold" type="submit">Continue to payment</button></div>
    </form>
    <form class="side form" method="post" action="{{ route('membership.renew') }}">
        @csrf
        <h3>Already a member?</h3>
        <p class="soft">Renew early and the new days are added after your current ones. Your card keeps working.</p>
        <x-field bag="renew" name="number" label="Member number" placeholder="OCN-123456" required />
        <x-field bag="renew" name="renew_email" label="Email on your membership" type="email" autocomplete="email" required />
        <button class="btn" type="submit">Renew</button>
    </form>
</section>
@endif
@endsection
