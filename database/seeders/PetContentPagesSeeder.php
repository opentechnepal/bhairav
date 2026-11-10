<?php

namespace Database\Seeders;

use App\Models\Shop;
use App\Models\ShopPage;
use Illuminate\Database\Seeder;

class PetContentPagesSeeder extends Seeder
{
    public function run(): void
    {
        $shop = Shop::query()->where('slug', 'default')->firstOrFail();

        $pages = [
            [
                'slug' => 'about',
                'title' => 'About us',
                'sort_order' => 1,
                'body' => <<<'HTML'
<p>Bhairav Pet Products is an independent pet supply shop in Banepa, Kavre. We stock food,
treats, toys, collars, beds, grooming products and aquarium supplies for dogs, cats,
birds, small pets and fish.</p>
<p>We started with a simple observation: pet owners outside Kathmandu were driving into the
city for a bag of dog food. Our shop keeps everyday pet supplies within reach of Banepa and
the surrounding valley, with delivery to your door.</p>
<h2>What we stock</h2>
<ul>
<li>Dog and cat food from Royal Canin, Pedigree, Whiskas, Me-O, Drools and others.</li>
<li>Treats, chews and training rewards, including Himalayan yak-milk chews.</li>
<li>Collars, leashes, harnesses, beds, crates, houses and bowls.</li>
<li>Grooming tools, shampoo, tick and flea care, and health supplements.</li>
<li>Cat litter, scratchers, carriers, and toys for indoor cats.</li>
<li>Bird cages, small pet habitats, bedding, and aquarium equipment.</li>
</ul>
<h2>How we work</h2>
<p>Every product on this site shows its real price and current stock. Order online and pay
with eSewa, Khalti, bank transfer, or cash on delivery. If something arrives damaged or is
not what you ordered, contact us within 48 hours and we will make it right.</p>
HTML,
            ],
            [
                'slug' => 'delivery-returns',
                'title' => 'Delivery & returns',
                'sort_order' => 2,
                'body' => <<<'HTML'
<h2>Delivery</h2>
<p>We are based in Banepa, Kavre and deliver across the Kathmandu Valley. Orders to other
parts of Nepal are sent by courier.</p>
<ul>
<li><strong>Banepa and Kavre</strong> — fastest service, handled by our own team.</li>
<li><strong>Kathmandu Valley</strong> — delivery charge shown at checkout.</li>
<li><strong>Outside the valley</strong> — courier charge based on destination and parcel size.</li>
</ul>
<p>Large items such as dog houses, crates and aquarium tanks may take longer to arrange and
can be delivered inside the valley only. We will call you to confirm a time.</p>
<h2>Returns</h2>
<p>Unopened products can be returned within 48 hours of delivery. If your order arrives
damaged, or you receive the wrong item or size, we replace it or refund you.</p>
<p>Opened food bags and used grooming products cannot be returned for hygiene reasons.
Sizing issues on collars, harnesses and beds are resolved by exchange where stock allows.</p>
<h2>Refunds</h2>
<p>Online payments are refunded back through the same gateway once a return is approved.
Cash on delivery orders are refunded by bank transfer or wallet.</p>
HTML,
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact us',
                'sort_order' => 3,
                'body' => <<<'HTML'
<p>Questions about a product, an order, or the right size for your pet? Get in touch.</p>
<ul>
<li><strong>Shop:</strong> Banepa, Kavre, Nepal</li>
<li><strong>Hours:</strong> Sunday to Friday, 10:00–18:00 NPT</li>
<li><strong>Phone:</strong> 9801122334</li>
<li><strong>Email:</strong> care@bhairavpet.com.np</li>
</ul>
<p>Ordering for a kennel, cattery or breeding setup? Ask about bulk pricing on food and
litter.</p>
HTML,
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
}
