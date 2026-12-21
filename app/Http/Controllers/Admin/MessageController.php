<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ContactMessage::class);

        $messages = ContactMessage::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.messages.index', compact('messages'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $this->authorize('update', $message);

        $data = $request->validate(['status' => ['required', 'string', 'in:new,read,resolved']]);
        $message->update(['status' => $data['status']]);
        $this->audit('contact_message_updated', $message, null, ['status' => $data['status']]);

        return back()->with('success', 'Message status updated.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $this->authorize('delete', $message);
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
