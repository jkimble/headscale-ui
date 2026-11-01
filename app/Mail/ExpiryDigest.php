<?php

namespace App\Mail;

use App\Data\Headscale\AttentionItemData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ExpiryDigest extends Mailable
{
    /**
     * @param  list<AttentionItemData>  $items
     */
    public function __construct(
        public array $items,
        public int $days,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: count($this->items) === 1
                ? 'Headscale: 1 item expires soon'
                : 'Headscale: '.count($this->items).' items expire soon',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.expiry-digest',
        );
    }
}
