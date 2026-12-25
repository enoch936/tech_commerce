<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Models\CustomerProductPhoto;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\CatalogService;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class StorefrontController extends ApiController
{
    public function bootstrap(Request $request, CatalogService $catalog): JsonResponse
    {
        $config = HomepageSection::query()->where('key', 'reference_config')->where('is_active', true)->value('content');
        $products = $catalog->products(['per_page' => 100, 'sort' => 'featured']);
        $items = collect($products->items())->map(function (array $p): array {
            $specs = collect($p['attributes'] ?? [])->pluck('value')->filter()->values()->all();
            if ($specs === []) {
                $specs = array_values(array_filter(preg_split('/\s*\|\s*/', (string) ($p['short_description'] ?? '')) ?: []));
            }
            $images = collect($p['images'] ?? [])->map(fn ($img) => [
                'url' => $img['url'],
                'alt' => $img['alt'] ?? $p['name'],
                'colour' => $img['colour_option_value_id'] ?? null,
                'variant' => $img['product_variant_id'] ?? null,
            ])->values()->all();
            $colours = [];
            foreach (($p['options'] ?? []) as $opt) {
                $slug = strtolower((string) ($opt['slug'] ?? $opt['name'] ?? ''));
                if (in_array($slug, ['colour', 'color'], true)) {
                    foreach (($opt['values'] ?? []) as $v) {
                        $colours[] = ['id' => $v['id'], 'name' => $v['value'], 'hex' => $v['hex'] ?: '#4b4f58'];
                    }
                }
            }
            $variants = [];
            foreach (($p['variants'] ?? []) as $v) {
                $colourValueId = null;
                foreach (($v['option_values'] ?? []) as $ov) {
                    $colourValueId = $ov['id'] ?? $colourValueId;
                }
                $variants[] = [
                    'id' => $v['id'],
                    'name' => $v['name'],
                    'price' => (float) $v['price'],
                    'compare' => $v['compare_at_price'] !== null ? (float) $v['compare_at_price'] : null,
                    'stock' => (int) $v['stock'],
                    'colour_option_value_id' => $colourValueId,
                ];
            }
            $pair = $p['pair_product_id'] ?? null;
            $icon = $p['icon_key'] ?? 'ic-all';
            $taxonomy = $p['taxonomy'] ?? [];
            if (!is_array($taxonomy)) { $taxonomy = []; }
            return [
                'id' => (int) $p['id'],
                'n' => $p['name'],
                'slug' => $p['slug'],
                'c' => $p['category']['name'] ?? '',
                'p' => (float) $p['price'],
                'old' => $p['compare_at_price'] !== null ? (float) $p['compare_at_price'] : null,
                't' => $icon,
                's' => $specs,
                'stock' => (int) $p['stock'],
                'best' => (bool) ($p['is_best_seller'] ?? false),
                'pair' => $pair,
                'order' => (int) ($p['display_order'] ?? 0),
                'img' => $p['primary_image_url'],
                'images' => $images,
                'colours' => $colours,
                'variants' => $variants,
                'taxonomy' => array_values($taxonomy),
                'type' => data_get($p, 'meta.type', data_get($p, 'type_name', '')),
            ];
        })->sortBy('order')->values()->all();

        $services = Service::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->name, 'slug' => $s->slug, 'description' => $s->description, 'image' => $s->image_url])
            ->all();
        $banners = \App\Models\Banner::query()->where('is_active', true)->orderBy('placement')->orderBy('sort_order')->get()
            ->map(fn ($b) => ['placement' => $b->placement, 'title' => $b->title, 'subtitle' => $b->subtitle, 'image' => $b->image_url, 'link' => $b->link_url, 'button' => $b->button_text, 'sort' => $b->sort_order])
            ->all();

        $wishlistIds = $this->wishlistProductIds($request);
        $recentIds = $this->recentProductIds($request);

        return response()->json([
            'config' => $config ?: new \stdClass(),
            'products' => $items,
            'services' => $services,
            'banners' => $banners,
            'wishlist' => $wishlistIds,
            'recent' => $recentIds,
            'user' => Auth::user() ? ['name' => Auth::user()->name, 'email' => Auth::user()->email] : null,
        ]);
    }

    public function wishlist(Request $request): JsonResponse
    {
        return response()->json(['ids' => $this->wishlistProductIds($request)]);
    }

    public function toggleWishlist(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $productId = (int) $data['product_id'];
        $user = Auth::user();

        if ($user) {
            $wishlist = Wishlist::query()->firstOrCreate(['user_id' => $user->id], ['name' => 'Saved items', 'is_default' => true]);
            $existing = WishlistItem::query()->where('wishlist_id', $wishlist->id)->where('product_id', $productId)->first();
            if ($existing) { $existing->delete(); $on = false; }
            else { WishlistItem::query()->create(['wishlist_id' => $wishlist->id, 'product_id' => $productId]); $on = true; }
        } else {
            $sid = $this->sessionId($request);
            $wishlist = Wishlist::query()->firstOrCreate(['session_id' => $sid, 'user_id' => null], ['name' => 'Saved items', 'is_default' => true]);
            $existing = WishlistItem::query()->where('wishlist_id', $wishlist->id)->where('product_id', $productId)->first();
            if ($existing) { $existing->delete(); $on = false; }
            else { WishlistItem::query()->create(['wishlist_id' => $wishlist->id, 'product_id' => $productId]); $on = true; }
        }

        return $this->withSessionCookie($request, response()->json(['ok' => true, 'wishlisted' => $on, 'ids' => $this->wishlistProductIds($request)]));
    }

    public function recordView(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $user = Auth::user();
        $sid = $this->sessionId($request);
        ProductView::query()->create([
            'product_id' => (int) $data['product_id'],
            'user_id' => $user?->id,
            'session_id' => $user ? null : $sid,
            'viewed_at' => now(),
        ]);
        return $this->withSessionCookie($request, response()->json(['ok' => true, 'ids' => $this->recentProductIds($request)]));
    }

    public function recent(Request $request): JsonResponse
    {
        return $this->withSessionCookie($request, response()->json(['ids' => $this->recentProductIds($request)]));
    }

    public function serviceRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $sr = ServiceRequest::query()->create($data);
        return response()->json(['ok' => true, 'id' => $sr->id], 201);
    }

    public function review(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:2000'],
            'title' => ['nullable', 'string', 'max:150'],
        ]);
        $user = Auth::user();
        $verified = false;
        $orderId = null;
        if ($user) {
            $order = \App\Models\Order::query()
                ->where('user_id', $user->id)
                ->whereIn('status', ['paid', 'processing', 'shipped', 'delivered'])
                ->whereHas('items', fn ($q) => $q->where('product_id', $data['product_id']))
                ->latest('id')->first();
            if ($order) { $verified = true; $orderId = $order->id; }
        }
        // Allow public reviews (unverified) for the reference storefront demo-like UX but mark verified only when purchased.
        // If a verified buyer exists, attach order and verified flag. Otherwise store as unverified (not auto-approved).
        $review = Review::query()->create([
            'product_id' => (int) $data['product_id'],
            'user_id' => $user?->id,
            'order_id' => $orderId,
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => trim($data['body']),
            'is_approved' => $verified, // only verified auto-shown; others await moderation
            'is_verified_purchase' => $verified,
        ]);
        return response()->json([
            'ok' => true,
            'review' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'body' => $review->body,
                'verified' => $review->is_verified_purchase,
                'approved' => $review->is_approved,
            ],
            'message' => $verified ? 'Review posted.' : 'Review submitted for moderation.',
        ], 201);
    }

    public function productReviews(Product $product): JsonResponse
    {
        $reviews = Review::query()
            ->where('product_id', $product->id)
            ->where('is_approved', true)
            ->orderByDesc('id')->limit(30)->get()
            ->map(fn (Review $r) => [
                'id' => $r->id,
                'rating' => (int) $r->rating,
                'title' => $r->title,
                'body' => $r->body,
                'verified' => (bool) $r->is_verified_purchase,
                'date' => optional($r->created_at)->format('M Y'),
            ])->all();
        return response()->json(['reviews' => $reviews]);
    }

    public function uploadCustomerPhoto(Request $request, Product $product, SecureUploadService $uploads): JsonResponse
    {
        $request->validate(['photo' => ['required', 'file', 'max:5120']]);
        $file = $request->file('photo');
        if (!$file) {
            return response()->json(['message' => 'No photo uploaded.'], 422);
        }
        try {
            $stored = $uploads->storeImage($file, 'uploads/customer-photos/products/'.$product->id);
        } catch (\Throwable $e) {
            $status = $e instanceof CommerceException ? $e->status() : 422;
            return response()->json(['message' => $e->getMessage()], $status);
        }
        $photo = CustomerProductPhoto::query()->create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'session_id' => Auth::check() ? null : $this->sessionId($request),
            'url' => $stored['url'],
        ]);
        return $this->withSessionCookie($request, response()->json(['ok' => true, 'url' => $photo->url, 'id' => $photo->id], 201));
    }

    private function sessionId(Request $request): string
    {
        $sid = $request->cookie('et_sid') ?: $request->header('X-Storefront-Session');
        if (!is_string($sid) || $sid === '' || strlen($sid) > 128) {
            $sid = (string) Str::uuid();
        }
        $request->attributes->set('et_sid', $sid);
        return $sid;
    }

    private function withSessionCookie(Request $request, JsonResponse $response): JsonResponse
    {
        $sid = $request->attributes->get('et_sid') ?: $request->cookie('et_sid');
        if (is_string($sid) && $sid !== '') {
            $secure = (bool) (config('session.secure') ?? app()->isProduction());
            $response->headers->set('X-Storefront-Session', $sid);
            $response->withCookie(cookie('et_sid', $sid, 60 * 24 * 30, '/', config('session.domain'), $secure, true, false, 'lax'));
        }
        return $response;
    }

    public function product(Product $product): JsonResponse
    {
        $p = $product->loadMissing([
            'category:id,name,group_name,type_name',
            'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')->select('id', 'product_id', 'url', 'alt_text', 'sort_order', 'is_primary', 'colour_option_value_id', 'product_variant_id'),
            'attributes:id,product_id,name,value,sort_order',
            'variants:id,product_id,name,price,compare_at_price,currency,stock_quantity,is_active',
            'variants.optionValues:id,value,hex',
            'options.values:id,product_option_id,value,slug,hex,sort_order',
        ]);

        $specs = $p->attributes->pluck('value')->filter()->values()->all();
        if ($specs === []) {
            $specs = array_values(array_filter(preg_split('/\s*\|\s*/', (string) ($p->short_description ?? '')) ?: []));
        }
        $images = $p->images->map(fn ($img) => [
            'url' => $img->url,
            'alt' => $img->alt_text ?: $p->name,
            'colour' => $img->colour_option_value_id,
            'variant' => $img->product_variant_id,
        ])->values()->all();
        $colours = [];
        foreach ($p->options as $opt) {
            $slug = strtolower((string) ($opt->slug ?? $opt->name ?? ''));
            if (in_array($slug, ['colour', 'color'], true)) {
                foreach ($opt->values as $v) {
                    $colours[] = ['id' => $v->id, 'name' => $v->value, 'hex' => $v->hex ?: '#4b4f58'];
                }
            }
        }
        $variants = $p->variants->map(fn ($v) => [
            'id' => $v->id,
            'name' => $v->name,
            'price' => (float) $v->price,
            'compare' => $v->compare_at_price !== null ? (float) $v->compare_at_price : null,
            'stock' => (int) $v->stock_quantity,
            'colour_option_value_id' => optional($v->optionValues->first())->id,
        ])->values()->all();
        $taxonomy = data_get($p, 'meta.taxonomy', []);
        if (! is_array($taxonomy)) {
            $taxonomy = [];
        }
        $primary = optional($p->images->firstWhere('is_primary', true) ?: $p->images->first())->url ?: $p->primary_image_url ?: '/assets/img/product-placeholder.svg';

        return response()->json([
            'product' => [
                'id' => $p->id,
                'n' => $p->name,
                'slug' => $p->slug,
                'c' => $p->category?->name ?? '',
                'p' => (float) $p->price,
                'old' => $p->compare_at_price ? (float) $p->compare_at_price : null,
                's' => $specs,
                'stock' => (int) ($p->variants->sum('stock_quantity') ?: $p->stock_quantity),
                'best' => (bool) $p->is_best_seller,
                'pair' => $p->pair_product_id,
                'img' => $primary,
                'images' => $images,
                'colours' => $colours,
                'variants' => $variants,
                'taxonomy' => array_values($taxonomy),
                'type' => data_get($p->meta, 'type', ''),
            ],
        ]);
    }

    private function wishlistProductIds(Request $request): array
    {
        $user = Auth::user();
        if ($user) {
            $wishlist = Wishlist::query()->where('user_id', $user->id)->first();
        } else {
            $sid = $request->attributes->get('et_sid') ?: $request->cookie('et_sid') ?: $request->header('X-Storefront-Session');
            $wishlist = (is_string($sid) && $sid !== '') ? Wishlist::query()->where('session_id', $sid)->whereNull('user_id')->first() : null;
        }
        if (!$wishlist) return [];
        return WishlistItem::query()->where('wishlist_id', $wishlist->id)->orderByDesc('id')->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }

    private function recentProductIds(Request $request): array
    {
        $user = Auth::user();
        $query = ProductView::query()->orderByDesc('viewed_at')->orderByDesc('id');
        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $sid = $request->attributes->get('et_sid') ?: $request->cookie('et_sid') ?: $request->header('X-Storefront-Session');
            if (!is_string($sid) || $sid === '') return [];
            $query->where('session_id', $sid)->whereNull('user_id');
        }
        return $query->limit(12)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
