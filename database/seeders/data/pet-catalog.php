<?php

/**
 * Bhairav Pet Products — catalog content.
 *
 * Edit this file to change categories, subcategories and products, then run:
 *   php artisan db:seed --class=ShopCatalogSeeder (via DatabaseSeeder)
 *
 * Prices are in NPR. `featured` puts a product in "Featured picks";
 * `compare_price` above `price` puts it in "Special offers".
 */
return [
    'categories' => [
        [
            'name' => 'Dogs', 'slug' => 'dogs', 'pet_type' => 'dog', 'sort_order' => 1,
            'description' => 'Food, treats, toys, collars, beds and care products for dogs of every size.',
            'children' => [
                ['name' => 'Dog Food', 'slug' => 'dog-food', 'sort_order' => 1, 'description' => 'Dry food for puppies and adult dogs.'],
                ['name' => 'Treats & Chews', 'slug' => 'dog-treats', 'sort_order' => 2, 'description' => 'Training treats, biscuits and long-lasting chews.'],
                ['name' => 'Collars, Leashes & Harnesses', 'slug' => 'dog-collars-leashes', 'sort_order' => 3, 'description' => 'Walk gear that fits properly and lasts.'],
                ['name' => 'Toys & Balls', 'slug' => 'dog-toys', 'sort_order' => 4, 'description' => 'Chew toys, balls, ropes and puzzle feeders.'],
                ['name' => 'Beds, Crates & Houses', 'slug' => 'dog-beds-houses', 'sort_order' => 5, 'description' => 'Somewhere warm to sleep, indoors or out.'],
                ['name' => 'Grooming & Hygiene', 'slug' => 'dog-grooming', 'sort_order' => 6, 'description' => 'Shampoo, brushes, clippers and coat care.'],
                ['name' => 'Bowls & Feeders', 'slug' => 'dog-bowls-feeders', 'sort_order' => 7, 'description' => 'Steel bowls, double diners and slow feeders.'],
                ['name' => 'Health & Supplements', 'slug' => 'dog-health', 'sort_order' => 8, 'description' => 'Vitamins, calcium and tick and flea control.'],
            ],
        ],
        [
            'name' => 'Cats', 'slug' => 'cats', 'pet_type' => 'cat', 'sort_order' => 2,
            'description' => 'Food, litter, scratchers, toys and carriers for cats and kittens.',
            'children' => [
                ['name' => 'Cat Food', 'slug' => 'cat-food', 'sort_order' => 1, 'description' => 'Dry food for kittens and adult cats.'],
                ['name' => 'Cat Treats', 'slug' => 'cat-treats', 'sort_order' => 2, 'description' => 'Lickable treats and catnip rewards.'],
                ['name' => 'Litter & Accessories', 'slug' => 'cat-litter', 'sort_order' => 3, 'description' => 'Clumping litter, boxes, scoops and deodoriser.'],
                ['name' => 'Cat Toys', 'slug' => 'cat-toys', 'sort_order' => 4, 'description' => 'Wands, mice and interactive towers.'],
                ['name' => 'Scratchers & Furniture', 'slug' => 'cat-scratchers', 'sort_order' => 5, 'description' => 'Sisal posts and cardboard lounges.'],
                ['name' => 'Beds & Carriers', 'slug' => 'cat-beds-carriers', 'sort_order' => 6, 'description' => 'Cave beds and travel carriers.'],
            ],
        ],
        [
            'name' => 'Birds & Small Pets', 'slug' => 'birds-small-pets', 'pet_type' => 'small_animal', 'sort_order' => 3,
            'description' => 'Cages, food, bedding and accessories for birds, rabbits, hamsters and guinea pigs.',
            'children' => [
                ['name' => 'Cages & Housing', 'slug' => 'bird-cages', 'sort_order' => 1, 'description' => 'Bird cages and small animal habitats.'],
                ['name' => 'Food & Hay', 'slug' => 'small-pet-food', 'sort_order' => 2, 'description' => 'Seed mixes, pellets and daily feed.'],
                ['name' => 'Toys & Accessories', 'slug' => 'small-pet-toys', 'sort_order' => 3, 'description' => 'Perches, swings, hideouts and wheels.'],
                ['name' => 'Bedding & Litter', 'slug' => 'small-pet-bedding', 'sort_order' => 4, 'description' => 'Dust-free bedding and nesting material.'],
            ],
        ],
        [
            'name' => 'Fish & Aquarium', 'slug' => 'fish-aquarium', 'pet_type' => 'fish', 'sort_order' => 4,
            'description' => 'Tanks, filters, lighting, food and water care for home aquariums.',
            'children' => [
                ['name' => 'Tanks & Starter Kits', 'slug' => 'aquarium-tanks', 'sort_order' => 1, 'description' => 'Complete setups for a first aquarium.'],
                ['name' => 'Filters, Pumps & Lights', 'slug' => 'aquarium-equipment', 'sort_order' => 2, 'description' => 'Filtration, heating and LED lighting.'],
                ['name' => 'Fish Food', 'slug' => 'fish-food', 'sort_order' => 3, 'description' => 'Flakes and pellets for tropical fish and goldfish.'],
                ['name' => 'Decor & Plants', 'slug' => 'aquarium-decor', 'sort_order' => 4, 'description' => 'Gravel, plants and ornaments.'],
                ['name' => 'Water Care', 'slug' => 'aquarium-water-care', 'sort_order' => 5, 'description' => 'Conditioners and test treatments.'],
            ],
        ],
    ],

    'products' => [
        // ── Dogs · Food ────────────────────────────────────────────────────
        ['category' => 'dog-food', 'name' => 'Royal Canin Adult Dog', 'slug' => 'royal-canin-adult-dog', 'brand' => 'Royal Canin', 'price' => 2200, 'compare_price' => 2450, 'featured' => true, 'description' => 'Complete dry food for adult dogs, with balanced protein and digestible fibres. Choose the bag weight that suits your dog.', 'variants' => [
            ['name' => '1kg', 'price' => 2200, 'stock' => 35, 'weight_grams' => 1000, 'attrs' => ['1kg'], 'default' => true],
            ['name' => '3kg', 'price' => 5900, 'stock' => 24, 'weight_grams' => 3000],
            ['name' => '10kg', 'price' => 16500, 'stock' => 9, 'weight_grams' => 10000],
        ]],
        ['category' => 'dog-food', 'name' => 'Pedigree Adult Chicken & Vegetables', 'brand' => 'Pedigree', 'price' => 1150, 'description' => 'Everyday adult dog food with chicken, rice and vegetables.', 'variants' => [
            ['name' => '1.2kg', 'price' => 1150, 'stock' => 50, 'weight_grams' => 1200, 'default' => true],
            ['name' => '3kg', 'price' => 2950, 'stock' => 30, 'weight_grams' => 3000],
            ['name' => '10kg', 'price' => 8200, 'stock' => 12, 'weight_grams' => 10000],
        ]],
        ['category' => 'dog-food', 'name' => 'Drools Puppy Starter', 'brand' => 'Drools', 'price' => 1350, 'description' => 'Gentle starter formula for weaning puppies up to three months.', 'variants' => [
            ['name' => '1.2kg', 'price' => 1350, 'stock' => 26, 'weight_grams' => 1200, 'default' => true],
            ['name' => '3kg', 'price' => 3200, 'stock' => 18, 'weight_grams' => 3000],
        ]],
        ['category' => 'dog-food', 'name' => 'Royal Canin Maxi Puppy', 'brand' => 'Royal Canin', 'price' => 2600, 'featured' => true, 'description' => 'Growth formula for large-breed puppies, supporting joints and immunity.', 'variants' => [
            ['name' => '1kg', 'price' => 2600, 'stock' => 20, 'weight_grams' => 1000, 'default' => true],
            ['name' => '4kg', 'price' => 8900, 'stock' => 10, 'weight_grams' => 4000],
        ]],
        ['category' => 'dog-food', 'name' => 'Himalaya Healthy Pet Adult', 'brand' => 'Himalaya', 'price' => 1850, 'stock_quantity' => 22, 'description' => 'Herbal-ingredient adult dog food, 3 kg pack.'],
        ['category' => 'dog-food', 'name' => 'Purepet Adult Chicken & Veg', 'brand' => 'Purepet', 'price' => 1450, 'compare_price' => 1650, 'stock_quantity' => 40, 'description' => 'Value adult dog food with chicken and vegetables, 3 kg pack.'],

        // ── Dogs · Treats ──────────────────────────────────────────────────
        ['category' => 'dog-treats', 'name' => 'Pedigree Dentastix Medium (7 sticks)', 'brand' => 'Pedigree', 'price' => 450, 'stock_quantity' => 60, 'description' => 'Daily dental chews that help reduce tartar build-up on medium dogs.'],
        ['category' => 'dog-treats', 'name' => 'JerHigh Chicken Jerky 400 g', 'brand' => 'JerHigh', 'price' => 850, 'stock_quantity' => 34, 'description' => 'Soft chicken jerky strips for training and rewarding.'],
        ['category' => 'dog-treats', 'name' => 'Meat Up Chicken Biscuits 500 g', 'brand' => 'Meat Up', 'price' => 390, 'compare_price' => 450, 'stock_quantity' => 48, 'description' => 'Crunchy chicken biscuits for everyday treating.'],
        ['category' => 'dog-treats', 'name' => 'Natural Yak Cheese Chew Large', 'brand' => 'Bhairav Select', 'price' => 750, 'featured' => true, 'stock_quantity' => 28, 'description' => 'Long-lasting Himalayan yak-milk chew. No artificial flavouring.'],

        // ── Dogs · Collars, leashes, harnesses ─────────────────────────────
        ['category' => 'dog-collars-leashes', 'name' => 'Nylon Adjustable Collar', 'brand' => 'Bhairav Select', 'price' => 450, 'description' => 'Hard-wearing nylon collar with quick-release buckle. Measure your dog’s neck before choosing a size.', 'variants' => [
            ['name' => 'Small', 'price' => 450, 'stock' => 25, 'attrs' => ['Small'], 'default' => true],
            ['name' => 'Medium', 'price' => 550, 'stock' => 30, 'attrs' => ['Medium']],
            ['name' => 'Large', 'price' => 650, 'stock' => 20, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-collars-leashes', 'name' => 'Padded Leather Dog Collar', 'brand' => 'Bhairav Select', 'price' => 1450, 'featured' => true, 'description' => 'Soft padded leather collar with brass buckle, built for daily use.', 'variants' => [
            ['name' => 'Medium', 'price' => 1450, 'stock' => 14, 'attrs' => ['Medium'], 'default' => true],
            ['name' => 'Large', 'price' => 1650, 'stock' => 11, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-collars-leashes', 'name' => 'Retractable Leash 5 m', 'brand' => 'Bhairav Select', 'price' => 1850, 'stock_quantity' => 16, 'description' => 'Five-metre retractable tape leash with one-button brake.'],
        ['category' => 'dog-collars-leashes', 'name' => 'No-Pull Front Clip Harness', 'brand' => 'Bhairav Select', 'price' => 1950, 'description' => 'Front-clip harness that discourages pulling without choking.', 'variants' => [
            ['name' => 'Medium', 'price' => 1950, 'stock' => 18, 'attrs' => ['Medium'], 'default' => true],
            ['name' => 'Large', 'price' => 2250, 'stock' => 12, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-collars-leashes', 'name' => 'Reflective Dog Leash 1.5 m', 'brand' => 'Bhairav Select', 'price' => 750, 'stock_quantity' => 30, 'description' => 'Reflective stitching for safer evening walks.'],

        // ── Dogs · Toys ────────────────────────────────────────────────────
        ['category' => 'dog-toys', 'name' => 'KONG Classic Rubber Toy', 'slug' => 'kong-classic-dog-toy', 'brand' => 'KONG', 'price' => 1800, 'featured' => true, 'description' => 'The classic stuffable chew toy. Freeze it with treats inside for longer play.', 'variants' => [
            ['name' => 'Small', 'price' => 1800, 'stock' => 25, 'attrs' => ['Small'], 'default' => true],
            ['name' => 'Medium', 'price' => 2400, 'stock' => 20, 'attrs' => ['Medium']],
            ['name' => 'Large', 'price' => 3200, 'stock' => 15, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-toys', 'name' => 'Tennis Ball Pack of 3', 'brand' => 'Bhairav Select', 'price' => 550, 'compare_price' => 650, 'stock_quantity' => 55, 'description' => 'Three non-abrasive fetch balls, gentle on teeth.'],
        ['category' => 'dog-toys', 'name' => 'Cotton Rope Tug Toy', 'brand' => 'Bhairav Select', 'price' => 450, 'stock_quantity' => 40, 'description' => 'Knotted cotton rope for tug games and light chewing.'],
        ['category' => 'dog-toys', 'name' => 'Squeaky Plush Bone', 'brand' => 'Bhairav Select', 'price' => 650, 'stock_quantity' => 32, 'description' => 'Soft plush bone with an internal squeaker.'],
        ['category' => 'dog-toys', 'name' => 'Interactive Treat Dispenser Ball', 'brand' => 'Bhairav Select', 'price' => 1250, 'featured' => true, 'stock_quantity' => 19, 'description' => 'Puzzle ball that releases kibble as your dog plays.'],
        ['category' => 'dog-toys', 'name' => 'Rubber Chew Ring', 'brand' => 'Bhairav Select', 'price' => 550, 'stock_quantity' => 36, 'description' => 'Durable natural rubber ring for determined chewers.'],

        // ── Dogs · Beds, crates, houses ────────────────────────────────────
        ['category' => 'dog-beds-houses', 'name' => 'Wooden Dog House', 'brand' => 'Bhairav Select', 'price' => 14500, 'compare_price' => 15900, 'featured' => true, 'description' => 'Raised wooden kennel with a slanted waterproof roof. Assembly required; delivery in the valley only.', 'variants' => [
            ['name' => 'Medium', 'price' => 14500, 'stock' => 4, 'attrs' => ['Medium'], 'default' => true],
            ['name' => 'Large', 'price' => 18900, 'stock' => 3, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-beds-houses', 'name' => 'Waterproof Oxford Dog Bed', 'brand' => 'Bhairav Select', 'price' => 3200, 'description' => 'Water-resistant Oxford bed with a removable washable cover.', 'variants' => [
            ['name' => 'Medium', 'price' => 3200, 'stock' => 15, 'attrs' => ['Medium'], 'default' => true],
            ['name' => 'Large', 'price' => 4500, 'stock' => 10, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-beds-houses', 'name' => 'Plastic Dog Crate with Handle', 'brand' => 'Bhairav Select', 'price' => 6500, 'stock_quantity' => 7, 'description' => 'Ventilated travel crate with a top carry handle.'],
        ['category' => 'dog-beds-houses', 'name' => 'Foldable Metal Playpen', 'brand' => 'Bhairav Select', 'price' => 9900, 'compare_price' => 11500, 'stock_quantity' => 5, 'description' => 'Eight-panel folding playpen for indoor or garden use.'],

        // ── Dogs · Grooming ────────────────────────────────────────────────
        ['category' => 'dog-grooming', 'name' => 'Gentle Dog Shampoo 250 ml', 'slug' => 'dog-shampoo-gentle', 'brand' => 'FurCare', 'price' => 890, 'stock_quantity' => 40, 'description' => 'Mild shampoo for sensitive skin. 250 ml bottle.'],
        ['category' => 'dog-grooming', 'name' => 'Anti-Tick & Flea Shampoo 500 ml', 'brand' => 'FurCare', 'price' => 1150, 'compare_price' => 1350, 'stock_quantity' => 26, 'description' => 'Medicated shampoo to help control ticks and fleas.'],
        ['category' => 'dog-grooming', 'name' => 'Slicker Brush', 'brand' => 'FurCare', 'price' => 750, 'stock_quantity' => 33, 'description' => 'Fine-wire slicker brush for removing loose undercoat.'],
        ['category' => 'dog-grooming', 'name' => 'Nail Clipper with Safety Guard', 'brand' => 'FurCare', 'price' => 650, 'stock_quantity' => 35, 'description' => 'Safety-guard nail clippers with file for dogs and cats.'],
        ['category' => 'dog-grooming', 'name' => 'Microfiber Dog Towel', 'brand' => 'FurCare', 'price' => 550, 'stock_quantity' => 29, 'description' => 'Fast-drying microfiber towel for after baths and rain walks.'],

        // ── Dogs · Bowls ───────────────────────────────────────────────────
        ['category' => 'dog-bowls-feeders', 'name' => 'Stainless Steel Bowl', 'brand' => 'Bhairav Select', 'price' => 350, 'description' => 'Rust-proof steel bowl with a non-slip rubber rim.', 'variants' => [
            ['name' => 'Small', 'price' => 350, 'stock' => 40, 'attrs' => ['Small'], 'default' => true],
            ['name' => 'Medium', 'price' => 500, 'stock' => 35, 'attrs' => ['Medium']],
            ['name' => 'Large', 'price' => 700, 'stock' => 25, 'attrs' => ['Large']],
        ]],
        ['category' => 'dog-bowls-feeders', 'name' => 'Non-Slip Double Diner', 'brand' => 'Bhairav Select', 'price' => 950, 'stock_quantity' => 22, 'description' => 'Raised double diner for food and water, with non-slip feet.'],
        ['category' => 'dog-bowls-feeders', 'name' => 'Slow Feeder Bowl', 'brand' => 'Bhairav Select', 'price' => 850, 'stock_quantity' => 20, 'description' => 'Maze-pattern bowl that slows down fast eaters.'],

        // ── Dogs · Health ──────────────────────────────────────────────────
        ['category' => 'dog-health', 'name' => 'Calcium Supplement Tablets (60)', 'brand' => 'VetCare', 'price' => 1250, 'stock_quantity' => 24, 'description' => 'Calcium and phosphorus tablets for growing and senior dogs.'],
        ['category' => 'dog-health', 'name' => 'Tick & Flea Spot-On Medium Dog', 'brand' => 'VetCare', 'price' => 950, 'stock_quantity' => 30, 'description' => 'Monthly spot-on treatment for dogs between 10 and 20 kg.'],
        ['category' => 'dog-health', 'name' => 'Multivitamin Syrup 200 ml', 'brand' => 'VetCare', 'price' => 780, 'stock_quantity' => 27, 'description' => 'Daily multivitamin syrup to support appetite and coat condition.'],

        // ── Cats · Food ────────────────────────────────────────────────────
        ['category' => 'cat-food', 'name' => 'Whiskas Adult Tuna', 'brand' => 'Whiskas', 'price' => 850, 'compare_price' => 950, 'featured' => true, 'description' => 'Tasty dry food for adult cats. Available in multiple bag sizes.', 'variants' => [
            ['name' => '480g', 'price' => 850, 'stock' => 45, 'default' => true],
            ['name' => '1.2kg', 'price' => 1850, 'stock' => 30],
        ]],
        ['category' => 'cat-food', 'name' => 'Me-O Adult Seafood', 'brand' => 'Me-O', 'price' => 720, 'description' => 'Seafood-flavoured dry cat food for everyday feeding.', 'variants' => [
            ['name' => '450g', 'price' => 720, 'stock' => 60, 'default' => true],
            ['name' => '1.2kg', 'price' => 1650, 'stock' => 25],
        ]],
        ['category' => 'cat-food', 'name' => 'Royal Canin Kitten', 'brand' => 'Royal Canin', 'price' => 1650, 'featured' => true, 'description' => 'Growth formula for kittens up to twelve months, supporting immunity and digestion.', 'variants' => [
            ['name' => '400g', 'price' => 1650, 'stock' => 22, 'default' => true],
            ['name' => '2kg', 'price' => 6900, 'stock' => 8],
        ]],
        ['category' => 'cat-food', 'name' => 'Purepet Cat Adult', 'brand' => 'Purepet', 'price' => 1150, 'stock_quantity' => 34, 'description' => 'Value adult cat food, 1.2 kg pack.'],

        // ── Cats · Treats ──────────────────────────────────────────────────
        ['category' => 'cat-treats', 'name' => 'Catnip Sticks Pack', 'brand' => 'Bhairav Select', 'price' => 350, 'stock_quantity' => 45, 'description' => 'Natural catnip sticks for play and mild chewing.'],
        ['category' => 'cat-treats', 'name' => 'Creamy Lickable Treats Tuna (4 × 15 g)', 'brand' => 'Me-O', 'price' => 480, 'stock_quantity' => 52, 'description' => 'Soft tuna treats, handy for bonding and medication time.'],

        // ── Cats · Litter ──────────────────────────────────────────────────
        ['category' => 'cat-litter', 'name' => 'Bentonite Clumping Cat Litter 5 kg', 'brand' => 'Bhairav Select', 'price' => 950, 'compare_price' => 1100, 'stock_quantity' => 38, 'description' => 'Low-dust clumping litter with odour control.'],
        ['category' => 'cat-litter', 'name' => 'Cat Litter Scoop', 'brand' => 'Bhairav Select', 'price' => 250, 'stock_quantity' => 60, 'description' => 'Sturdy slotted scoop for clumping litter.'],
        ['category' => 'cat-litter', 'name' => 'Hooded Cat Litter Box', 'brand' => 'Bhairav Select', 'price' => 2850, 'featured' => true, 'stock_quantity' => 12, 'description' => 'Enclosed litter box with a swing door and carbon filter.'],
        ['category' => 'cat-litter', 'name' => 'Litter Deodorizer Powder 500 g', 'brand' => 'Bhairav Select', 'price' => 450, 'stock_quantity' => 26, 'description' => 'Powder deodoriser that extends the life of each litter fill.'],

        // ── Cats · Toys ────────────────────────────────────────────────────
        ['category' => 'cat-toys', 'name' => 'Feather Wand Teaser', 'brand' => 'Bhairav Select', 'price' => 350, 'stock_quantity' => 50, 'description' => 'Feather wand with a flexible stem for active play.'],
        ['category' => 'cat-toys', 'name' => 'Catnip Mouse Toy', 'brand' => 'Bhairav Select', 'price' => 300, 'stock_quantity' => 55, 'description' => 'Small plush mouse filled with catnip.'],
        ['category' => 'cat-toys', 'name' => 'Interactive Track Ball Tower', 'brand' => 'Bhairav Select', 'price' => 1450, 'compare_price' => 1650, 'stock_quantity' => 14, 'description' => 'Three-tier ball track that keeps indoor cats busy.'],

        // ── Cats · Scratchers ──────────────────────────────────────────────
        ['category' => 'cat-scratchers', 'name' => 'Sisal Scratching Post', 'brand' => 'Bhairav Select', 'price' => 2200, 'stock_quantity' => 16, 'description' => 'Weighted-base sisal post that saves your furniture.'],
        ['category' => 'cat-scratchers', 'name' => 'Cardboard Scratcher Lounge', 'brand' => 'Bhairav Select', 'price' => 1650, 'featured' => true, 'stock_quantity' => 18, 'description' => 'Curved cardboard lounge for scratching and napping.'],

        // ── Cats · Beds & carriers ─────────────────────────────────────────
        ['category' => 'cat-beds-carriers', 'name' => 'Plush Cat Cave Bed', 'brand' => 'Bhairav Select', 'price' => 1950, 'stock_quantity' => 20, 'description' => 'Enclosed plush cave for cats that like to hide.'],
        ['category' => 'cat-beds-carriers', 'name' => 'Airline Pet Carrier Small', 'brand' => 'Bhairav Select', 'price' => 3900, 'compare_price' => 4500, 'stock_quantity' => 9, 'description' => 'Ventilated hard-shell carrier for vet visits and travel.'],

        // ── Birds & small pets ─────────────────────────────────────────────
        ['category' => 'bird-cages', 'name' => 'Medium Bird Cage with Stand', 'brand' => 'Bhairav Select', 'price' => 5500, 'stock_quantity' => 8, 'description' => 'Powder-coated cage with perches, feeders and a rolling stand.'],
        ['category' => 'bird-cages', 'name' => 'Hamster Habitat Kit', 'brand' => 'Bhairav Select', 'price' => 4200, 'compare_price' => 4800, 'stock_quantity' => 10, 'description' => 'Two-level hamster home with wheel, bottle and hideout.'],
        ['category' => 'small-pet-food', 'name' => 'Rabbit & Guinea Pig Pellets 1 kg', 'brand' => 'Bhairav Select', 'price' => 550, 'stock_quantity' => 30, 'description' => 'Fibre-rich daily pellets for rabbits and guinea pigs.'],
        ['category' => 'small-pet-food', 'name' => 'Bird Seed Mix 500 g', 'brand' => 'Bhairav Select', 'price' => 320, 'stock_quantity' => 44, 'description' => 'Mixed seed for budgies, finches and cockatiels.'],
        ['category' => 'small-pet-bedding', 'name' => 'Small Animal Bedding 1 kg', 'brand' => 'Bhairav Select', 'price' => 450, 'stock_quantity' => 35, 'description' => 'Dust-free paper bedding for small animal enclosures.'],
        ['category' => 'small-pet-toys', 'name' => 'Wooden Hamster Hideout', 'brand' => 'Bhairav Select', 'price' => 950, 'stock_quantity' => 17, 'description' => 'Natural wooden hideout that doubles as a chew.'],
        ['category' => 'small-pet-toys', 'name' => 'Bird Swing & Perch Set', 'brand' => 'Bhairav Select', 'price' => 650, 'stock_quantity' => 21, 'description' => 'Swing, ladder and natural-wood perches for cages.'],

        // ── Fish & aquarium ────────────────────────────────────────────────
        ['category' => 'aquarium-tanks', 'name' => 'Aquarium Starter Kit 60 L', 'brand' => 'AquaNest', 'price' => 12500, 'compare_price' => 13999, 'featured' => true, 'stock_quantity' => 8, 'description' => 'Glass tank with filter and LED light. Ideal first aquarium setup.'],
        ['category' => 'aquarium-equipment', 'name' => 'Internal Filter 800 L/h', 'brand' => 'AquaNest', 'price' => 2200, 'stock_quantity' => 14, 'description' => 'Submersible internal filter for tanks up to 120 litres.'],
        ['category' => 'aquarium-equipment', 'name' => 'LED Aquarium Light 45 cm', 'brand' => 'AquaNest', 'price' => 2800, 'stock_quantity' => 11, 'description' => 'Full-spectrum LED bar that supports plant growth.'],
        ['category' => 'aquarium-equipment', 'name' => 'Aquarium Heater 100 W', 'brand' => 'AquaNest', 'price' => 1800, 'stock_quantity' => 13, 'description' => 'Adjustable submersible heater for tropical setups.'],
        ['category' => 'fish-food', 'name' => 'Tropical Flake Food 100 g', 'brand' => 'AquaNest', 'price' => 450, 'stock_quantity' => 70, 'description' => 'Daily flake food for tropical aquarium fish.'],
        ['category' => 'fish-food', 'name' => 'Goldfish Pellets 200 g', 'brand' => 'AquaNest', 'price' => 550, 'stock_quantity' => 48, 'description' => 'Floating pellets for goldfish and koi.'],
        ['category' => 'aquarium-decor', 'name' => 'Aquarium Gravel 2 kg', 'brand' => 'AquaNest', 'price' => 650, 'stock_quantity' => 25, 'description' => 'Rinsed natural gravel, safe for freshwater tanks.'],
        ['category' => 'aquarium-decor', 'name' => 'Artificial Plant Set', 'brand' => 'AquaNest', 'price' => 750, 'stock_quantity' => 22, 'description' => 'Six plastic plants of varying heights for cover.'],
        ['category' => 'aquarium-water-care', 'name' => 'Water Conditioner 250 ml', 'brand' => 'AquaNest', 'price' => 600, 'stock_quantity' => 31, 'description' => 'Neutralises chlorine and chloramine in tap water.'],
    ],
];
