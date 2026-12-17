<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($n) => [
                'id' => $n->id,
                'message' => $n->data['message'],
                'lue' => $n->read_at !== null,
                'date' => $n->created_at->toDateTimeString(),
            ]);

        return response()->json($notifications);
    }

    public function markAsRead(Request $request, string $notification)
    {
        // La relation notifications() garantit qu'un utilisateur ne peut marquer
        // comme lue qu'une notification qui lui appartient.
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['message' => 'Notification marquée comme lue.']);
    }
}
