<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class CustomerNotificationController extends Controller
{
    /**
     * List paginated notifications for the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->integer('per_page', 20)));

        $paginator = $user->notifications()
            ->latest('created_at')
            ->paginate($perPage);

        $items = collect($paginator->items())
            ->map(fn (DatabaseNotification $notification): array => $this->transform($notification))
            ->values()
            ->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'unread_count' => $user->unreadNotifications()->count(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Mark a single notification owned by the authenticated customer as read.
     */
    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $user = $request->user();

        $notification = $user->notifications()
            ->where('id', $notificationId)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'data' => $this->transform($notification->fresh()),
            'meta' => [
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Mark all unread notifications for the authenticated customer as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'data' => [
                'marked_all_read' => true,
            ],
            'meta' => [
                'unread_count' => 0,
            ],
        ]);
    }

    /**
     * Delete all notifications for the authenticated customer.
     */
    public function clearAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->notifications()->delete();

        return response()->json([
            'data' => [
                'cleared' => true,
            ],
            'meta' => [
                'unread_count' => 0,
            ],
        ]);
    }

    /**
     * Transform a database notification into a mobile-friendly payload.
     *
     * @return array<string, mixed>
     */
    protected function transform(DatabaseNotification $notification): array
    {
        /** @var array<string, mixed> $data */
        $data = is_array($notification->data) ? $notification->data : [];

        return [
            'id' => $notification->id,
            'type' => (string) ($data['type'] ?? $notification->type),
            'title_ar' => (string) ($data['title_ar'] ?? ''),
            'title_en' => (string) ($data['title_en'] ?? ''),
            'body_ar' => (string) ($data['body_ar'] ?? ''),
            'body_en' => (string) ($data['body_en'] ?? ''),
            'order_id' => $data['order_id'] ?? null,
            'order_number' => $data['order_number'] ?? null,
            'suborder_id' => $data['suborder_id'] ?? null,
            'suborder_number' => $data['suborder_number'] ?? null,
            'negotiation_id' => $data['negotiation_id'] ?? null,
            'new_status' => $data['new_status'] ?? null,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
