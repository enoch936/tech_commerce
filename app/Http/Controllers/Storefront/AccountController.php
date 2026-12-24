<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CommerceException;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\UserSession;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\AuditLogger;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly AuditLogger $audit,
    ) {}

    public function profile(Request $request): View
    {
        $user = $request->user();
        $addresses = Address::query()->where('user_id', $user->id)->latest()->get();
        $wishlist = Wishlist::query()->where('user_id', $user->id)->first();
        $wishlistItems = $wishlist
            ? WishlistItem::query()->with('product')->where('wishlist_id', $wishlist->id)->get()
            : collect();
        $ordersCount = Order::query()->where('user_id', $user->id)->count();

        return view('storefront.account', compact('user', 'addresses', 'wishlistItems', 'ordersCount'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $user->update([
            'name' => trim($data['name']),
            'phone' => $data['phone'] ? trim($data['phone']) : null,
        ]);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        if (! Hash::check($data['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();
        $user->tokens()->delete();
        UserSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', '!=', $request->session()->getId())
            ->whereNull('logged_out_at')
            ->update(['logged_out_at' => now()]);
        $this->audit->record('auth_password_changed', $user, null, null, (int) $user->id);

        return back()->with('success', 'Password updated.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:2'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Address::query()->where('user_id', $user->id)->update(['is_default' => false]);
        }

        Address::query()->create(array_merge($data, [
            'user_id' => $user->id,
            'country' => strtoupper((string) ($data['country'] ?? 'ET')),
            'is_default' => $request->boolean('is_default'),
        ]));

        return back()->with('success', 'Address saved.');
    }

    public function destroyAddress(Address $address, Request $request): RedirectResponse
    {
        abort_if((int) $address->user_id !== (int) $request->user()->id, 404);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    public function toggleWishlist(Product $product, Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $wishlist = Wishlist::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => 'Saved items'],
        );

        $existing = WishlistItem::query()
            ->where('wishlist_id', $wishlist->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist.']);
            }

            return back()->with('success', 'Removed from wishlist.');
        }

        WishlistItem::query()->create([
            'wishlist_id' => $wishlist->id,
            'product_id' => $product->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'wishlisted' => true, 'message' => 'Saved to wishlist.']);
        }

        return back()->with('success', 'Saved to wishlist.');
    }

    public function storeReview(Product $product, Request $request): RedirectResponse
    {
        $user = $request->user();
        $purchasedOrder = Order::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['paid', 'processing', 'shipped', 'delivered'])
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->first();

        if (! $purchasedOrder) {
            return back()->withErrors(['review' => 'Only verified buyers of this product can leave a review.']);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Review::query()->updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $user->id],
            [
                'order_id' => $purchasedOrder->id,
                'rating' => (int) $data['rating'],
                'title' => $data['title'] ?? null,
                'body' => trim($data['body']),
                'is_approved' => false,
                'is_verified_purchase' => true,
            ],
        );

        return back()->with('success', 'Thank you. Your review is pending moderation.');
    }

    public function orders(Request $request): View
    {
        $user = $request->user();
        $orders = $this->orders->forUser((int) data_get($user, 'id', 0), 15);

        return view('storefront.orders', [
            'orders' => $orders,
        ]);
    }

    public function cancelOrder(int $order, Request $request): RedirectResponse
    {
        try {
            $this->orders->cancel((int) data_get($request->user(), 'id', 0), $order);

            return redirect()->route('orders.index')->with('success', 'Order cancelled.');
        } catch (CommerceException $exception) {
            return redirect()->route('orders.index')->withErrors(['order' => $exception->getMessage()]);
        }
    }

    public function showTrack(): View
    {
        return view('storefront.track', ['order' => null]);
    }

    public function track(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:64'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        try {
            $order = $this->orders->track($data['order_number'], $data['email']);

            return view('storefront.track', ['order' => $order]);
        } catch (CommerceException) {
            return back()
                ->withInput($request->only('order_number', 'email'))
                ->withErrors(['order_number' => 'We could not find an order matching that number and email.']);
        }
    }
}
