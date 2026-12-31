@extends('layouts.site')
@section('private', '1')
@section('title', 'Stop offer emails')
@section('content')
<x-head-block title="Stop offer emails">You will still get emails about your own bookings.</x-head-block>
<section class="section"><form method="post" action="{{ request()->fullUrl() }}">@csrf <button class="btn" type="submit">Stop sending me offers</button></form></section>
@endsection
