<?php

namespace App\Models\Storefront;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class HomeModel
{
    public function home(): array
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
            return $this->baseline();
        }

        $productsQuery = Product::query()->where('is_active', 1);
        if (Schema::hasColumn('products', 'category_id')) {
            $productsQuery->with('category');
        }
        if (Schema::hasTable('reviews')) {
            $productsQuery->withCount('verifiedReviews')->withAvg('verifiedReviews', 'rating');
        }
        if (Schema::hasTable('product_attributes')) {
            $productsQuery->with(['attributes' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);
        }
        $products = $productsQuery->orderBy('id')->get();

        if ($products->isEmpty()) {
            return $this->baseline();
        }

        $categories = Category::query()->when(Schema::hasColumn('categories', 'is_active'), fn ($q) => $q->where('is_active', 1))
            ->when(Schema::hasColumn('categories', 'sort_order'), fn ($q) => $q->orderBy('sort_order'))
            ->pluck('name')->all();
        $categories = array_values(array_filter(array_unique(array_merge(['All'], $categories)), fn ($c) => $c !== '' && $c !== 'All' || $c === 'All'));
        $categories = array_values(array_unique($categories));

        $homeIdMap = [];
        $mapped = $products->map(function ($p) use (&$homeIdMap) {
            $rawUrl = (string) data_get($p, 'primary_image_url', '');
            $meta = data_get($p, 'meta');
            if (is_string($meta)) {
                $decoded = json_decode($meta, true);
                $meta = is_array($decoded) ? $decoded : [];
            }
            $realId = (int) data_get($p, 'id');
            if (is_array($meta) && isset($meta['home_id'])) {
                $homeIdMap[(int) $meta['home_id']] = $realId;
            }
            $price = data_get($p, 'price', 0);
            $old = data_get($p, 'compare_at_price');
            $safeImage = str_starts_with($rawUrl, '/') && ! str_starts_with($rawUrl, '//')
                ? $rawUrl
                : '/assets/img/product-placeholder.svg';
            $specs = $p->relationLoaded('attributes')
                ? $p->attributes
                    ->map(fn ($attribute): array => [
                        'name' => (string) data_get($attribute, 'name', ''),
                        'value' => (string) data_get($attribute, 'value', ''),
                    ])
                    ->filter(fn (array $attribute): bool => $attribute['name'] !== '' && $attribute['value'] !== '')
                    ->take(4)
                    ->values()
                    ->all()
                : [];

            return [
                'id' => $realId,
                'slug' => (string) data_get($p, 'slug', ''),
                'name' => (string) data_get($p, 'name', ''),
                'cat' => (string) (data_get($p, 'category.name') ?: 'Uncategorized'),
                'price' => (float) $price,
                'old' => $old !== null ? (float) $old : null,
                'rating' => (float) data_get($p, 'verified_reviews_avg', 0),
                'reviews' => (int) data_get($p, 'verified_reviews_count', 0),
                'badge' => (string) (data_get($p, 'badge') ?: ''),
                'stock' => (bool) data_get($p, 'is_in_stock', false),
                'img' => $safeImage,
                'image_url' => $safeImage,
                'specs' => $specs,
                'desc' => (string) (data_get($p, 'short_description') ?: data_get($p, 'description') ?: ''),
            ];
        })->values()->all();

        $byId = [];
        foreach ($mapped as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $fleet = array_map(function (array $item) use ($homeIdMap, $mapped, $byId): array {
            $homePid = (int) ($item['pid'] ?? 0);
            $realId = $homeIdMap[$homePid] ?? ($mapped[0]['id'] ?? $homePid);
            $product = $byId[$realId] ?? null;
            $merged = array_merge($item, ['pid' => $realId]);

            if ($product) {
                $merged['img'] = $product['image_url'] ?: '/assets/img/product-placeholder.svg';
                $merged['slug'] = $product['slug'];
                $merged['name'] = $product['name'];
                $merged['specs'] = $product['specs'] ?? [];
            }

            return $merged;
        }, $this->fleet());

        return [
            'products' => $mapped,
            'fleet' => $fleet,
            'categories' => $categories ?: ['All'],
            'content' => $this->contentWithProducts($mapped),
        ];
    }

    /**
     * Fill the hero spec callouts and laptop screen slides from real catalogue data.
     *
     * @param  array<int, array<string, mixed>>  $products
     * @return array<string, mixed>
     */
    private function contentWithProducts(array $products): array
    {
        $content = $this->content();
        $first = $products[0] ?? null;

        if (is_array($first) && ! empty($first['specs'])) {
            $slots = [
                'a' => ['id' => 'tagA', 'class' => 'tag a'],
                'b' => ['id' => 'tagB', 'class' => 'tag b'],
                'c' => ['id' => 'tagC', 'class' => 'tag c'],
            ];
            $tags = [];
            $index = 0;
            foreach ($first['specs'] as $spec) {
                $key = array_keys($slots)[$index] ?? null;
                if ($key === null) {
                    break;
                }
                $tags[] = [
                    'id' => $slots[$key]['id'],
                    'class' => $slots[$key]['class'],
                    'text' => (string) ($spec['value'] ?? ''),
                    'small' => (string) ($spec['name'] ?? ''),
                ];
                $index++;
            }
            $content['hero']['tags'] = $tags;
        }

        $placeholder = '/assets/img/product-placeholder.svg';
        $slides = [];
        foreach ($products as $product) {
            $image = (string) ($product['image_url'] ?? '');
            if ($image === '' || $image === $placeholder || ! str_starts_with($image, '/')) {
                continue;
            }
            $slides[] = [
                'img' => $image,
                'title' => (string) ($product['name'] ?? ''),
                'subtitle' => (string) ($product['cat'] ?? ''),
            ];
            if (count($slides) === 3) {
                break;
            }
        }
        if ($slides !== []) {
            $content['hero']['slides'] = $slides;
        }

        return $content;
    }

    public function baseline(): array
    {
        return [
            'products' => $this->baselineProducts(),
            'fleet' => $this->fleet(),
            'categories' => $this->baselineCategories(),
            'content' => $this->content(),
        ];
    }

    /**
     * Initial catalogue used by StorefrontSeeder on an empty database.
     * Ratings and review counts are intentionally omitted: only verified reviews are shown.
     *
     * @return array<int, array<string, mixed>>
     */
    public function seedCatalogue(): array
    {
        return [
            ['id' => 1, 'name' => 'Aero 14 Ultrabook', 'cat' => 'Laptops', 'price' => '849', 'old' => '999', 'badge' => 'New', 'stock' => true, 'desc' => 'A light 14-inch laptop with a sharp display and a battery that lasts the whole workday.'],
            ['id' => 2, 'name' => 'Forge 16 Gaming Laptop', 'cat' => 'Laptops', 'price' => '1399', 'old' => '1599', 'badge' => 'Top rated', 'stock' => true, 'desc' => 'A 16-inch gaming laptop with a fast screen and a dedicated graphics card.'],
            ['id' => 3, 'name' => 'Studio 15 Creator Laptop', 'cat' => 'Laptops', 'price' => '1199', 'old' => '1349', 'badge' => 'For creators', 'stock' => true, 'desc' => 'A colour-accurate display and plenty of power for editing photos and video.'],
            ['id' => 4, 'name' => 'Keychron-style Mechanical Keyboard', 'cat' => 'Accessories', 'price' => '89', 'old' => '109', 'badge' => 'Bestseller', 'stock' => true, 'desc' => 'A mechanical keyboard with a firm, satisfying feel for typing and play.'],
            ['id' => 5, 'name' => 'Precision Wireless Mouse', 'cat' => 'Accessories', 'price' => '39', 'old' => '49', 'badge' => 'Popular', 'stock' => true, 'desc' => 'Comfortable wireless control with precise tracking.'],
            ['id' => 6, 'name' => 'USB-C 8-in-1 Hub', 'cat' => 'Accessories', 'price' => '54', 'old' => '69', 'badge' => 'Essential', 'stock' => true, 'desc' => 'Adds the ports your laptop is missing in one small aluminium hub.'],
            ['id' => 7, 'name' => 'Ultra-wide Monitor 29"', 'cat' => 'Monitors', 'price' => '279', 'old' => '329', 'badge' => 'Top rated', 'stock' => true, 'desc' => 'A wide screen for multitasking, creative work and films.'],
            ['id' => 8, 'name' => 'Wireless Gaming Controller', 'cat' => 'Gaming', 'price' => '59', 'old' => '75', 'badge' => 'Gaming', 'stock' => true, 'desc' => 'Responsive controls that stay comfortable in long sessions.'],
            ['id' => 9, 'name' => 'RGB Gaming Headset', 'cat' => 'Gaming', 'price' => '74', 'old' => '89', 'badge' => 'Gaming', 'stock' => true, 'desc' => 'Clear sound and a clean mic for team play and streaming.'],
            ['id' => 10, 'name' => 'Extended Desk Mat', 'cat' => 'Gaming', 'price' => '29', 'old' => '39', 'badge' => 'Desk setup', 'stock' => true, 'desc' => 'A big smooth surface for your keyboard and mouse.'],
            ['id' => 11, 'name' => 'Studio Over-Ear Headphones', 'cat' => 'Audio', 'price' => '119', 'old' => '149', 'badge' => "Editor's pick", 'stock' => true, 'desc' => 'Comfortable headphones for music, calls and focus.'],
            ['id' => 12, 'name' => 'USB Condenser Microphone', 'cat' => 'Streaming', 'price' => '89', 'old' => '109', 'badge' => 'Creator pick', 'stock' => true, 'desc' => 'Clear desktop audio for calls, podcasts and streams.'],
            ['id' => 13, 'name' => '1080p Streaming Webcam', 'cat' => 'Streaming', 'price' => '58', 'old' => '72', 'badge' => 'Creator gear', 'stock' => true, 'desc' => 'A sharp camera for meetings, classes and live streams.'],
            ['id' => 14, 'name' => 'Portable SSD 1TB', 'cat' => 'Storage', 'price' => '109', 'old' => '139', 'badge' => 'Fast', 'stock' => true, 'desc' => 'Small, fast storage for projects and backups.'],
            ['id' => 15, 'name' => 'Wi-Fi 6 Router', 'cat' => 'Networking', 'price' => '129', 'old' => '159', 'badge' => 'Connectivity', 'stock' => true, 'desc' => 'A modern router for a faster, steadier home network.'],
            ['id' => 16, 'name' => 'Aluminium Laptop Stand', 'cat' => 'Accessories', 'price' => '44', 'old' => '55', 'badge' => 'Desk upgrade', 'stock' => true, 'desc' => 'Lifts your laptop to eye level for a tidier, more comfortable desk.'],
            ['id' => 17, 'name' => 'Laptop Cooling Stand', 'cat' => 'Accessories', 'price' => '35', 'old' => '45', 'badge' => 'Workstation', 'stock' => false, 'desc' => 'Extra airflow for long gaming and editing sessions.'],
            ['id' => 18, 'name' => 'Everyday Tech Backpack', 'cat' => 'Accessories', 'price' => '69', 'old' => '85', 'badge' => 'Daily carry', 'stock' => true, 'desc' => 'A padded backpack for your laptop and daily things.'],
        ];
    }

    private function baselineProducts(): array
    {
        return [];
    }

    private function baselineCategories(): array
    {
        return ['All', 'Laptops', 'Accessories', 'Monitors', 'Gaming', 'Audio', 'Streaming', 'Storage', 'Networking'];
    }

    private function fleet(): array
    {
        return [
            ['pid' => 1, 'k' => 'Work', 'h' => 'Find the right<br>machine for work.', 'p' => 'Browse the live catalogue for machines suited to everyday work.', 'hue' => '#2f6bff', 'img' => '/assets/img/product-placeholder.svg', 'cols' => []],
            ['pid' => 2, 'k' => 'Play', 'h' => 'Build a setup<br>for play.', 'p' => 'Browse the live catalogue for gaming laptops and gear.', 'hue' => '#e11d48', 'img' => '/assets/img/product-placeholder.svg', 'cols' => []],
            ['pid' => 3, 'k' => 'Create', 'h' => 'Make room<br>for ideas.', 'p' => 'Browse the live catalogue for creator machines and accessories.', 'hue' => '#8b5cf6', 'img' => '/assets/img/product-placeholder.svg', 'cols' => []],
        ];
    }

    private function content(): array
    {
        return [
            'hero' => [
                'wordmark_text' => 'EASY TECH',
                'wordmark_palette' => ['#2f6bff', '#8b5cf6', '#ec4899', '#f59e0b', '#14b8a6'],
                'title' => 'Every machine.<br>One easy store.',
                'copy' => 'Laptops, gaming rigs and the gear around them, picked by people who build PCs for a living.',
                'secondTitle' => 'Open it up.',
                'secondCopy' => 'Thin, fast and ready for a full day of work.',
                'thirdTitle' => 'Every angle<br>looks good.',
                'thirdCopy' => 'Turn it, fold it, flip it. Then pick the one that fits you.',
                'slides' => [
                    ['img' => '/assets/img/easytech-hero.webp', 'title' => 'Work, without limits', 'subtitle' => 'Easy Tech Workspace'],
                    ['img' => '/assets/img/easytech-hero.webp', 'title' => 'Built to play', 'subtitle' => 'Easy Tech Gaming'],
                    ['img' => '/assets/img/easytech-hero.webp', 'title' => 'Made to create', 'subtitle' => 'Easy Tech Studio'],
                ],
                'tags' => [],
            ],
            'fleet' => [
                'kind' => 'Work',
                'title' => 'Slim. Silent.<br>All day.',
                'copy' => 'For documents, meetings and long days away from a socket.',
            ],
            'story' => [
                'title' => 'Technology is better<br>when <em>someone local</em> stands behind it.',
                'cells' => [
                    ['class' => 'c1 rvl', 'big' => '', 'title' => 'Custom gaming PCs,<br>built to order.', 'copy' => 'Pick the parts or tell us your budget. We assemble, test and tune it before it leaves the shop.'],
                    ['class' => 'c2 rvr', 'big' => '1:1', 'title' => 'Advice from builders.', 'copy' => 'Not sure which laptop or GPU fits? Ask. We answer in plain language.'],
                    ['class' => 'c3 rvl', 'big' => '', 'title' => 'Delivery options at checkout.', 'copy' => 'The delivery cost is matched to your city before you place an order.'],
                    ['class' => 'c4 rv', 'big' => '', 'title' => 'Check warranty details.', 'copy' => 'Current warranty information is available from the store team.'],
                    ['class' => 'c5 rvr', 'big' => '', 'title' => 'Payment options shown at checkout.', 'copy' => 'Only payment methods that are available for this store are displayed.'],
                ],
            ],
            'shop' => [
                'title' => 'The shop.',
                'copy' => 'Laptops, gaming gear and everything for the desk.',
                'placeholder' => 'Search laptops, mice, monitors',
            ],
            'services' => [
                'title' => 'We sell it.<br>We also keep it running.',
                'items' => [
                    ['icon' => '⚙', 'title' => 'PC setup and upgrades', 'copy' => 'More memory, a faster drive or a new graphics card. We fit it and test it.'],
                    ['icon' => '✦', 'title' => 'Cleaning and repair', 'copy' => 'Overheating, slow boots or a dead fan. We find the cause and fix it.'],
                    ['icon' => '?', 'title' => 'Buying advice', 'copy' => 'Tell us what you do and what you can spend. We point you to the right machine.'],
                ],
            ],
            'cta' => [
                'title' => 'Find your next machine.',
                'copy' => 'Visit the shop or order online. We deliver across Addis Ababa.',
            ],
        ];
    }
}
