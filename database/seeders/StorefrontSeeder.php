<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Storefront\HomeModel;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $homeModel = new HomeModel;
        $home = $homeModel->home();
        if (empty($home['products'])) {
            $home['products'] = $homeModel->seedCatalogue();
        }
        $categoryMap = [];

        foreach ($home['categories'] as $index => $name) {
            $category = Category::query()->updateOrCreate([
                'slug' => Str::slug($name),
            ], [
                'name' => $name,
                'description' => $name === 'All' ? 'All storefront products' : "Browse {$name} products",
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => $index,
            ]);

            $categoryMap[$name] = $category;
        }

        foreach ($home['products'] as $item) {
            $category = $categoryMap[$item['cat']];

            $product = Product::query()->updateOrCreate([
                'slug' => Str::slug($item['name']),
            ], [
                'category_id' => $category->id,
                'brand_id' => null,
                'name' => $item['name'],
                'sku' => 'ETC-'.str_pad((string) $item['id'], 4, '0', STR_PAD_LEFT),
                'short_description' => $item['desc'],
                'description' => $item['desc'],
                'price' => $item['price'],
                'compare_at_price' => $item['old'],
                'cost_price' => null,
                'currency' => 'ETB',
                'is_active' => true,
                'is_featured' => in_array($item['id'], [1, 2, 3, 4, 7], true),
                'is_in_stock' => (bool) $item['stock'],
                'stock_quantity' => $item['stock'] ? 25 : 0,
                'low_stock_threshold' => 5,
                'rating_average' => 0,
                'rating_count' => 0,
                'badge' => $item['badge'],
                'primary_image_url' => $this->imageUrl((string) ($item['img'] ?? '')),
                'meta' => ['home_id' => $item['id']],
                'published_at' => now(),
            ]);

            ProductImage::query()->updateOrCreate([
                'product_id' => $product->id,
                'url' => $this->imageUrl((string) ($item['img'] ?? '')),
            ], [
                'alt_text' => $item['name'],
                'sort_order' => 0,
                'is_primary' => true,
            ]);

            Inventory::query()->updateOrCreate([
                'product_id' => $product->id,
                'product_variant_id' => null,
            ], [
                'sku' => $product->sku,
                'quantity' => $item['stock'] ? 25 : 0,
                'reserved' => 0,
                'low_stock_threshold' => 5,
                'manage_stock' => true,
                'allow_backorder' => false,
            ]);
        }

        $settings = [
            ['store.name', 'general', 'Easy Tech Commerce', 'string', true],
            ['store.currency', 'general', 'ETB', 'string', true],
            ['store.locale', 'general', 'en', 'string', true],
            ['store.timezone', 'general', 'Africa/Addis_Ababa', 'string', true],
            ['store.description', 'general', 'Laptops, gaming rigs and the gear around them.', 'string', true],
            ['store.shipping_fee', 'delivery', '250', 'number', true],
            ['store.free_shipping_threshold', 'delivery', '10000', 'number', true],
            ['store.tax_rate', 'tax', '0', 'number', true],
            ['store.announcement', 'content', '', 'string', true],
        ];

        foreach ($settings as [$key, $group, $value, $type, $isPublic]) {
            StoreSetting::query()->updateOrCreate([
                'key' => $key,
            ], [
                'group' => $group,
                'value' => $value,
                'type' => $type,
                'is_public' => $isPublic,
            ]);
        }

        $sections = [
            ['hero', 'Hero', 'Every machine. One easy store.', 1, $home['content']['hero']],
            ['fleet', 'Featured machines', $home['content']['fleet']['title'], 2, $home['content']['fleet']],
            ['shop', 'The shop.', $home['content']['shop']['copy'], 3, $home['content']['shop']],
            ['story', 'Our story', $home['content']['story']['title'], 4, $home['content']['story']],
            ['services', 'Services', $home['content']['services']['title'], 5, $home['content']['services']],
            ['cta', 'Find your next machine.', $home['content']['cta']['copy'], 6, $home['content']['cta']],
        ];

        foreach ($sections as [$key, $title, $subtitle, $sortOrder, $content]) {
            HomepageSection::query()->updateOrCreate([
                'key' => $key,
            ], [
                'title' => $title,
                'subtitle' => strip_tags((string) $subtitle),
                'content' => $content,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]);
        }

        $banners = [
            ['Work, without limits', 'Easy Tech Workspace', 'photo-1498050108023-c5249f4df085', '/?category=Laptops#shop', 'Shop laptops'],
            ['Built to play', 'Easy Tech Gaming', 'photo-1593305841991-05c297ba4575', '/?category=Gaming#shop', 'Shop gaming'],
            ['Made to create', 'Easy Tech Studio', 'photo-1496181133206-80ce9b88a853', '/?category=Monitors#shop', 'Shop creator gear'],
        ];

        foreach ($banners as $index => [$title, $subtitle, $photoId, $linkUrl, $buttonText]) {
            Banner::query()->updateOrCreate([
                'title' => $title,
                'placement' => 'home_hero',
            ], [
                'subtitle' => $subtitle,
                'image_url' => $this->imageUrl($photoId),
                'mobile_image_url' => $this->imageUrl($photoId, 800),
                'link_url' => $linkUrl,
                'button_text' => $buttonText,
                'sort_order' => $index,
                'is_active' => true,
                'starts_at' => null,
                'ends_at' => null,
            ]);
        }

        $pages = [
            ['about', 'About Easy Tech', '<p>Easy Tech builds, tunes, and supports laptops, gaming PCs, and desk gear in Addis Ababa.</p>'],
            ['shipping-returns', 'Shipping & Returns', '<p>Please contact the store team for current shipping and return details before ordering.</p>'],
            ['warranty', 'Warranty', '<p>Please contact the store team to confirm the warranty for a specific product.</p>'],
            ['privacy', 'Privacy Policy', '<p>The store privacy policy is being updated. Contact the store team if you need information about personal data before ordering.</p>'],
            ['terms', 'Terms of Service', '<p>Prices, product availability, delivery and payment details are shown at checkout. Contact the store team with questions before ordering.</p>'],
        ];

        foreach ($pages as [$slug, $title, $body]) {
            \App\Models\CmsPage::query()->updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'body' => $body, 'is_active' => true],
            );
        }

        $zones = [
            ['Addis Ababa Standard', 'Addis Ababa', 250.00, 10000.00, '1-2 business days', 1],
            ['Regional Express', 'Adama', 450.00, 20000.00, '2-4 business days', 2],
            ['Regional Express', 'Hawassa', 550.00, 25000.00, '3-5 business days', 3],
            ['Regional Express', 'Bahir Dar', 600.00, 25000.00, '3-5 business days', 4],
        ];

        foreach ($zones as [$name, $city, $fee, $freeAt, $eta, $order]) {
            \App\Models\DeliveryZone::query()->updateOrCreate(
                ['name' => $name, 'city' => $city],
                ['fee' => $fee, 'free_shipping_threshold' => $freeAt, 'estimated_days' => $eta, 'is_active' => true, 'sort_order' => $order],
            );
        }
    }

    private function imageUrl(string $photoId, int $width = 1200): string
    {
        return '/assets/img/product-placeholder.svg';
    }
}
