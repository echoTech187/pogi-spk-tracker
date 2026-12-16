<?php

namespace App\Http\Controllers;

use App\Domain\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function markAllRead(): JsonResponse
    {
        $userId = (string) (Auth::id() ?? '');
        if ($userId === '') {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        NotificationService::markAllRead($userId);

        return response()->json([
            'success' => true,
            'unreadCount' => 0,
        ]);
    }

    public function markOneRead(int $id): JsonResponse
    {
        $userId = (string) (Auth::id() ?? '');
        if ($userId === '') {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $unreadCount = NotificationService::markOneRead($userId, $id);

        return response()->json([
            'success' => true,
            'unreadCount' => $unreadCount,
        ]);
    }
}
