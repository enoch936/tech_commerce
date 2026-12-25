<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $core = [
            ['Aero 14 laptop', 'Laptops', 68000, 'Intel i5|16 GB|512 GB SSD|14 inch', 7],
            ['Forge 16 gaming laptop', 'Laptops', 125000, 'Ryzen 7|16 GB|1 TB SSD|16 inch 165 Hz', 2],
            ['Tower gaming PC', 'Gaming', 98000, 'Ryzen 5|16 GB|1 TB SSD|RTX graphics', 3],
            ['27 inch monitor', 'Monitors', 28000, '27 inch|1440p|144 Hz|HDMI, DP', 12],
            ['Wireless headset', 'Audio', 6500, '40 mm drivers|Mic|30 hours|Bluetooth', 9],
            ['Mechanical keyboard', 'Accessories', 5200, 'Hot-swap|RGB|USB-C|75%', 20],
            ['Wireless mouse', 'Accessories', 2400, '4000 DPI|6 buttons|USB-C|2.4 GHz', 15],
            ['Portable SSD 1 TB', 'Storage', 9800, '1 TB|1000 MB/s|USB-C|Pocket size', 1],
            ['Cotton shirt', 'Clothing', 1800, 'Cotton|Sizes S to XL|Regular fit|Machine wash', 14],
            ['Everyday sneakers', 'Clothing', 4200, 'Sizes 38 to 45|Rubber sole|Lace up|Lightweight', 11],
            ['Shoulder bag', 'Clothing', 3500, 'Faux leather|2 pockets|Zip top|Adjustable strap', 6],
            ['Eau de parfum 50 ml', 'Beauty', 3900, '50 ml|Floral|Spray bottle|Gift box', 18],
            ['Face cream', 'Beauty', 1200, '75 ml|All skin types|Daily use|Unscented', 20],
            ['Men’s cologne 100 ml', 'Beauty', 4600, '100 ml|Woody|Spray bottle|Gift box', 8],
            ['Hooded sweatshirt', 'Clothing', 2600, 'Cotton blend|Sizes S to XL|Front pocket|Warm', 2],
        ];

        $new = [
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

        $categories = [
            'Laptops', 'Gaming', 'Monitors', 'Audio', 'Accessories', 'Storage', 'Clothing', 'Beauty',
            'Groceries', 'Drinks', 'Bakery and dairy', 'Coffee and spices', 'Traditional clothing',
            'Home', 'Baby', 'Health and care', 'School and office',
        ];
        $categoryMap = [];
        foreach ($categories as $index => $name) {
            $categoryMap[$name] = Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => "Browse {$name} products", 'parent_id' => null, 'is_active' => true, 'sort_order' => $index],
            );
        }

        foreach ($core as $index => [$name, $categoryName, $price, $specs, $stock]) {
            $this->seedProduct($categoryMap[$categoryName], $name, $price, $specs, $stock, $index);
        }
        foreach ($new as $index => [$name, $categoryName, $price, $type]) {
            $this->seedProduct($categoryMap[$categoryName], $name, $price, $type, 3 + ($index % 18), 100 + $index);
        }

        StoreSetting::query()->updateOrCreate(['key' => 'store.name'], ['group' => 'general', 'value' => 'Easy Tech', 'type' => 'string', 'is_public' => true]);
        StoreSetting::query()->updateOrCreate(['key' => 'store.currency'], ['group' => 'general', 'value' => 'ETB', 'type' => 'string', 'is_public' => true]);
        StoreSetting::query()->updateOrCreate(['key' => 'store.free_shipping_threshold'], ['group' => 'delivery', 'value' => '5000', 'type' => 'number', 'is_public' => true]);
    }

    private function seedProduct(Category $category, string $name, int|float $price, string $description, int $stock, int $sequence): void
    {
        $product = Product::query()->updateOrCreate(
            ['slug' => Str::slug($name)],
            [
                'category_id' => $category->id,
                'brand_id' => null,
                'name' => $name,
                'sku' => 'ET-'.str_pad((string) ($sequence + 1), 5, '0', STR_PAD_LEFT),
                'short_description' => $description,
                'description' => $description,
                'price' => $price,
                'compare_at_price' => null,
                'currency' => 'ETB',
                'is_active' => true,
                'is_featured' => $sequence < 5,
                'is_in_stock' => $stock > 0,
                'stock_quantity' => $stock,
                'low_stock_threshold' => 3,
                'rating_average' => 0,
                'rating_count' => 0,
                'meta' => ['source' => 'Easy Tech supplied storefront'],
                'published_at' => now(),
            ],
        );

        ProductImage::query()->updateOrCreate(
            ['product_id' => $product->id, 'url' => '/assets/img/product-placeholder.svg'],
            ['alt_text' => $name, 'sort_order' => 0, 'is_primary' => true],
        );
        Inventory::query()->updateOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => null],
            ['sku' => $product->sku, 'quantity' => $stock, 'reserved' => 0, 'low_stock_threshold' => 3, 'manage_stock' => true, 'allow_backorder' => false],
        );
    }
}
