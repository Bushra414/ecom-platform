<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Http\Controllers\Api\DeviceController;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverNotificationController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly DeviceController $deviceController,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $paginator = $user->notifications()->latest()->paginate(25);

        return response()->json([
            'data' => collect($paginator->items())->map(fn ($n): array => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? $n->type,
                'title_ar' => $n->data['title_ar'] ?? '',
                'title_en' => $n->data['title_en'] ?? '',
                'body_ar' => $n->data['body_ar'] ?? '',
                'body_en' => $n->data['body_en'] ?? '',
                'assignment_id' => $n->data['assignment_id'] ?? null,
                'suborder_id' => $n->data['suborder_id'] ?? null,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values()->all(),
            'unread_count' => $user->unreadNotifications()->count(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    public function markRead(string $notification, Request $request): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if ($item->read_at === null) {
            $item->markAsRead();
        }

        return response()->json(['data' => ['read' => true]]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['data' => ['read_all' => true]]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        return $this->deviceController->store($request);
    }

    public function revokeDevice(string $device, Request $request): JsonResponse
    {
        return $this->deviceController->destroy($request, $device);
    }
}
