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
    /** @var array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>} */
    private array $catalog;

    public function run(Shop $shop, User $customer): void
    {
        $this->catalog = require database_path('seeders/data/pet-catalog.php');

        $this->retireLegacyCatalog($shop);

        $categories = $this->seedCategories($shop);
        $attributes = $this->seedAttributes($shop);
        $products = $this->seedProducts($shop, $categories, $attributes);
        $this->seedSampleOrders($shop, $customer, $products);
        $this->seedCustomerAddress($customer);
    }

    private function retireLegacyCatalog(Shop $shop): void
    {
        $productSlugs = array_map(
            fn (array $item): string => $item['slug'] ?? Str::slug($item['name']),
            $this->catalog['products'],
        );

        $categorySlugs = [];
        foreach ($this->catalog['categories'] as $parent) {
            $categorySlugs[] = $parent['slug'];
            foreach ($parent['children'] ?? [] as $child) {
                $categorySlugs[] = $child['slug'];
            }
        }

        Product::query()
            ->where('shop_id', $shop->id)
            ->whereNotIn('slug', $productSlugs)
            ->update(['is_active' => false]);

        Category::query()
            ->where('shop_id', $shop->id)
            ->whereNotIn('slug', $categorySlugs)
            ->update(['is_active' => false]);
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(Shop $shop): array
    {
        $map = [];

        foreach ($this->catalog['categories'] as $parentData) {
            $parent = Category::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $parentData['slug']],
                [
                    'name' => $parentData['name'],
                    'pet_type' => PetType::from($parentData['pet_type'] ?? 'general'),
                    'description' => $parentData['description'] ?? null,
                    'sort_order' => $parentData['sort_order'] ?? 0,
                    'is_active' => true,
                    'parent_id' => null,
                ],
            );

            $map[$parent->slug] = $parent;

            foreach ($parentData['children'] ?? [] as $childData) {
                $child = Category::updateOrCreate(
                    ['shop_id' => $shop->id, 'slug' => $childData['slug']],
                    [
                        'name' => $childData['name'],
                        'pet_type' => $parent->pet_type,
                        'description' => $childData['description'] ?? null,
                        'sort_order' => $childData['sort_order'] ?? 0,
                        'is_active' => true,
                        'parent_id' => $parent->id,
                    ],
                );

                $map[$child->slug] = $child;
            }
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
        $map = [];

        foreach ($this->catalog['products'] as $item) {
            $slug = $item['slug'] ?? Str::slug($item['name']);
            $category = $categories[$item['category']];
            $variants = $item['variants'] ?? [];
            $hasVariants = $variants !== [];

            $product = Product::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'brand' => $item['brand'] ?? null,
                    'description' => $item['description'],
                    'short_description' => $item['short_description'] ?? null,
                    'price' => $item['price'],
                    'compare_price' => $item['compare_price'] ?? null,
                    'stock_quantity' => $hasVariants ? 0 : ($item['stock_quantity'] ?? 0),
                    'sku' => 'BPP-'.strtoupper(Str::slug($slug, '')),
                    'is_featured' => $item['featured'] ?? false,
                    'is_active' => true,
                    'track_stock' => true,
                ],
            );

            if ($hasVariants) {
                $this->seedVariants($product, $this->withVariantSkus($slug, $variants), $attributes['values']);
            }

            $this->attachPlaceholderImage($product, $item['hue'] ?? '#8B7355');
            $map[$slug] = $product;
        }

        return $map;
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     * @return list<array<string, mixed>>
     */
    private function withVariantSkus(string $slug, array $variants): array
    {
        foreach ($variants as $index => $variant) {
            $variants[$index]['sku'] = $variant['sku']
                ?? 'BPP-'.strtoupper(Str::slug($slug.'-'.$variant['name'], ''));
        }

        return $variants;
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
