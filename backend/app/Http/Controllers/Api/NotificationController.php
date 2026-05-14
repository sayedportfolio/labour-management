<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\NotificationServiceInterface;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationServiceInterface $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $query = Notification::query()->orderByDesc('id');
            $user = auth()->user();

            if (!$user->hasRole('super_admin')) {
                $query->where('recipient_id', $user->id);
            }

            $items = $query->paginate($perPage);

            return NotificationResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve notifications', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $item = $this->notificationService->create($data);

            return (new NotificationResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create notification', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = Notification::find($id);

            if (!$item) {
                return response()->json(['message' => 'Notification not found'], 404);
            }

            $user = auth()->user();
            if (!$user->hasRole('super_admin') && (int) $item->recipient_id !== (int) $user->id) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            return new NotificationResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve notification', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = Notification::find($id);

            if (!$item) {
                return response()->json(['message' => 'Notification not found'], 404);
            }

            $user = auth()->user();
            if (!$user->hasRole('super_admin') && (int) $item->recipient_id !== (int) $user->id) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            $item->update($data);

            return new NotificationResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update notification', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $item = Notification::find($id);

            if (!$item) {
                return response()->json(['message' => 'Notification not found'], 404);
            }

            $user = auth()->user();
            if (!$user->hasRole('super_admin') && (int) $item->recipient_id !== (int) $user->id) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            $item->delete();

            return response()->json(['message' => 'Notification deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete notification', [], 0, $e);
        }
    }

    /**
     * Get unread count for authenticated user.
     */
    public function unreadCount()
    {
        try {
            $user = auth()->user();
            $query = Notification::query();

            if (!$user->hasRole('super_admin')) {
                $query->where('recipient_id', $user->id);
            }

            $count = $query->whereIn('status', ['pending', 'sent'])->count();

            return response()->json([
                'success' => true,
                'data' => ['unread_count' => $count],
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve unread notification count', [], 0, $e);
        }
    }

    /**
     * Mark single notification as read.
     */
    public function markAsRead($id)
    {
        try {
            $item = Notification::find($id);

            if (!$item) {
                return response()->json(['message' => 'Notification not found'], 404);
            }

            $user = auth()->user();
            if (!$user->hasRole('super_admin') && (int) $item->recipient_id !== (int) $user->id) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            $item->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read',
                'data' => new NotificationResource($item->fresh()),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark notification as read', [], 0, $e);
        }
    }

    /**
     * Mark all notifications as read for authenticated user.
     */
    public function markAllAsRead()
    {
        try {
            $user = auth()->user();
            $query = Notification::query()->whereIn('status', ['pending', 'sent']);

            if (!$user->hasRole('super_admin')) {
                $query->where('recipient_id', $user->id);
            }

            $updated = $query->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notifications marked as read',
                'data' => ['updated_count' => $updated],
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark all notifications as read', [], 0, $e);
        }
    }
}
