<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\CustomerProductPhoto;
use App\Models\DeliveryZone;
use App\Models\HomepageSection;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\Service;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StorefrontSeeder extends Seeder
{
    private const COLOURS = [
        ['Graphite', '#4b4f58'],
        ['Silver', '#b9bec8'],
        ['Blue', '#2f62e8'],
        ['Red', '#c9374c'],
    ];

    private const GROUPS = [
        'Fashion and beauty' => ['Clothing', 'Beauty'],
        'Computers' => ['Laptops', 'Gaming'],
        'Screens and sound' => ['Monitors', 'Audio'],
        'Accessories and storage' => ['Accessories', 'Storage'],
        'Food and drink' => ['Groceries', 'Drinks', 'Bakery and dairy', 'Coffee and spices'],
        'Habesha wear' => ['Traditional clothing'],
        'Home and family' => ['Home', 'Baby', 'Health and care', 'School and office'],
    ];

    private const TYPES = [
        'c' => 'Tops', 'e' => 'Shoes', 'g' => 'Bags', 'f' => 'Perfume', 'j' => 'Skin care',
        'l' => 'Laptops', 't' => 'Desktop PCs', 'm' => 'Monitors', 'h' => 'Headsets',
        'k' => 'Keyboards', 'o' => 'Mice', 's' => 'Portable SSDs',
    ];

    private const CORE = [
        ['Aero 14 laptop', 'Laptops', 68000, 'l', 'Intel i5|16 GB|512 GB SSD|14 inch', 7, 'ic-laptop'],
        ['Forge 16 gaming laptop', 'Laptops', 125000, 'l', 'Ryzen 7|16 GB|1 TB SSD|16 inch 165 Hz', 2, 'ic-laptop'],
        ['Tower gaming PC', 'Gaming', 98000, 't', 'Ryzen 5|16 GB|1 TB SSD|RTX graphics', 3, 'ic-gaming'],
        ['27 inch monitor', 'Monitors', 28000, 'm', '27 inch|1440p|144 Hz|HDMI, DP', 12, 'ic-monitor'],
        ['Wireless headset', 'Audio', 6500, 'h', '40 mm drivers|Mic|30 hours|Bluetooth', 9, 'ic-audio'],
        ['Mechanical keyboard', 'Accessories', 5200, 'k', 'Hot-swap|RGB|USB-C|75%', 20, 'ic-accessories'],
        ['Wireless mouse', 'Accessories', 2400, 'o', '4000 DPI|6 buttons|USB-C|2.4 GHz', 15, 'ic-accessories'],
        ['Portable SSD 1 TB', 'Storage', 9800, 's', '1 TB|1000 MB/s|USB-C|Pocket size', 1, 'ic-storage'],
        ['Cotton shirt', 'Clothing', 1800, 'c', 'Cotton|Sizes S to XL|Regular fit|Machine wash', 14, 'ic-fashion'],
        ['Everyday sneakers', 'Clothing', 4200, 'e', 'Sizes 38 to 45|Rubber sole|Lace up|Lightweight', 11, 'ic-fashion'],
        ['Shoulder bag', 'Clothing', 3500, 'g', 'Faux leather|2 pockets|Zip top|Adjustable strap', 6, 'ic-fashion'],
        ['Eau de parfum 50 ml', 'Beauty', 3900, 'f', '50 ml|Floral|Spray bottle|Gift box', 18, 'ic-beauty'],
        ['Face cream', 'Beauty', 1200, 'j', '75 ml|All skin types|Daily use|Unscented', 20, 'ic-beauty'],
        ['Men’s cologne 100 ml', 'Beauty', 4600, 'f', '100 ml|Woody|Spray bottle|Gift box', 8, 'ic-beauty'],
        ['Hooded sweatshirt', 'Clothing', 2600, 'c', 'Cotton blend|Sizes S to XL|Front pocket|Warm', 2, 'ic-fashion'],
    ];

    private const NEW = [
        ['Teff flour 5 kg', 'Groceries', 950, 'Grains'],
        ['Basmati rice 5 kg', 'Groceries', 1100, 'Grains'],
        ['Pasta 500 g', 'Groceries', 110, 'Pantry'],
        ['Cooking oil 3 L', 'Groceries', 900, 'Pantry'],
        ['Fresh tomatoes 1 kg', 'Groceries', 90, 'Fresh produce'],
        ['Bananas 1 kg', 'Groceries', 80, 'Fresh produce'],
        ['Bottled water 6 pack', 'Drinks', 180, 'Water'],
        ['Mango juice 1 L', 'Drinks', 220, 'Juice'],
        ['Soft drink 2 L', 'Drinks', 140, 'Soft drinks'],
        ['Fresh bread', 'Bakery and dairy', 60, 'Bread'],
        ['Milk 1 L', 'Bakery and dairy', 95, 'Dairy'],
        ['Eggs, tray of 30', 'Bakery and dairy', 540, 'Dairy'],
        ['Coffee beans 1 kg', 'Coffee and spices', 800, 'Coffee'],
        ['Berbere 500 g', 'Coffee and spices', 420, 'Spices'],
        ['Pure honey 1 kg', 'Coffee and spices', 650, 'Sweet'],
        ['Habesha kemis', 'Traditional clothing', 6500, 'Women'],
        ['Men’s Habesha shirt', 'Traditional clothing', 2800, 'Men'],
        ['Netela shawl', 'Traditional clothing', 1500, 'Shawls'],
        ['Gabi wrap', 'Traditional clothing', 2200, 'Shawls'],
        ['Frying pan', 'Home', 1300, 'Kitchen'],
        ['Jebena coffee pot', 'Home', 450, 'Kitchen'],
        ['Laundry soap 1 kg', 'Home', 260, 'Cleaning'],
        ['Bed sheet set', 'Home', 2400, 'Bedding'],
        ['Baby bottle', 'Baby', 350, 'Feeding'],
        ['Diapers, 50 pack', 'Baby', 1400, 'Care'],
        ['Toothbrush, 3 pack', 'Health and care', 180, 'Personal care'],
        ['Shampoo 400 ml', 'Health and care', 420, 'Personal care'],
        ['Notebooks, 10 pack', 'School and office', 480, 'Stationery'],
        ['School backpack', 'School and office', 1600, 'Bags'],
    ];

    private const OLD = [0 => 74000, 4 => 7800, 8 => 2200, 15 => 1100, 28 => 950, 30 => 7500];
    private const BEST = [4, 9, 15, 27, 28, 30];
    private const PAIR = [
        6, 4, 3, 2, 0, 6, 5, 0, 9, 8, 11, 11, 10, 11, 9,
        16, 15, 17, 20, 19, 18, 22, 21, 24, 25, 26, 27, 28, 29,
        30, 31, 32, 33, 35, 34, 36, 37, 38, 39, 40, 41, 42, 43,
    ];

    private const ICONS = [
        'All' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'Fashion and beauty' => 'M8 4l4 2 4-2 5 4-3 3v9H6v-9L3 8z',
        'Computers' => 'M5 5h14v10H5zM2 19h20',
        'Screens and sound' => 'M3 4h18v12H3zM8 20h8M12 16v4',
        'Accessories and storage' => 'M3 7h18v10H3zM7 11h1M11 11h1M15 11h1M8 14h8',
        'Food and drink' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'Habesha wear' => 'M8 4l4 2 4-2 5 4-3 3v9H6v-9L3 8z',
        'Home and family' => 'M3 11l9-8 9 8M5 10v10h14V10',
        'Clothing' => 'M8 4l4 2 4-2 5 4-3 3v9H6v-9L3 8z',
        'Beauty' => 'M10 3h4v4h-4zM7 9h10v12H7z',
        'Laptops' => 'M5 5h14v10H5zM2 19h20',
        'Gaming' => 'M6 8h12l3 9-3 1-3-3H9l-3 3-3-1zM8 10v3M6.5 11.5h3',
        'Monitors' => 'M3 4h18v12H3zM8 20h8M12 16v4',
        'Audio' => 'M4 18v-6a8 8 0 0116 0v6M4 14h4v6H4zM16 14h4v6h-4z',
        'Accessories' => 'M3 7h18v10H3zM8 14h8',
        'Storage' => 'M5 6h14v12H5zM8 14h.1M12 14h4',
        'Groceries' => 'M3 7h18l-2 13H5zM8 7a4 4 0 018 0',
        'Drinks' => 'M6 3h12l-2 18H8zM7 10h10',
        'Bakery and dairy' => 'M5 11h14v9H5zM8 7c0-2 2-3 4-3s4 1 4 3',
        'Coffee and spices' => 'M5 8h11v7a5 5 0 01-5 5h-1a5 5 0 01-5-5zM16 9h2a2 2 0 010 4h-2',
        'Traditional clothing' => 'M8 4l4 2 4-2 5 4-3 3v9H6v-9L3 8z',
        'Home' => 'M4 11l8-7 8 7M6 10v10h12V10',
        'Baby' => 'M9 3h6v4H9zM7 9h10v11H7z',
        'Health and care' => 'M12 3v18M3 12h18',
        'School and office' => 'M5 4h14v16H5zM8 8h8M8 12h8',
    ];

    private const STRIP = [
        ['🛒', 'Everything', 'All', '/assets/img/library/photo-1556742049-0cfed4f6a45d.jpg'],
        ['🥬', 'Fresh food', 'Fresh produce', '/assets/img/library/photo-1592924357228-91a4daadcfea.jpg'],
        ['🍲', 'Food and drink', 'Food and drink', '/assets/img/library/photo-1556742049-0cfed4f6a45d.jpg'],
        ['🥤', 'Drinks', 'Drinks', '/assets/img/library/photo-1600271886742-f049cd451bba.jpg'],
        ['👗', 'Habesha wear', 'Habesha wear', '/assets/img/library/photo-1595777457583-95e059d581b8.jpg'],
        ['👟', 'Fashion', 'Clothing', '/assets/img/library/photo-1542291026-7eec264c27ff.jpg'],
        ['💄', 'Beauty', 'Beauty', '/assets/img/library/photo-1541643600914-78b084683601.jpg'],
        ['💻', 'Electronics', 'Electronics', '/assets/img/library/photo-1496181133206-80ce9b88a853.jpg'],
        ['🏠', 'Home', 'Home', '/assets/img/library/photo-1522771739844-6a9f6d5f14af.jpg'],
        ['🍼', 'Baby', 'Baby', '/assets/img/library/photo-1515488042361-ee00e0ddd4e4.jpg'],
        ['🎒', 'School', 'School and office', '/assets/img/library/photo-1601924994987-69e26d50dc26.jpg'],
        ['🧴', 'Health', 'Health and care', '/assets/img/library/photo-1556228720-195a672e8a03.jpg'],
    ];

    private const SLIDES = [
        ['#c8102e', '#fff', 'Electronics', 'Laptops, screens and sound', 'Laptops', '/assets/img/library/photo-1496181133206-80ce9b88a853.jpg'],
        ['#0b7a3b', '#fff', 'Fashion', 'Clothes and shoes for every day', 'Clothing', '/assets/img/library/photo-1542291026-7eec264c27ff.jpg'],
        ['#ffc800', '#111', 'Beauty and perfume', 'Scents and skin care', 'Beauty', '/assets/img/library/photo-1541643600914-78b084683601.jpg'],
        ['#3b2a98', '#fff', 'Gaming', 'PCs and gear to play on', 'Gaming', '/assets/img/library/photo-1515543904379-3d757afe72e4.jpg'],
    ];

    private const BANNERS = [
        ['Laptops', 'Electronics', 'Laptops', '#1d4ed8', '/assets/img/library/photo-1517336714731-489689fd1ca8.jpg'],
        ['Clothing', 'Fashion', 'Clothing', '#0b7a3b', '/assets/img/library/photo-1618354691373-d851c5c3a990.jpg'],
        ['Beauty', 'Beauty and perfume', 'Beauty', '#c8102e', '/assets/img/library/photo-1592945403244-b3fbafd7f539.jpg'],
        ['Gaming', 'Gaming', 'Gaming', '#6d28d9', '/assets/img/library/photo-1550745165-9bc0b252726f.jpg'],
        ['Audio', 'Audio', 'Audio', '#c2410c', '/assets/img/library/photo-1546435770-a3e426bf472b.jpg'],
        ['Accessories', 'Accessories', 'Accessories', '#3730a3', '/assets/img/library/photo-1612815154858-60aa4c59eaa6.jpg'],
        ['Food and drink', 'Food and drink', 'Food and drink', '#a16207', '/assets/img/library/photo-1556742049-0cfed4f6a45d.jpg'],
        ['Habesha wear', 'Habesha wear', 'Habesha wear', '#0f766e', '/assets/img/library/photo-1616627561839-074385245ff6.jpg'],
        ['Home and family', 'Home and family', 'Home', '#9d174d', '/assets/img/library/photo-1522771739844-6a9f6d5f14af.jpg'],
    ];

    private const SERVICES = [
        ['PC setup and upgrades', 'pc-setup-and-upgrades', 'Diagnostics, component upgrades, operating system setup and cable management for desktops and laptops.', '/assets/img/library/photo-1518770660439-4636190af475.jpg'],
        ['Cleaning and repair', 'cleaning-and-repair', 'Internal dust cleaning, thermal paste replacement and hardware fault checks.', '/assets/img/library/photo-1584302179602-e4c3d3fd629d.jpg'],
        ['Buying advice', 'buying-advice', 'Help choosing the right laptop, monitor or everyday appliance for your budget.', '/assets/img/library/photo-1581091226825-a6a2a5aee158.jpg'],
    ];

    public function run(): void
    {
        $categoryMap = $this->seedCategories();
        $productMap = $this->seedProducts($categoryMap);
        $this->seedReferenceContent();
        $this->seedBanners();
        $this->seedServices();
        $this->seedDeliveryZones();
        $this->seedSettings();

        CustomerProductPhoto::query()->delete();
        foreach ($productMap as $product) {
            $pairIndex = self::PAIR[(int) $product->display_order] ?? null;
            $pairId = $pairIndex !== null ? ($productMap[$pairIndex] ?? null)?->id : null;
            if ($pairId && $pairId !== $product->id) {
                $product->update(['pair_product_id' => $pairId]);
            }
        }
    }

    private function seedCategories(): array
    {
        $map = [];
        $sort = 0;
        foreach (self::GROUPS as $group => $categories) {
            foreach ($categories as $categoryName) {
                $types = [];
                foreach (array_merge(self::CORE, self::NEW) as $row) {
                    if ($row[1] === $categoryName) {
                        $types[] = isset($row[3]) && isset(self::TYPES[$row[3]])
                            ? self::TYPES[$row[3]]
                            : ($row[3] ?? null);
                    }
                }
                $types = array_values(array_unique(array_filter($types)));

                $map[$categoryName] = Category::query()->updateOrCreate(
                    ['slug' => Str::slug($categoryName)],
                    [
                        'name' => $categoryName,
                        'description' => "Browse {$categoryName} products",
                        'group_name' => $group,
                        'type_name' => $types[0] ?? null,
                        'icon_key' => $categoryName,
                        'image_path' => $this->categoryImage($categoryName),
                        'thumb_path' => $this->categoryImage($categoryName),
                        'parent_id' => null,
                        'is_active' => true,
                        'sort_order' => $sort++,
                    ],
                );
            }
        }

        return $map;
    }

    private function categoryImage(string $name): string
    {
        $images = [
            'Laptops' => 'photo-1496181133206-80ce9b88a853',
            'Gaming' => 'photo-1515543904379-3d757afe72e4',
            'Monitors' => 'photo-1587831990711-23ca6441447b',
            'Audio' => 'photo-1547082299-de196ea013d6',
            'Accessories' => 'photo-1612815154858-60aa4c59eaa6',
            'Storage' => 'photo-1550009158-9ebf69173e03',
            'Clothing' => 'photo-1618354691373-d851c5c3a990',
            'Beauty' => 'photo-1541643600914-78b084683601',
            'Groceries' => 'photo-1556742049-0cfed4f6a45d',
            'Drinks' => 'photo-1600271886742-f049cd451bba',
            'Bakery and dairy' => 'photo-1563636619-e9143da7973b',
            'Coffee and spices' => 'photo-1447933601403-0c6688de566e',
            'Traditional clothing' => 'photo-1616627561839-074385245ff6',
            'Home' => 'photo-1522771739844-6a9f6d5f14af',
            'Baby' => 'photo-1515488042361-ee00e0ddd4e4',
            'Health and care' => 'photo-1556228720-195a672e8a03',
            'School and office' => 'photo-1601924994987-69e26d50dc26',
        ];

        return $this->cloudUrl(
            '/assets/img/library/'.($images[$name] ?? 'photo-1556742049-0cfed4f6a45d').'.jpg',
            'uploads/categories',
        );
    }

    /**
     * Resolve seeded media to the Cloudinary URL produced by the media migration.
     * Keeps seeded database rows Cloudinary-only on every deploy/reseed.
     */
    private function cloudUrl(string $localUrl, string $folder): string
    {
        $cloud = (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME'));
        if ($cloud === '') {
            return $localUrl;
        }

        $base = trim((string) (config('services.cloudinary.folder') ?: env('CLOUDINARY_FOLDER', 'tech_commerce')), '/');
        $publicId = pathinfo($localUrl, PATHINFO_FILENAME).'-'.substr(sha1($localUrl), 0, 8);
        $path = trim($base ? $base.'/'.$folder : $folder, '/');

        return "https://res.cloudinary.com/{$cloud}/image/upload/{$path}/{$publicId}.jpg";
    }

    private function seedProducts(array $categoryMap): array
    {
        $rows = [];
        $order = 0;
        foreach (self::CORE as [$name, $categoryName, $price, $artKey, $specs, $stock, $iconKey]) {
            $rows[] = [
                'name' => $name,
                'category' => $categoryName,
                'price' => $price,
                'art' => $artKey,
                'specs' => explode('|', $specs),
                'type' => self::TYPES[$artKey],
                'stock' => $stock,
                'icon_key' => $iconKey,
                'order' => $order++,
            ];
        }
        foreach (self::NEW as $index => [$name, $categoryName, $price, $type]) {
            $id = 15 + $index;
            $rows[] = [
                'name' => $name,
                'category' => $categoryName,
                'price' => $price,
                'art' => null,
                'specs' => [$type, 'Sample item', 'In store', 'Delivery in Addis'],
                'type' => $type,
                'stock' => 3 + ($id * 7) % 18,
                'icon_key' => 'ic-all',
                'order' => $order++,
            ];
        }

        $map = [];
        foreach ($rows as $row) {
            $sequence = $row['order'];
            $category = $categoryMap[$row['category']];
            $group = (string) $category->group_name;
            $taxonomy = [$group, $row['category'], $row['type']];
            if (in_array($row['art'], ['l', 't', 'm', 'h', 'k', 'o', 's'], true)) {
                $taxonomy[] = 'Electronics';
            }

            $product = Product::query()->updateOrCreate(
                ['slug' => Str::slug($row['name'])],
                [
                    'category_id' => $category->id,
                    'name' => $row['name'],
                    'sku' => 'ET-'.str_pad((string) ($sequence + 1), 5, '0', STR_PAD_LEFT),
                    'short_description' => implode(' | ', $row['specs']),
                    'description' => implode(' | ', $row['specs']),
                    'price' => $row['price'],
                    'compare_at_price' => self::OLD[$sequence] ?? null,
                    'currency' => 'ETB',
                    'is_active' => true,
                    'is_featured' => $sequence < 5 || in_array($sequence, self::BEST, true),
                    'is_best_seller' => in_array($sequence, self::BEST, true),
                    'display_order' => $sequence,
                    'icon_key' => $row['icon_key'],
                    'is_in_stock' => $row['stock'] > 0,
                    'stock_quantity' => $row['stock'],
                    'low_stock_threshold' => 3,
                    'primary_image_url' => $this->cloudUrl(sprintf('/assets/img/products/p%02d-0.jpg', $sequence + 1), 'uploads/products'),
                    'meta' => [
                        'source' => 'Easy Tech supplied storefront',
                        'home_id' => $sequence < 15 ? $sequence + 1 : null,
                        'art' => $row['art'],
                        'taxonomy' => $taxonomy,
                        'type' => $row['type'],
                    ],
                    'published_at' => now(),
                ],
            );

            // Replace legacy placeholder images with real product photography.
            ProductImage::query()->where('product_id', $product->id)
                ->where('url', '/assets/img/product-placeholder.svg')->delete();

            $colourOption = ProductOption::query()->firstOrCreate(
                ['product_id' => $product->id, 'slug' => 'colour'],
                ['name' => 'Colour', 'type' => 'colour', 'sort_order' => 0],
            );

            $colourValues = [];
            foreach (self::COLOURS as $colourIndex => [$colourName, $hex]) {
                $colourValues[] = ProductOptionValue::query()->firstOrCreate(
                    ['product_option_id' => $colourOption->id, 'slug' => Str::slug($colourName)],
                    ['value' => $colourName, 'hex' => $hex, 'sort_order' => $colourIndex],
                );
            }

            foreach ([0, 1, 2] as $view) {
                $localUrl = sprintf('/assets/img/products/p%02d-%d.jpg', $sequence + 1, $view);
                $publicId = pathinfo($localUrl, PATHINFO_FILENAME).'-'.substr(sha1($localUrl), 0, 8);
                $existing = ProductImage::query()->where('product_id', $product->id)
                    ->where('url', 'like', '%'.$publicId.'%')->first();
                $url = $existing?->url ?: $this->cloudUrl($localUrl, 'uploads/products');
                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'url' => $url],
                    [
                        'alt_text' => $product->name.' '.['front', 'angle', 'close up'][$view],
                        'sort_order' => $view,
                        'is_primary' => $view === 0,
                        'colour_option_value_id' => $colourValues[$view]->id,
                    ],
                );
            }

            foreach ($row['specs'] as $specIndex => $spec) {
                ProductAttribute::query()->updateOrCreate(
                    ['product_id' => $product->id, 'name' => 'Spec '.($specIndex + 1)],
                    ['value' => $spec, 'sort_order' => $specIndex],
                );
            }

            $stockAllocation = $this->allocateStock($row['stock']);
            foreach (self::COLOURS as $colourIndex => [$colourName]) {
                $variantStock = $stockAllocation[$colourIndex];
                $variant = ProductVariant::query()->updateOrCreate(
                    ['product_id' => $product->id, 'sku' => $product->sku.'-C'.$colourIndex],
                    [
                        'name' => $colourName,
                        'price' => $row['price'],
                        'compare_at_price' => self::OLD[$sequence] ?? null,
                        'currency' => 'ETB',
                        'stock_quantity' => $variantStock,
                        'is_active' => true,
                        'attributes' => ['Colour' => $colourName],
                    ],
                );
                $variant->optionValues()->sync([$colourValues[$colourIndex]->id]);

                Inventory::query()->updateOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => $variant->id],
                    [
                        'sku' => $variant->sku,
                        'quantity' => $variantStock,
                        'reserved' => 0,
                        'low_stock_threshold' => 3,
                        'manage_stock' => true,
                        'allow_backorder' => false,
                    ],
                );
            }

            // Variant-backed products are sold through colour variants; the base row stays at 0.
            Inventory::query()->updateOrCreate(
                ['product_id' => $product->id, 'product_variant_id' => null],
                [
                    'sku' => $product->sku,
                    'quantity' => 0,
                    'reserved' => 0,
                    'low_stock_threshold' => 3,
                    'manage_stock' => true,
                    'allow_backorder' => false,
                ],
            );

            $map[$sequence] = $product;
        }

        return $map;
    }

    private function allocateStock(int $total): array
    {
        if ($total <= 3) {
            return [$total, 0, 0, 0];
        }

        $first = (int) ceil($total / 4);
        $remaining = $total - $first;
        $second = (int) ceil($remaining / 3);
        $remaining -= $second;
        $third = (int) ceil($remaining / 2);

        return [$first, $second, $third, $remaining - $third];
    }

    private function seedReferenceContent(): void
    {
        $groups = [];
        foreach (self::GROUPS as $group => $categories) {
            $groups[$group] = [
                'items' => $categories,
                'icon' => self::ICONS[$group],
                'image' => $this->categoryImage($categories[0]),
            ];
        }

        HomepageSection::query()->updateOrCreate(
            ['key' => 'reference_config'],
            [
                'title' => 'Easy Tech storefront configuration',
                'subtitle' => 'Catalogue taxonomy and merchandising managed from the database',
                'content' => [
                    'groups' => $groups,
                    'types' => self::TYPES,
                    'icons' => self::ICONS,
                    'colours' => self::COLOURS,
                    'strip' => array_map(fn ($row) => [...array_slice($row, 0, -1), $this->cloudUrl(end($row), 'uploads/homepage')], self::STRIP),
                    'slides' => array_map(fn ($row) => [...array_slice($row, 0, -1), $this->cloudUrl(end($row), 'uploads/homepage')], self::SLIDES),
                    'banners' => array_map(fn ($row) => [...array_slice($row, 0, -1), $this->cloudUrl(end($row), 'uploads/homepage')], self::BANNERS),
                    'free_delivery_threshold' => 5000,
                    'delivery_days' => '1–3 days in Addis Ababa',
                    'returns_days' => '7 days',
                    'why' => [
                        ['title' => 'Pay your way', 'copy' => 'Choose a payment method at checkout.', 'color' => '#0b7a3b', 'class' => 'from-l'],
                        ['title' => 'Delivery in Addis', 'copy' => '1–3 days across Addis Ababa, or collect in store.', 'color' => '#ffc800', 'fg' => '#111', 'class' => 'from-b'],
                        ['title' => 'Help choosing', 'copy' => 'Ask us before you buy.', 'color' => '#c8102e', 'class' => 'from-r'],
                    ],
                ],
                'sort_order' => 0,
                'is_active' => true,
            ],
        );
    }

    private function seedBanners(): void
    {
        foreach (self::SLIDES as $index => [$bg, $fg, $title, $copy, $cat, $image]) {
            Banner::query()->updateOrCreate(
                ['placement' => 'reference_hero', 'sort_order' => $index],
                [
                    'title' => $title,
                    'subtitle' => $copy,
                    'image_url' => $this->cloudUrl($image, 'uploads/banners'),
                    'link_url' => '#shop|'.$cat,
                    'button_text' => 'Shop now',
                    'is_active' => true,
                ],
            );
        }

        foreach (self::BANNERS as $index => [$cat, $label, $target, $accent, $image]) {
            Banner::query()->updateOrCreate(
                ['placement' => 'reference_banner', 'sort_order' => $index],
                [
                    'title' => $label,
                    'subtitle' => $cat,
                    'image_url' => $this->cloudUrl($image, 'uploads/banners'),
                    'link_url' => '#shop|'.$target,
                    'button_text' => 'Shop '.$cat,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedServices(): void
    {
        foreach (self::SERVICES as $index => [$name, $slug, $description, $image]) {
            Service::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'image_url' => $this->cloudUrl($image, 'uploads/services'),
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedDeliveryZones(): void
    {
        DeliveryZone::query()->updateOrCreate(
            ['city' => 'Bole'],
            ['name' => 'Bole', 'fee' => 200, 'free_shipping_threshold' => 5000, 'estimated_days' => '1–2 days', 'is_active' => true, 'sort_order' => 0],
        );
        DeliveryZone::query()->updateOrCreate(
            ['city' => 'Other Addis area'],
            ['name' => 'Other Addis area', 'fee' => 250, 'free_shipping_threshold' => 5000, 'estimated_days' => '1–3 days', 'is_active' => true, 'sort_order' => 1],
        );
        DeliveryZone::query()->updateOrCreate(
            ['city' => 'Pick up'],
            ['name' => 'Pick up', 'fee' => 0, 'free_shipping_threshold' => 5000, 'estimated_days' => 'Same day', 'is_active' => true, 'sort_order' => 2],
        );
    }

    private function seedSettings(): void
    {
        $settings = [
            'store.name' => ['general', 'Easy Tech', 'string'],
            'store.currency' => ['general', 'ETB', 'string'],
            'store.free_shipping_threshold' => ['delivery', '5000', 'number'],
            'store.announcement' => ['general', 'Free delivery in Addis on orders over 5,000 ETB', 'string'],
            'store.delivery_days' => ['delivery', '1–3 days in Addis Ababa', 'string'],
            'store.returns_days' => ['general', '7 days', 'string'],
            'store.address' => ['general', 'Bole, Addis Ababa, Ethiopia', 'string'],
            'store.phone' => ['general', '+251 11 555 0100', 'string'],
            'store.email' => ['general', 'hello@easytech.et', 'string'],
        ];

        foreach ($settings as $key => [$group, $value, $type]) {
            StoreSetting::query()->updateOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value, 'type' => $type, 'is_public' => true],
            );
        }
    }
}
