<?php

namespace App\Console\Commands;

use App\Mail\Notice;
use App\Models\NewsletterSubscriber;
use App\Models\Promotion;
use App\Support\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class EmailPromotions extends Command
{
    protected $signature = 'promotions:email';

    protected $description = 'Email each marked offer to newsletter subscribers once, when it starts';

    public function handle(): int
    {
        foreach (Promotion::query()->running()->where('email_to_subscribers', true)->whereNull('emailed_at')->get() as $offer) {
            // Marked first: a crash half way must not send it twice.
            $offer->update(['emailed_at' => now()]);

            NewsletterSubscriber::query()->chunkById(200, function ($subscribers) use ($offer): void {
                foreach ($subscribers as $subscriber) {
                    Staff::mail($subscriber->email, new Notice(
                        title: "{$offer->name}: {$offer->percent}% off at Oceanova",
                        intro: "Book by {$offer->ends_on->format('j M Y')} to get {$offer->percent}% off.",
                        rows: [
                            'Offer code' => $offer->code,
                            'Applies to' => Promotion::AREAS[$offer->applies_to],
                            'For visits' => $offer->stay_from && $offer->stay_to ? $offer->stay_from->format('j M Y').' to '.$offer->stay_to->format('j M Y') : null,
                        ],
                        buttonText: 'Book now', buttonUrl: route($offer->applies_to === 'tents' ? 'tents' : 'rooms'),
                        outro: 'You can only use one discount on each booking. To stop these emails, open: '.URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id]),
                    ));
                }
            });
        }

        return self::SUCCESS;
    }
}
