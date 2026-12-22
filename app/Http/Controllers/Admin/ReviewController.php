<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Review::class);

        $reviews = Review::query()
            ->with(['product', 'user'])
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('title', 'like', $term)
                        ->orWhere('body', 'like', $term)
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', $term))
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->when(in_array($request->input('status'), ['approved', 'pending'], true), fn ($q) => $q->where('is_approved', $request->string('status')->toString() === 'approved'));

        match ($request->string('sort')->toString()) {
            'rating' => $reviews->orderByDesc('rating')->orderByDesc('id'),
            'oldest' => $reviews->oldest(),
            default => $reviews->latest(),
        };

        $reviews = $reviews->paginate(20)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $data = $request->validate([
            'is_approved' => ['nullable', 'boolean'],
            'admin_reply' => ['nullable', 'string', 'max:2000'],
        ]);

        $approved = $request->has('is_approved') ? $request->boolean('is_approved') : $review->is_approved;
        $reply = array_key_exists('admin_reply', $data) ? trim((string) $data['admin_reply']) : $review->admin_reply;

        $review->update([
            'is_approved' => $approved,
            'approved_at' => $approved ? ($review->approved_at ?: now()) : null,
            'admin_reply' => $reply !== '' ? $reply : null,
            'replied_at' => $reply !== '' ? now() : $review->replied_at,
        ]);

        $this->audit('review_moderated', $review, null, ['is_approved' => $approved]);

        return back()->with('success', 'Review updated.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);
        $this->audit('review_deleted', $review, ['product_id' => $review->product_id], null);
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
