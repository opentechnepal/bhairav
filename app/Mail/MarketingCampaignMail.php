<?php

namespace App\Mail;

use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class MarketingCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public MarketingCampaign $campaign,
        public MarketingContact $contact,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->subject,
        );
    }

    public function content(): Content
    {
        $shop = $this->campaign->shop;

        return new Content(
            view: 'mail.marketing.campaign',
            with: [
                'subject' => $this->campaign->subject,
                'bodyHtml' => $this->campaign->body_html,
                'contactName' => $this->contact->name,
                'shopName' => $shop->name,
                'primaryColor' => $shop->primary_color ?: '#0d9488',
                'logoUrl' => $shop->logoUrl(),
                'supportEmail' => $shop->support_email,
                'supportPhone' => $shop->support_phone,
                'previewText' => Str::limit(strip_tags($this->campaign->body_html), 120),
                'unsubscribeUrl' => $this->contact->unsubscribeUrl(),
            ],
        );
    }
}
