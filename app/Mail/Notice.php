<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** A short email: heading, a line or two, a summary table and one button. */
class Notice extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, string|int|null> $rows */
    public function __construct(
        public string $title,
        public string $intro,
        public array $rows = [],
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
        public ?string $outro = null,
        public ?string $replyToEmail = null,
    ) {}

    public function build(): self
    {
        if ($this->replyToEmail) {
            $this->replyTo($this->replyToEmail);
        }

        return $this->subject($this->title)->view('emails.notice', ['strapline' => 'Beach Resort and Restaurant']);
    }
}
