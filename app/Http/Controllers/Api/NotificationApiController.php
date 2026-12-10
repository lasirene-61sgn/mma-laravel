<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\RealTimeNotificationService;

class NotificationApiController extends Controller
{
    protected $notificationService;

    public function __construct(RealTimeNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function broadcastNotification(Request $request)
    {
        $user = $request->user();
        if ($user instanceof \App\Models\Customer && $user->isFamilyViewer()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family Viewer accounts have view-only access and cannot send broadcast notifications.',
            ], 403);
        }

        $request->validate([
            'type' => 'required|string',
            'message' => 'required|string',
        ]);

        $result = $this->notificationService->sendBatchNotification(
            $request->type, 
            $request->message,
            $request->extra_data ?? []
        );

        return response()->json($result);
    }
}