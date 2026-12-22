<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SubmitContactRequest;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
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

    public function submitContact(SubmitContactRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ContactMessage::query()->create(array_merge($data, ['status' => 'new']));

        return back()->with('success', 'Message received. Our team will respond shortly.');
    }
}
