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
}
