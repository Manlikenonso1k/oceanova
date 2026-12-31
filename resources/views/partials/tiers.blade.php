<div class="tiers">
    @foreach ($plans as $plan)
        <article class="tier">
            <h3>{{ $plan->name }}</h3>
            <p class="price">{{ \App\Support\Money::naira($plan->price_kobo) }}</p>
            <p class="soft">Valid for {{ $plan->valid_days }} days</p>
            <ul>
                @foreach ($plan->benefits() as $benefit)<li>{{ $benefit }}</li>@endforeach
            </ul>
            @if ($plan->price_kobo)
                <a class="btn btn-gold" href="{{ route('membership') }}#join" data-choose="{{ $plan->slug }}" data-field="#f-plan">Join {{ $plan->name }}</a>
            @else
                <a class="btn btn-line" href="{{ config('oceanova.whatsapp') }}" rel="noopener">Ask about {{ $plan->name }}</a>
            @endif
        </article>
    @endforeach
</div>
