<?php

namespace Database\Seeders;

use App\Models\Shop;
use App\Models\ShopPage;
use Illuminate\Database\Seeder;

class LegalPagesSeeder extends Seeder
{
    public function run(): void
    {
        $shop = Shop::query()->where('slug', 'default')->first();

        if (! $shop) {
            $this->command?->warn('No default shop found — skip LegalPagesSeeder.');

            return;
        }

        $pages = [
            // TODO(client): review the legal copy with the client before production.
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'sort_order' => 10,
                'body' => $this->privacyPolicyBody($shop->name),
            ],
            [
                'slug' => 'terms-of-service',
                'title' => 'Terms of Service',
                'sort_order' => 20,
                'body' => $this->termsBody($shop->name),
            ],
        ];

        foreach ($pages as $page) {
            ShopPage::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'body' => $page['body'],
                    'is_published' => true,
                    'sort_order' => $page['sort_order'],
                ],
            );
        }
    }

    private function privacyPolicyBody(string $storeName): string
    {
        return <<<HTML
<p><strong>Last updated:</strong> June 2026</p>
<p>{$storeName} (&quot;we&quot;, &quot;us&quot;) operates this mobile app and online store. This policy describes what information we collect, how we use it, and your choices.</p>
<h2>Information we collect</h2>
<ul>
<li><strong>Account data:</strong> name, email address, phone number, and password (stored hashed).</li>
<li><strong>Order data:</strong> delivery addresses, order history, and payment method selection (we do not store full card or wallet credentials on our servers).</li>
<li><strong>Device data:</strong> a device identifier for guest carts, and optional push notification tokens if you enable notifications.</li>
<li><strong>Usage data:</strong> basic logs such as IP address and app interactions for security and troubleshooting.</li>
</ul>
<h2>How we use information</h2>
<ul>
<li>Process orders, payments, and deliveries.</li>
<li>Authenticate you and secure your account.</li>
<li>Send order updates, verification codes, and (if enabled) push notifications.</li>
<li>Improve our services and prevent fraud or abuse.</li>
</ul>
<h2>Sharing</h2>
<p>We share data only with service providers needed to run the store (hosting, email, payment gateways such as eSewa or cash on delivery) and when required by law. We do not sell your personal information.</p>
<h2>Retention &amp; security</h2>
<p>We keep account and order records as needed for legal and business purposes. We use industry-standard measures including HTTPS and access controls.</p>
<h2>Your rights</h2>
<p>You may update your profile in the app, request account deletion from account settings, or contact us using the support email shown in the app.</p>
<h2>Children</h2>
<p>Our services are not directed at children under 13. We do not knowingly collect data from children.</p>
<h2>Changes</h2>
<p>We may update this policy. The &quot;Last updated&quot; date will change when we do. Continued use of the app means you accept the revised policy.</p>
<h2>Contact</h2>
<p>Questions about this policy: use the support contact shown in the app or on our website.</p>
HTML;
    }

    private function termsBody(string $storeName): string
    {
        return <<<HTML
<p><strong>Last updated:</strong> June 2026</p>
<p>By using {$storeName} you agree to these terms.</p>
<h2>Orders &amp; payments</h2>
<p>Prices and availability may change. We reserve the right to cancel orders affected by errors, stock issues, or suspected fraud. Online payments are processed by third-party gateways; their terms also apply.</p>
<h2>Shipping</h2>
<p>Delivery times are estimates. Risk of loss passes to you upon delivery to the address you provide.</p>
<h2>Returns</h2>
<p>Physical goods may be returned per our return policy stated at checkout or communicated by support. Digital codes and opened software may be non-refundable where permitted by law.</p>
<h2>Acceptable use</h2>
<p>You may not abuse the service, attempt unauthorized access, or use the platform for unlawful activity.</p>
<h2>Limitation of liability</h2>
<p>To the extent permitted by law, we are not liable for indirect damages. Our total liability for any claim is limited to the amount you paid for the relevant order.</p>
<h2>Contact</h2>
<p>For support or disputes, contact us using the details in the app.</p>
HTML;
    }
}
