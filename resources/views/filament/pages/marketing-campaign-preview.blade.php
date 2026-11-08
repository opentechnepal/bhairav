<div class="max-h-[70vh] overflow-auto rounded-lg border border-gray-200 p-4 dark:border-gray-700">
    @include('mail.marketing.campaign', [
        'subject' => $campaign->subject,
        'bodyHtml' => $campaign->body_html,
        'contactName' => 'Preview Customer',
        'shopName' => $campaign->shop->name,
        'primaryColor' => $campaign->shop->primary_color ?: '#0d9488',
        'logoUrl' => $campaign->shop->logoUrl(),
        'supportEmail' => $campaign->shop->support_email,
        'supportPhone' => $campaign->shop->support_phone,
        'previewText' => null,
    ])
</div>
