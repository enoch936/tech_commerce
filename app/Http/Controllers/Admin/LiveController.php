<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\AdminLiveStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveController extends Controller
{
    public function __construct(private readonly AdminLiveStateService $liveState) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->liveState->snapshot($this->adminUser($request)));
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        $user = $this->adminUser($request);
        abort_unless(
            $notification->user_id === $user->id && $notification->channel === 'admin',
            404
        );

        $notification->forceFill(['read_at' => $notification->read_at ?? now()])->save();

        return response()->json(['read' => true]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->adminUser($request)->notifications()
            ->where('channel', 'admin')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }

    private function adminUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
