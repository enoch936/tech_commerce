<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function show(string $slug): View
    {
        $page = CmsPage::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('storefront.page', compact('page'));
    }

    public function contact(): View
    {
        return view('storefront.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        ContactMessage::query()->create(array_merge($data, ['status' => 'new']));

        return back()->with('success', 'Message received. Our team will respond shortly.');
    }
}
