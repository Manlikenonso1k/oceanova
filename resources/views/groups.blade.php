@extends('layouts.site')
@section('title', 'Group bookings, retreats and weddings at Oceanova, Lagos')
@section('description', 'Rooms, tents and food for groups from 5 to 1,000 people at Okun-Ajah, Lagos. Ask for one price for everything.')
@section('image', 'images/site/tour-both.webp')
@section('content')
<x-head-block title="Bring everyone">For retreats, training, conventions, weddings and family gatherings, from 5 people to 1,000. Tell us what you need and we will email you one price.</x-head-block>
<section class="section white">
    <form class="form" method="post" action="{{ route('groups.store') }}" style="max-width:58rem">
        @csrf
        <h2>Your group</h2>
        <div class="fields">
            <x-field name="contact_name" label="Your name" autocomplete="name" required />
            <x-field name="organisation" label="Organisation (optional)" autocomplete="organization" />
            <x-field name="email" label="Email" type="email" autocomplete="email" required />
            <x-field name="phone" label="Phone or WhatsApp" type="tel" autocomplete="tel" required />
            <x-field name="event_type" label="Event" :options="\App\Models\GroupEnquiry::EVENT_TYPES" required />
            <x-field name="people" label="How many people?" type="number" min="5" max="5000" required />
            <x-field name="starts_on" label="Arrive" type="date" :min="\App\Support\LagosClock::today()" required />
            <x-field name="ends_on" label="Leave" type="date" :min="\App\Support\LagosClock::today()" hint="Use the same day if nobody sleeps over." required />
        </div>
        <h2 style="margin-top:2.5rem">What you need</h2>
        <div class="fields">
            @foreach ($types as $type)
                <x-field name="rooms[{{ $type->id }}]" label="How many: {{ $type->name }}" type="number" min="0" max="50" value="0" hint="Each sleeps {{ $type->capacity }}" />
            @endforeach
            <x-field name="people_per_room" label="People in each room" type="number" min="1" max="10" />
            <x-field name="space_id" label="Tent" :options="$spaces->pluck('name', 'id')"><option value="">No tent</option></x-field>
            <x-field name="food_package_id" label="Food package" :options="$packages->pluck('name', 'id')"><option value="">No food package</option></x-field>
            <x-field class="full" name="allergies" label="Food allergies (optional)" type="textarea" />
            <div class="field full">
                <label class="check"><input type="checkbox" name="allergy_consent" value="1" @checked(old('allergy_consent'))> <span>You may keep these allergy details to plan our food.</span></label>
                @error('allergy_consent')<p class="wrong">{{ $message }}</p>@enderror
            </div>
            <x-field class="full" name="notes" label="Anything else?" type="textarea" />
        </div>
        <div><button class="btn btn-gold" type="submit">Ask for a price</button></div>
    </form>
</section>
@endsection
