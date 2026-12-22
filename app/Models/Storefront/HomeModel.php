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
            $img = $this->imageId($rawUrl);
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
            $safeImage = (str_starts_with($rawUrl, 'https://') || str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, '/'))
                ? $rawUrl
                : "https://images.unsplash.com/{$img}?auto=format&fit=crop&w=900&q=80";

            return [
                'id' => $realId,
                'slug' => (string) data_get($p, 'slug', ''),
                'name' => (string) data_get($p, 'name', ''),
                'cat' => (string) (data_get($p, 'category.name') ?: 'Uncategorized'),
                'price' => (float) $price,
                'old' => $old !== null ? (float) $old : null,
                'rating' => (float) data_get($p, 'rating_average', 0),
                'reviews' => (int) data_get($p, 'rating_count', 0),
                'badge' => (string) (data_get($p, 'badge') ?: ''),
                'stock' => (bool) data_get($p, 'is_in_stock', false),
                'img' => $img,
                'image_url' => $safeImage,
                'desc' => (string) (data_get($p, 'short_description') ?: data_get($p, 'description') ?: ''),
            ];
        })->values()->all();

        $fleet = array_map(function (array $item) use ($homeIdMap, $mapped): array {
            $homePid = (int) ($item['pid'] ?? 0);
            $realId = $homeIdMap[$homePid] ?? ($mapped[0]['id'] ?? $homePid);

            return array_merge($item, ['pid' => $realId]);
        }, $this->fleet());

        return [
            'products' => $mapped,
            'fleet' => $fleet,
            'categories' => $categories ?: ['All'],
            'content' => $this->content(),
        ];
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

    private function imageId(string $url): string
    {
        if (preg_match('#unsplash\.com/(photo-[^?]+)#', $url, $m)) {
            return $m[1];
        }

        return 'photo-1496181133206-80ce9b88a853';
    }

    private function baselineProducts(): array
    {
        return [
            ['id' => 1, 'name' => 'Aero 14 Ultrabook', 'cat' => 'Laptops', 'price' => '849', 'old' => '999', 'rating' => '4.8', 'reviews' => 64, 'badge' => 'New', 'stock' => true, 'img' => 'photo-1496181133206-80ce9b88a853', 'desc' => 'A light 14-inch laptop with a sharp display and a battery that lasts the whole workday.'],
            ['id' => 2, 'name' => 'Forge 16 Gaming Laptop', 'cat' => 'Laptops', 'price' => '1399', 'old' => '1599', 'rating' => '4.9', 'reviews' => 48, 'badge' => 'Top rated', 'stock' => true, 'img' => 'photo-1593642632823-8f785ba67e45', 'desc' => 'A 16-inch gaming laptop with a fast screen and a dedicated graphics card.'],
            ['id' => 3, 'name' => 'Studio 15 Creator Laptop', 'cat' => 'Laptops', 'price' => '1199', 'old' => '1349', 'rating' => '4.7', 'reviews' => 35, 'badge' => 'For creators', 'stock' => true, 'img' => 'photo-1517336714731-489689fd1ca8', 'desc' => 'A colour-accurate display and plenty of power for editing photos and video.'],
            ['id' => 4, 'name' => 'Keychron-style Mechanical Keyboard', 'cat' => 'Accessories', 'price' => '89', 'old' => '109', 'rating' => '4.9', 'reviews' => 142, 'badge' => 'Bestseller', 'stock' => true, 'img' => 'photo-1595225476474-87563907a212', 'desc' => 'A mechanical keyboard with a firm, satisfying feel for typing and play.'],
            ['id' => 5, 'name' => 'Precision Wireless Mouse', 'cat' => 'Accessories', 'price' => '39', 'old' => '49', 'rating' => '4.8', 'reviews' => 96, 'badge' => 'Popular', 'stock' => true, 'img' => 'photo-1527814050087-3793815479db', 'desc' => 'Comfortable wireless control with precise tracking.'],
            ['id' => 6, 'name' => 'USB-C 8-in-1 Hub', 'cat' => 'Accessories', 'price' => '54', 'old' => '69', 'rating' => '4.7', 'reviews' => 62, 'badge' => 'Essential', 'stock' => true, 'img' => 'photo-1625842268584-8f3296236761', 'desc' => 'Adds the ports your laptop is missing in one small aluminium hub.'],
            ['id' => 7, 'name' => 'Ultra-wide Monitor 29"', 'cat' => 'Monitors', 'price' => '279', 'old' => '329', 'rating' => '4.9', 'reviews' => 74, 'badge' => 'Top rated', 'stock' => true, 'img' => 'photo-1527443224154-c4a3942d3acf', 'desc' => 'A wide screen for multitasking, creative work and films.'],
            ['id' => 8, 'name' => 'Wireless Gaming Controller', 'cat' => 'Gaming', 'price' => '59', 'old' => '75', 'rating' => '4.7', 'reviews' => 103, 'badge' => 'Gaming', 'stock' => true, 'img' => 'photo-1606144042614-b2417e99c4e3', 'desc' => 'Responsive controls that stay comfortable in long sessions.'],
            ['id' => 9, 'name' => 'RGB Gaming Headset', 'cat' => 'Gaming', 'price' => '74', 'old' => '89', 'rating' => '4.6', 'reviews' => 79, 'badge' => 'Gaming', 'stock' => true, 'img' => 'photo-1599669454699-248893623440', 'desc' => 'Clear sound and a clean mic for team play and streaming.'],
            ['id' => 10, 'name' => 'Extended Desk Mat', 'cat' => 'Gaming', 'price' => '29', 'old' => '39', 'rating' => '4.6', 'reviews' => 72, 'badge' => 'Desk setup', 'stock' => true, 'img' => 'photo-1615663245857-ac93bb7c39e7', 'desc' => 'A big smooth surface for your keyboard and mouse.'],
            ['id' => 11, 'name' => 'Studio Over-Ear Headphones', 'cat' => 'Audio', 'price' => '119', 'old' => '149', 'rating' => '4.8', 'reviews' => 87, 'badge' => "Editor's pick", 'stock' => true, 'img' => 'photo-1505740420928-5e560c06d30e', 'desc' => 'Comfortable headphones for music, calls and focus.'],
            ['id' => 12, 'name' => 'USB Condenser Microphone', 'cat' => 'Streaming', 'price' => '89', 'old' => '109', 'rating' => '4.8', 'reviews' => 66, 'badge' => 'Creator pick', 'stock' => true, 'img' => 'photo-1590602847861-f357a9332bbc', 'desc' => 'Clear desktop audio for calls, podcasts and streams.'],
            ['id' => 13, 'name' => '1080p Streaming Webcam', 'cat' => 'Streaming', 'price' => '58', 'old' => '72', 'rating' => '4.5', 'reviews' => 49, 'badge' => 'Creator gear', 'stock' => true, 'img' => 'photo-1587829741301-dc798b83add3', 'desc' => 'A sharp camera for meetings, classes and live streams.'],
            ['id' => 14, 'name' => 'Portable SSD 1TB', 'cat' => 'Storage', 'price' => '109', 'old' => '139', 'rating' => '4.9', 'reviews' => 131, 'badge' => 'Fast', 'stock' => true, 'img' => 'photo-1597872200969-2b65d56bd16b', 'desc' => 'Small, fast storage for projects and backups.'],
            ['id' => 15, 'name' => 'Wi-Fi 6 Router', 'cat' => 'Networking', 'price' => '129', 'old' => '159', 'rating' => '4.6', 'reviews' => 43, 'badge' => 'Connectivity', 'stock' => true, 'img' => 'photo-1606904825846-647eb07f5be2', 'desc' => 'A modern router for a faster, steadier home network.'],
            ['id' => 16, 'name' => 'Aluminium Laptop Stand', 'cat' => 'Laptops', 'price' => '44', 'old' => '55', 'rating' => '4.7', 'reviews' => 88, 'badge' => 'Desk upgrade', 'stock' => true, 'img' => 'photo-1527864550417-7fd91fc51a46', 'desc' => 'Lifts your laptop to eye level for a tidier, more comfortable desk.'],
            ['id' => 17, 'name' => 'Laptop Cooling Stand', 'cat' => 'Laptops', 'price' => '35', 'old' => '45', 'rating' => '4.4', 'reviews' => 37, 'badge' => 'Workstation', 'stock' => false, 'img' => 'photo-1588872657578-7efd1f1555ed', 'desc' => 'Extra airflow for long gaming and editing sessions.'],
            ['id' => 18, 'name' => 'Everyday Tech Backpack', 'cat' => 'Laptops', 'price' => '69', 'old' => '85', 'rating' => '4.6', 'reviews' => 56, 'badge' => 'Daily carry', 'stock' => true, 'img' => 'photo-1553062407-98eeb64c6a62', 'desc' => 'A padded backpack for your laptop and daily things.'],
        ];
    }

    private function baselineCategories(): array
    {
        return ['All', 'Laptops', 'Accessories', 'Monitors', 'Gaming', 'Audio', 'Streaming', 'Storage', 'Networking'];
    }

    private function fleet(): array
    {
        return [
            ['pid' => 1, 'k' => 'Work', 'h' => 'Slim. Silent.<br>All day.', 'p' => 'For documents, meetings and long days away from a socket.', 'hue' => '#2f6bff', 'img' => 'photo-1496181133206-80ce9b88a853', 'cols' => [['Silver', '#c9cbd2'], ['Space grey', '#4a4b52'], ['Midnight', '#1b2540']]],
            ['pid' => 2, 'k' => 'Play', 'h' => 'Fast enough<br>to win.', 'p' => 'A high refresh screen and serious graphics for the games you love.', 'hue' => '#e11d48', 'img' => 'photo-1593305841991-05c297ba4575', 'cols' => [['Black', '#1a1a1d'], ['Crimson', '#b01234'], ['Arctic', '#e8eaee']]],
            ['pid' => 3, 'k' => 'Create', 'h' => 'Made for<br>your best work.', 'p' => 'Colour-true screens and power for editing, design and music.', 'hue' => '#8b5cf6', 'img' => 'photo-1517336714731-489689fd1ca8', 'cols' => [['Graphite', '#3a3a40'], ['Violet', '#6d4bd8'], ['Sand', '#d9cdb6']]],
        ];
    }

    private function content(): array
    {
        return [
            'hero' => [
                'wordmark_text' => 'EASY TECH',
                'wordmark_palette' => ['#2f6bff', '#8b5cf6', '#ec4899', '#f59e0b', '#14b8a6'],
                'chips' => ['Laptops', 'Gaming PCs', 'Parts', 'Setup help'],
                'title' => 'Every machine.<br>One easy store.',
                'copy' => 'Laptops, gaming rigs and the gear around them, picked by people who build PCs for a living.',
                'secondTitle' => 'Open it up.',
                'secondCopy' => 'Thin, fast and ready for a full day of work.',
                'thirdTitle' => 'Every angle<br>looks good.',
                'thirdCopy' => 'Turn it, fold it, flip it. Then pick the one that fits you.',
                'slides' => [
                    ['img' => 'photo-1498050108023-c5249f4df085', 'title' => 'Work, without limits', 'subtitle' => 'Easy Tech Workspace'],
                    ['img' => 'photo-1593305841991-05c297ba4575', 'title' => 'Built to play', 'subtitle' => 'Easy Tech Gaming'],
                    ['img' => 'photo-1496181133206-80ce9b88a853', 'title' => 'Made to create', 'subtitle' => 'Easy Tech Studio'],
                ],
                'tags' => [
                    ['class' => 'a', 'id' => 'tagA', 'text' => 'Up to 20 hours', 'small' => 'All-day battery'],
                    ['class' => 'b', 'id' => 'tagB', 'text' => 'Sharp 2K display', 'small' => 'Bright and colour-accurate'],
                    ['class' => 'c', 'id' => 'tagC', 'text' => 'Fast SSD storage', 'small' => 'Starts in seconds'],
                ],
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
                    ['class' => 'c3 rvl', 'big' => '48h', 'title' => 'Fast local delivery.', 'copy' => 'Orders inside Addis Ababa move quickly.'],
                    ['class' => 'c4 rv', 'big' => '12m', 'title' => 'Warranty on every machine.', 'copy' => 'If something goes wrong, we fix it here.'],
                    ['class' => 'c5 rvr', 'big' => '', 'title' => 'Pay the way you already do.', 'copy' => 'Telebirr, CBE Birr or card. Simple and quick.'],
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
