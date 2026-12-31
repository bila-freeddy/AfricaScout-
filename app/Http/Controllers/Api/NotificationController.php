<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = Notification::where('user_id', $request->user()->id)->latest('id');

        if ($request->boolean('unread_only')) {
            $query->where('is_read', false);
        }

        $notifications = $query->get();

        return response()->json([
            'success' => true,
            'data' => $notifications,
            'unread_count' => $notifications->where('is_read', false)->count(),
        ]);
    }

    public function markAsRead(Request $request, int $notification)
    {
        // 404 pour la notification d'un autre utilisateur : on ne révèle pas son existence.
        $item = Notification::where('user_id', $request->user()->id)->findOrFail($notification);
        $item->markAsRead();

        return response()->json([
            'success' => true,
            'data' => $item->fresh(),
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $updated = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'updated_count' => $updated,
        ]);
    }
}
