@props(['title'])
<header class="page-head">
    <h1>{{ $title }}</h1>
    @if (trim($slot))<p class="lead">{{ $slot }}</p>@endif
</header>
