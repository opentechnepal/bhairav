<?php

namespace Database\Seeders;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PetType;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShopCatalogSeeder extends Seeder
{
    /** @var list<string> */
    private const CATEGORY_SLUGS = [
        'dog-food',
        'cat-food',
        'toys-accessories',
        'cages-housing',
        'grooming',
        'aquarium-fish',
    ];

    /** @var list<string> */
    private const PRODUCT_SLUGS = [
        'royal-canin-adult-dog',
        'pedigree-chicken-rice',
        'whiskas-adult-cat',
        'me-o-tuna-cat',
        'kong-classic-dog-toy',
        'cat-scratching-post',
        'bird-cage-medium',
        'hamster-habitat-kit',
        'dog-shampoo-gentle',
        'nail-clipper-set',
        'aquarium-starter-60l',
        'fish-flake-food',
    ];

    public function run(Shop $shop, User $customer): void
    {
        $this->retireLegacyCatalog($shop);

        $categories = $this->seedCategories($shop);
        $attributes = $this->seedAttributes($shop);
        $products = $this->seedProducts($shop, $categories, $attributes);
        $this->seedSampleOrders($shop, $customer, $products);
        $this->seedCustomerAddress($customer);
    }

    private function retireLegacyCatalog(Shop $shop): void
    {
        Product::query()
            ->where('shop_id', $shop->id)
            ->whereNotIn('slug', self::PRODUCT_SLUGS)
            ->update(['is_active' => false]);

        Category::query()
            ->where('shop_id', $shop->id)
            ->whereNotIn('slug', self::CATEGORY_SLUGS)
            ->update(['is_active' => false]);
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(Shop $shop): array
    {
        $definitions = [
            ['name' => 'Dog Food', 'slug' => 'dog-food', 'pet_type' => PetType::Dog, 'description' => 'Dry and wet food for puppies and adult dogs.', 'sort_order' => 1],
            ['name' => 'Cat Food', 'slug' => 'cat-food', 'pet_type' => PetType::Cat, 'description' => 'Nutrition for kittens and adult cats.', 'sort_order' => 2],
            ['name' => 'Toys & Accessories', 'slug' => 'toys-accessories', 'pet_type' => PetType::General, 'description' => 'Toys, collars, leashes, and everyday accessories.', 'sort_order' => 3],
            ['name' => 'Cages & Housing', 'slug' => 'cages-housing', 'pet_type' => PetType::General, 'description' => 'Cages, habitats, and bedding for birds and small animals.', 'sort_order' => 4],
            ['name' => 'Grooming', 'slug' => 'grooming', 'pet_type' => PetType::General, 'description' => 'Shampoo, brushes, clippers, and coat care.', 'sort_order' => 5],
            ['name' => 'Aquarium & Fish', 'slug' => 'aquarium-fish', 'pet_type' => PetType::Fish, 'description' => 'Tanks, filters, and fish food.', 'sort_order' => 6],
        ];

        $map = [];
        foreach ($definitions as $data) {
            $map[$data['slug']] = Category::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $data['slug']],
                array_merge($data, ['shop_id' => $shop->id, 'is_active' => true]),
            );
        }

        return $map;
    }

    /**
     * @return array{weight: ProductAttribute, size: ProductAttribute, values: array<string, ProductAttributeValue>}
     */
    private function seedAttributes(Shop $shop): array
    {
        $weight = ProductAttribute::updateOrCreate(
            ['shop_id' => $shop->id, 'name' => 'Weight'],
            ['shop_id' => $shop->id, 'name' => 'Weight'],
        );
        $size = ProductAttribute::updateOrCreate(
            ['shop_id' => $shop->id, 'name' => 'Size'],
            ['shop_id' => $shop->id, 'name' => 'Size'],
        );

        $valueDefs = [
            '500g' => $weight,
            '1kg' => $weight,
            '5kg' => $weight,
            'Small' => $size,
            'Medium' => $size,
            'Large' => $size,
        ];

        $values = [];
        foreach ($valueDefs as $label => $attribute) {
            $values[$label] = ProductAttributeValue::updateOrCreate(
                ['attribute_id' => $attribute->id, 'value' => $label],
                ['attribute_id' => $attribute->id, 'value' => $label],
            );
        }

        return ['weight' => $weight, 'size' => $size, 'values' => $values];
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array{weight: ProductAttribute, size: ProductAttribute, values: array<string, ProductAttributeValue>}  $attributes
     * @return array<string, Product>
     */
    private function seedProducts(Shop $shop, array $categories, array $attributes): array
    {
        $catalog = [
            [
                'category' => 'dog-food',
                'name' => 'Royal Canin Adult Dog',
                'slug' => 'royal-canin-adult-dog',
                'brand' => 'Royal Canin',
                'price' => 1200,
                'compare_price' => 1400,
                'stock_quantity' => 0,
                'featured' => true,
                'hue' => '#8B5E3C',
                'description' => 'Complete dry food for adult dogs. Choose bag weight at checkout.',
                'variants' => [
                    ['name' => '500g', 'sku' => 'BPP-RC-DOG-500', 'price' => 1200, 'stock' => 40, 'weight_grams' => 500, 'attrs' => ['500g'], 'default' => true],
                    ['name' => '1kg', 'sku' => 'BPP-RC-DOG-1KG', 'price' => 2200, 'stock' => 35, 'weight_grams' => 1000, 'attrs' => ['1kg']],
                    ['name' => '5kg', 'sku' => 'BPP-RC-DOG-5KG', 'price' => 8900, 'stock' => 18, 'weight_grams' => 5000, 'attrs' => ['5kg']],
                ],
            ],
            [
                'category' => 'dog-food',
                'name' => 'Pedigree Chicken & Rice',
                'slug' => 'pedigree-chicken-rice',
                'brand' => 'Pedigree',
                'price' => 950,
                'stock_quantity' => 0,
                'featured' => true,
                'hue' => '#C4A574',
                'description' => 'Chicken and rice formula for everyday adult dog nutrition.',
                'variants' => [
                    ['name' => '1kg', 'sku' => 'BPP-PED-1KG', 'price' => 950, 'stock' => 50, 'weight_grams' => 1000, 'attrs' => ['1kg'], 'default' => true],
                    ['name' => '5kg', 'sku' => 'BPP-PED-5KG', 'price' => 4200, 'stock' => 22, 'weight_grams' => 5000, 'attrs' => ['5kg']],
                ],
            ],
            [
                'category' => 'cat-food',
                'name' => 'Whiskas Adult Cat',
                'slug' => 'whiskas-adult-cat',
                'brand' => 'Whiskas',
                'price' => 850,
                'compare_price' => 999,
                'stock_quantity' => 0,
                'featured' => true,
                'hue' => '#A67C52',
                'description' => 'Tasty dry food for adult cats. Available in multiple bag sizes.',
                'variants' => [
                    ['name' => '500g', 'sku' => 'BPP-WHI-500', 'price' => 850, 'stock' => 45, 'weight_grams' => 500, 'attrs' => ['500g'], 'default' => true],
                    ['name' => '1kg', 'sku' => 'BPP-WHI-1KG', 'price' => 1550, 'stock' => 30, 'weight_grams' => 1000, 'attrs' => ['1kg']],
                ],
            ],
            [
                'category' => 'cat-food',
                'name' => 'Me-O Tuna Cat Food',
                'slug' => 'me-o-tuna-cat',
                'brand' => 'Me-O',
                'price' => 720,
                'stock_quantity' => 60,
                'hue' => '#6B8E6B',
                'description' => 'Tuna-flavoured dry cat food for everyday feeding.',
            ],
            [
                'category' => 'toys-accessories',
                'name' => 'KONG Classic Dog Toy',
                'slug' => 'kong-classic-dog-toy',
                'brand' => 'KONG',
                'price' => 1800,
                'stock_quantity' => 0,
                'featured' => true,
                'hue' => '#B85C38',
                'description' => 'Durable rubber chew toy. Stuff with treats for longer play.',
                'variants' => [
                    ['name' => 'Small', 'sku' => 'BPP-KONG-S', 'price' => 1800, 'stock' => 25, 'attrs' => ['Small'], 'default' => true],
                    ['name' => 'Medium', 'sku' => 'BPP-KONG-M', 'price' => 2400, 'stock' => 20, 'attrs' => ['Medium']],
                    ['name' => 'Large', 'sku' => 'BPP-KONG-L', 'price' => 3200, 'stock' => 15, 'attrs' => ['Large']],
                ],
            ],
            [
                'category' => 'toys-accessories',
                'name' => 'Cat Scratching Post',
                'slug' => 'cat-scratching-post',
                'brand' => 'PawHome',
                'price' => 2500,
                'compare_price' => 2999,
                'stock_quantity' => 28,
                'hue' => '#8B7355',
                'description' => 'Sisal-wrapped post with dangling toy. Protects furniture.',
            ],
            [
                'category' => 'cages-housing',
                'name' => 'Medium Bird Cage',
                'slug' => 'bird-cage-medium',
                'brand' => 'Aviary',
                'price' => 4500,
                'stock_quantity' => 12,
                'hue' => '#5C7A6E',
                'description' => 'Powder-coated cage with perches and feeder cups. Suitable for budgies and similar birds.',
            ],
            [
                'category' => 'cages-housing',
                'name' => 'Hamster Habitat Kit',
                'slug' => 'hamster-habitat-kit',
                'brand' => 'SmallPaws',
                'price' => 3800,
                'stock_quantity' => 16,
                'hue' => '#9A7B4F',
                'description' => 'Starter habitat with wheel, hideout, and water bottle for hamsters.',
            ],
            [
                'category' => 'grooming',
                'name' => 'Gentle Dog Shampoo',
                'slug' => 'dog-shampoo-gentle',
                'brand' => 'FurCare',
                'price' => 650,
                'stock_quantity' => 40,
                'hue' => '#7A9E7E',
                'description' => 'Mild shampoo for sensitive skin. 250 ml bottle.',
            ],
            [
                'category' => 'grooming',
                'name' => 'Nail Clipper Set',
                'slug' => 'nail-clipper-set',
                'brand' => 'FurCare',
                'price' => 890,
                'stock_quantity' => 35,
                'hue' => '#6B5B4A',
                'description' => 'Safety-guard nail clippers with file for dogs and cats.',
            ],
            [
                'category' => 'aquarium-fish',
                'name' => 'Aquarium Starter 60L',
                'slug' => 'aquarium-starter-60l',
                'brand' => 'AquaNest',
                'price' => 12500,
                'compare_price' => 13999,
                'stock_quantity' => 8,
                'featured' => true,
                'hue' => '#3D6B7A',
                'description' => 'Glass tank with filter and LED light. Ideal first aquarium setup.',
            ],
            [
                'category' => 'aquarium-fish',
                'name' => 'Tropical Fish Flake Food',
                'slug' => 'fish-flake-food',
                'brand' => 'AquaNest',
                'price' => 450,
                'stock_quantity' => 70,
                'hue' => '#4A7C8C',
                'description' => 'Daily flake food for tropical aquarium fish. 100 g tin.',
            ],
        ];

        $map = [];
        foreach ($catalog as $item) {
            $category = $categories[$item['category']];
            $hasVariants = ! empty($item['variants']);
            $product = Product::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $item['slug']],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'brand' => $item['brand'] ?? null,
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'compare_price' => $item['compare_price'] ?? null,
                    'stock_quantity' => $hasVariants ? 0 : ($item['stock_quantity'] ?? 0),
                    'sku' => 'BPP-'.strtoupper(Str::slug($item['slug'], '')),
                    'is_featured' => $item['featured'] ?? false,
                    'is_active' => true,
                    'track_stock' => true,
                ],
            );

            if ($hasVariants) {
                $this->seedVariants($product, $item['variants'], $attributes['values']);
            }

            $this->attachPlaceholderImage($product, $item['hue'] ?? '#8B7355');
            $map[$item['slug']] = $product;
        }

        return $map;
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     * @param  array<string, ProductAttributeValue>  $attrValues
     */
    private function seedVariants(Product $product, array $variants, array $attrValues): void
    {
        $keptSkus = [];

        foreach ($variants as $index => $data) {
            $keptSkus[] = $data['sku'];
            $variant = ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'sku' => $data['sku']],
                [
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'price_modifier' => 0,
                    'stock_quantity' => $data['stock'],
                    'weight_grams' => $data['weight_grams'] ?? null,
                    'is_active' => true,
                    'is_default' => $data['default'] ?? false,
                    'sort_order' => $index,
                ],
            );

            $ids = [];
            foreach ($data['attrs'] ?? [] as $label) {
                if (isset($attrValues[$label])) {
                    $ids[] = $attrValues[$label]->id;
                }
            }
            $variant->attributeValues()->sync($ids);
        }

        ProductVariant::query()
            ->where('product_id', $product->id)
            ->whereNotIn('sku', $keptSkus)
            ->update(['is_active' => false]);
    }

    private function attachPlaceholderImage(Product $product, string $hue): void
    {
        if ($product->images()->exists()) {
            return;
        }

        $dir = 'products';
        Storage::disk('public')->makeDirectory($dir);
        $path = "{$dir}/{$product->slug}.svg";
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <!-- TODO(client): replace this generated placeholder with real product photography. -->
  <rect width="600" height="600" fill="#F3EBE3"/>
  <circle cx="300" cy="280" r="210" fill="{$hue}" fill-opacity="0.08"/>
  <g transform="translate(300 280) scale(1.6) translate(-120 -64)" fill="#1D1D1D" opacity="0.13">
    <path d="M116 62 L92 50 L64 34 L40 14 L30 26 L50 42 L26 38 L48 54 L22 54 L46 66 L24 74 L50 76 L36 96 L64 84 L60 108 L84 88 L104 72 Z"/>
    <path d="M124 62 L148 50 L176 34 L200 14 L210 26 L190 42 L214 38 L192 54 L218 54 L194 66 L216 74 L190 76 L204 96 L176 84 L180 108 L156 88 L136 72 Z"/>
    <path d="M120 34 L126 48 L134 38 L132 54 L142 46 L136 58 L146 66 L134 66 L138 80 L128 70 L126 86 L120 72 L114 86 L112 70 L102 80 L106 66 L94 66 L104 58 L98 46 L108 54 L106 38 L114 48 Z"/>
    <path d="M108 74 L116 96 L120 80 Z"/>
    <path d="M132 74 L124 96 L120 80 Z"/>
  </g>
</svg>
SVG;
        Storage::disk('public')->put($path, $svg);

        ProductImage::create([
            'product_id' => $product->id,
            'path' => $path,
            'sort_order' => 0,
            'is_primary' => true,
        ]);
    }

    private function seedCustomerAddress(User $customer): void
    {
        Address::firstOrCreate(
            ['user_id' => $customer->id, 'label' => 'Home'],
            [
                'name' => $customer->name,
                'phone' => '9812345678',
                'province' => 'Bagmati Province',
                'district' => 'Kathmandu',
                'municipality' => 'Kathmandu Metropolitan City',
                'ward' => '10',
                'street' => 'Thamel Marg, near Kathmandu Guest House',
                'is_default' => true,
            ],
        );
    }

    /**
     * @param  array<string, Product>  $products
     */
    private function seedSampleOrders(Shop $shop, User $customer, array $products): void
    {
        $dogFood = $products['royal-canin-adult-dog'];
        $shampoo = $products['dog-shampoo-gentle'];
        $subtotal = (float) $dogFood->price + (float) $shampoo->price;
        $shipping = $shop->shipping_flat_rate;

        $paidOrder = Order::firstOrCreate(
            ['order_number' => 'BPP-DEMO-1001'],
            [
                'shop_id' => $shop->id,
                'user_id' => $customer->id,
                'status' => OrderStatus::Processing,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => '9812345678',
                'shipping_province' => 'Bagmati Province',
                'shipping_district' => 'Kathmandu',
                'shipping_municipality' => 'Kathmandu Metropolitan City',
                'shipping_ward' => '10',
                'shipping_street' => 'Thamel Marg, near Kathmandu Guest House',
                'subtotal' => $subtotal,
                'shipping_amount' => $shipping,
                'total' => $subtotal + $shipping,
                'payment_gateway' => 'esewa',
                'created_at' => now()->subDays(3),
            ],
        );

        if ($paidOrder->items()->doesntExist()) {
            OrderItem::create([
                'order_id' => $paidOrder->id,
                'product_id' => $dogFood->id,
                'product_name' => $dogFood->name,
                'quantity' => 1,
                'unit_price' => $dogFood->price,
                'line_total' => $dogFood->price,
            ]);
            OrderItem::create([
                'order_id' => $paidOrder->id,
                'product_id' => $shampoo->id,
                'product_name' => $shampoo->name,
                'quantity' => 1,
                'unit_price' => $shampoo->price,
                'line_total' => $shampoo->price,
            ]);
        }

        Payment::firstOrCreate(
            ['order_id' => $paidOrder->id, 'transaction_ref' => 'ESEWA-DEMO-1001'],
            [
                'gateway' => 'esewa',
                'status' => PaymentStatus::Completed,
                'amount' => $paidOrder->total,
                'paid_at' => now()->subDays(3),
            ],
        );

        $kong = $products['kong-classic-dog-toy'];
        $pendingSubtotal = (float) $kong->price;

        $pendingOrder = Order::firstOrCreate(
            ['order_number' => 'BPP-DEMO-1002'],
            [
                'shop_id' => $shop->id,
                'user_id' => $customer->id,
                'status' => OrderStatus::Pending,
                'payment_status' => OrderPaymentStatus::Pending,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => '9812345678',
                'shipping_province' => 'Bagmati Province',
                'shipping_district' => 'Lalitpur',
                'shipping_municipality' => 'Lalitpur Metropolitan City',
                'shipping_ward' => '3',
                'shipping_street' => 'Pulchowk, near Engineering Campus',
                'subtotal' => $pendingSubtotal,
                'shipping_amount' => $shipping,
                'total' => $pendingSubtotal + $shipping,
                'payment_gateway' => 'cod',
                'created_at' => now()->subDay(),
            ],
        );

        if ($pendingOrder->items()->doesntExist()) {
            OrderItem::create([
                'order_id' => $pendingOrder->id,
                'product_id' => $kong->id,
                'product_name' => $kong->name,
                'quantity' => 1,
                'unit_price' => $kong->price,
                'line_total' => $kong->price,
            ]);
        }
    }
}
