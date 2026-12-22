<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ContactMessage::class);

        $messages = ContactMessage::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('message', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()));

        match ($request->string('sort')->toString()) {
            'oldest' => $messages->oldest(),
            'name' => $messages->orderBy('name')->orderByDesc('id'),
            default => $messages->latest(),
        };

        $messages = $messages->paginate(20)
            ->withQueryString();

        return view('admin.messages.index', compact('messages'));
    }

    public function update(UpdateMessageRequest $request, ContactMessage $message): RedirectResponse
    {
        $this->authorize('update', $message);

        $data = $request->validated();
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
